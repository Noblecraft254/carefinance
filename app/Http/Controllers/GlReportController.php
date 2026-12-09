<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use App\Models\Cashbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Trial balance, income statement, balance sheet and cash flow, all straight from the shared journal lines. */
class GlReportController extends Controller
{
    use RendersReports;

    private const TYPE_LABELS = ['asset' => 'Assets', 'liability' => 'Liabilities', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expenses'];

    /** Per account: opening (before $from), debits and credits between the dates, and the closing balance. */
    private function balances(?string $from, string $to, array $types = [])
    {
        $from = $from ?: '1900-01-01';

        return DB::table('accounts as a')
            ->leftJoin('journal_lines as jl', 'jl.account_id', '=', 'a.id')
            ->leftJoin('journals as j', 'j.id', '=', 'jl.journal_id')
            ->when($types, fn ($q) => $q->whereIn('a.type', $types))
            ->groupBy('a.id', 'a.code', 'a.name', 'a.type')
            ->orderBy('a.code')
            ->selectRaw('a.id, a.code, a.name, a.type,
                COALESCE(SUM(CASE WHEN j.journal_date < ? THEN jl.debit - jl.credit END),0) AS opening,
                COALESCE(SUM(CASE WHEN j.journal_date BETWEEN ? AND ? THEN jl.debit END),0) AS dr,
                COALESCE(SUM(CASE WHEN j.journal_date BETWEEN ? AND ? THEN jl.credit END),0) AS cr', [$from, $from, $to, $from, $to])
            ->get();
    }

    public function trial(Request $request)
    {
        [$from, $to] = $this->dateRange($request, now()->startOfYear()->toDateString());
        $report = null;

        if ($this->shouldRun($request)) {
            $rows = []; $t = array_fill(0, 5, 0.0);
            foreach ($this->balances($from, $to) as $a) {
                $close = (float) $a->opening + (float) $a->dr - (float) $a->cr;
                if (max(abs($a->opening), abs($a->dr), abs($a->cr), abs($close)) < 0.005) continue;
                $n = [(float) $a->opening, (float) $a->dr, (float) $a->cr, $close > 0 ? $close : 0.0, $close < 0 ? -$close : 0.0];
                foreach ($n as $i => $v) $t[$i] += $v;
                $rows[] = ['cells' => array_merge([$a->code, $a->name], $n)];
            }
            $diff = round($t[3] - $t[4], 2);
            $rows[] = ['type' => 'total', 'cells' => array_merge(['', 'Total'], $t)];
            $report = ['title' => 'Trial balance',
                       'subtitle' => $this->fmtDate($from).' to '.$this->fmtDate($to).' | opening is debit (+) or credit (-)'.(abs($diff) > 0.004 ? ' | OUT OF BALANCE by '.number_format($diff, 2) : ' | in balance'),
                       'columns' => ['Code', 'Account', 'Opening balance', 'Debits', 'Credits', 'Closing debit', 'Closing credit'],
                       'numeric' => [2, 3, 4, 5, 6], 'rows' => count($rows) > 1 ? $rows : []];
        }

        return $this->respond($request, 'Trial balance', $report, 'reports.forms._dates', ['from' => $from, 'to' => $to]);
    }

    public function income(Request $request)
    {
        [$from, $to] = $this->dateRange($request, now()->startOfYear()->toDateString());
        $report = null;

        if ($this->shouldRun($request)) {
            $accounts = $this->balances($from, $to, ['income', 'expense']);
            $rows = []; $income = 0.0; $expense = 0.0;
            foreach (['income', 'expense'] as $type) {
                $rows[] = ['type' => 'section', 'label' => self::TYPE_LABELS[$type]];
                $sum = 0.0;
                foreach ($accounts->where('type', $type) as $a) {
                    $v = $type === 'income' ? (float) $a->cr - (float) $a->dr : (float) $a->dr - (float) $a->cr;
                    if (abs($v) < 0.005) continue;
                    $rows[] = ['cells' => [$a->code, $a->name, $v]]; $sum += $v;
                }
                $rows[] = ['type' => 'total', 'cells' => ['', 'Total '.strtolower(self::TYPE_LABELS[$type]), $sum]];
                $type === 'income' ? $income = $sum : $expense = $sum;
            }
            $rows[] = ['type' => 'total', 'cells' => ['', $income >= $expense ? 'Net surplus' : 'Net deficit', $income - $expense]];
            $report = ['title' => 'Income statement', 'subtitle' => $this->fmtDate($from).' to '.$this->fmtDate($to),
                       'columns' => ['Code', 'Account', 'Amount'], 'numeric' => [2], 'rows' => $rows];
        }

        return $this->respond($request, 'Income statement', $report, 'reports.forms._dates', ['from' => $from, 'to' => $to]);
    }

    public function balanceSheet(Request $request)
    {
        $asAt = $request->input('as_at', now()->toDateString());
        $report = null;

        if ($this->shouldRun($request)) {
            $accounts = $this->balances(null, $asAt);
            $rows = []; $tot = ['asset' => 0.0, 'liability' => 0.0, 'equity' => 0.0];
            $earnings = 0.0;
            foreach ($accounts->whereIn('type', ['income', 'expense']) as $a) {
                $net = (float) $a->opening + (float) $a->dr - (float) $a->cr;     // debit positive
                $earnings += -$net;                                                // income (credit) adds, expense subtracts
            }

            foreach (['asset', 'liability', 'equity'] as $type) {
                $rows[] = ['type' => 'section', 'label' => self::TYPE_LABELS[$type]];
                foreach ($accounts->where('type', $type) as $a) {
                    $net = (float) $a->opening + (float) $a->dr - (float) $a->cr;
                    $v = $type === 'asset' ? $net : -$net;
                    if (abs($v) < 0.005) continue;
                    $rows[] = ['cells' => [$a->code, $a->name, $v]]; $tot[$type] += $v;
                }
                if ($type === 'equity' && abs($earnings) >= 0.005) {
                    $rows[] = ['cells' => ['', 'Surplus / (deficit) to date', $earnings]]; $tot['equity'] += $earnings;
                }
                $rows[] = ['type' => 'total', 'cells' => ['', 'Total '.strtolower(self::TYPE_LABELS[$type]), $tot[$type]]];
            }
            $diff = round($tot['asset'] - $tot['liability'] - $tot['equity'], 2);
            $rows[] = ['type' => 'total', 'cells' => ['', 'Liabilities and equity', $tot['liability'] + $tot['equity']]];

            $report = ['title' => 'Balance sheet', 'subtitle' => 'As at '.$this->fmtDate($asAt).(abs($diff) > 0.004 ? ' | OUT OF BALANCE by '.number_format($diff, 2) : ' | in balance'),
                       'columns' => ['Code', 'Account', 'Amount'], 'numeric' => [2], 'rows' => $rows];
        }

        return $this->respond($request, 'Balance sheet', $report, 'reports.forms.as-at', ['asAt' => $asAt]);
    }

    /** Cash flow: movement on all cashbook accounts by source. Transfers between cashbooks net to zero. */
    public function cashFlow(Request $request)
    {
        [$from, $to] = $this->dateRange($request, now()->startOfYear()->toDateString());
        $report = null;

        if ($this->shouldRun($request)) {
            $ids = Cashbook::pluck('account_id')->unique()->all();
            $base = fn () => DB::table('journal_lines as jl')->join('journals as j', 'j.id', '=', 'jl.journal_id')->whereIn('jl.account_id', $ids);

            $opening = (float) $base()->where('j.journal_date', '<', $from)->selectRaw('COALESCE(SUM(jl.debit - jl.credit),0) t')->value('t');
            $moves = $base()->whereBetween('j.journal_date', [$from, $to])->groupBy('j.source_type')->orderBy('j.source_type')
                ->selectRaw('j.source_type, SUM(jl.debit) dr, SUM(jl.credit) cr')->get();

            $label = ['claim' => 'Claims', 'remittance' => 'Insurance remittances', 'discount' => 'Insurance discounts', 'petty_cash' => 'Petty cash',
                      'transfer' => 'Transfers between cashbooks', 'recv_receipt' => 'Other receivables receipts', 'recv_invoice' => 'Receivable invoices', 'manual' => 'Manual journals', 'opening' => 'Opening balances'];
            $rows = [['cells' => ['Opening cash and bank balance', '', '', $opening]]];
            $in = 0.0; $out = 0.0;
            foreach ($moves as $m) {
                $in += $m->dr; $out += $m->cr;
                $rows[] = ['cells' => [$label[$m->source_type] ?? ucfirst(str_replace('_', ' ', $m->source_type)), (float) $m->dr, (float) $m->cr, (float) ($m->dr - $m->cr)]];
            }
            $rows[] = ['type' => 'total', 'cells' => ['Net movement', $in, $out, $in - $out]];
            $rows[] = ['type' => 'total', 'cells' => ['Closing cash and bank balance', '', '', $opening + $in - $out]];

            $report = ['title' => 'Cash flow statement', 'subtitle' => $this->fmtDate($from).' to '.$this->fmtDate($to).' | all cashbooks (bank, petty cash, M-Pesa)',
                       'columns' => ['Source', 'Money in', 'Money out', 'Net'], 'numeric' => [1, 2, 3], 'rows' => $rows];
        }

        return $this->respond($request, 'Cash flow statement', $report, 'reports.forms._dates', ['from' => $from, 'to' => $to]);
    }
}
