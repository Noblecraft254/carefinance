<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use App\Models\Debtor;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Other receivables reports. */
class ReceivablesReportController extends Controller
{
    use RendersReports;

    public function debtors(Request $request)
    {
        $report = null;
        if ($this->shouldRun($request)) {
            $rows = Debtor::orderBy('name')->get()->map(fn ($d) => ['cells' => [$d->code, $d->name, $d->phone, $d->email, $d->address, $d->is_active ? 'Active' : 'Inactive']])->all();
            $report = ['title' => 'List of debtors', 'subtitle' => count($rows).' debtors', 'columns' => ['Code', 'Name', 'Phone', 'Email', 'Address', 'Status'], 'numeric' => [], 'rows' => $rows];
        }

        return $this->respond($request, 'List of debtors', $report, 'reports.forms.none');
    }

    public function balances(Request $request)
    {
        $asAt = $request->input('as_at', now()->toDateString());
        $report = null;
        if ($this->shouldRun($request)) {
            try { $control = Setting::account_id('other_receivables_control'); }
            catch (RuntimeException $e) { return redirect()->route('settings.index')->withErrors([$e->getMessage()]); }

            $bal = DB::table('journal_lines as jl')->join('journals as j', 'j.id', '=', 'jl.journal_id')
                ->where('jl.account_id', $control)->whereNotNull('jl.debtor_id')->where('j.journal_date', '<=', $asAt)
                ->selectRaw('jl.debtor_id, SUM(jl.debit - jl.credit) as bal')->groupBy('jl.debtor_id')
                ->havingRaw('ABS(SUM(jl.debit - jl.credit)) > 0.004')->get();
            $names = Debtor::whereIn('id', $bal->pluck('debtor_id'))->pluck('name', 'id');
            $rows = $bal->sortBy(fn ($r) => mb_strtolower($names[$r->debtor_id] ?? ''))->map(fn ($r) => ['cells' => [$names[$r->debtor_id] ?? '#'.$r->debtor_id, (float) $r->bal]])->values()->all();
            $rows[] = ['type' => 'total', 'cells' => ['Total receivable', (float) $bal->sum('bal')]];
            $report = ['title' => 'Debtor balances', 'subtitle' => 'As at '.$this->fmtDate($asAt), 'columns' => ['Debtor', 'Balance owed'], 'numeric' => [1], 'rows' => $bal->isEmpty() ? [] : $rows];
        }

        return $this->respond($request, 'Debtor balances', $report, 'reports.forms.as-at', ['asAt' => $asAt]);
    }

    /** True invoice-level ageing: each invoice less the receipts and credit notes dated on or before the date. */
    public function ageing(Request $request)
    {
        $asAt = $request->input('as_at', now()->toDateString());
        $report = null;
        if ($this->shouldRun($request)) {
            $paid = "(SELECT COALESCE(SUM(a.amount),0) FROM receivable_receipt_allocations a JOIN receivable_receipts r ON r.id = a.receipt_id WHERE a.invoice_id = i.id AND r.status = 'posted' AND r.receipt_date <= ?)";
            $credit = "(SELECT COALESCE(SUM(c.amount),0) FROM receivable_credit_notes c WHERE c.invoice_id = i.id AND c.status = 'posted' AND c.note_date <= ?)";

            $inv = DB::table('receivable_invoices as i')->join('debtors as d', 'd.id', '=', 'i.debtor_id')
                ->where('i.status', 'posted')->where('i.invoice_date', '<=', $asAt)
                ->selectRaw("i.debtor_id, d.name, i.invoice_date, i.total - {$paid} - {$credit} as bal", [$asAt, $asAt])->get()
                ->filter(fn ($r) => $r->bal > 0.004);

            $rows = []; $sum = array_fill(0, 6, 0.0);
            foreach ($inv->groupBy('debtor_id')->sortBy(fn ($g) => mb_strtolower($g->first()->name)) as $g) {
                $b = array_fill(0, 5, 0.0);
                foreach ($g as $r) {
                    $age = Carbon::parse($r->invoice_date)->diffInDays(Carbon::parse($asAt), false);
                    $b[$age <= 30 ? 0 : ($age <= 60 ? 1 : ($age <= 90 ? 2 : ($age <= 120 ? 3 : 4)))] += (float) $r->bal;
                }
                $n = array_merge($b, [array_sum($b)]);
                foreach ($n as $i => $v) $sum[$i] += $v;
                $rows[] = ['cells' => array_merge([$g->first()->name], $n)];
            }
            $rows[] = ['type' => 'total', 'cells' => array_merge(['Total'], $sum)];
            $report = ['title' => 'Debtor ageing', 'subtitle' => 'As at '.$this->fmtDate($asAt).' | by invoice date',
                       'columns' => ['Debtor', '0-30 days', '31-60 days', '61-90 days', '91-120 days', 'Over 120 days', 'Total owed'],
                       'numeric' => [1, 2, 3, 4, 5, 6], 'rows' => $inv->isEmpty() ? [] : $rows];
        }

        return $this->respond($request, 'Debtor ageing', $report, 'reports.forms.as-at', ['asAt' => $asAt]);
    }

    public function receipts(Request $request)
    {
        [$from, $to] = $this->dateRange($request);
        $report = null;
        if ($this->shouldRun($request)) {
            $list = DB::table('receivable_receipts as r')->join('debtors as d', 'd.id', '=', 'r.debtor_id')->leftJoin('cashbooks as c', 'c.id', '=', 'r.cashbook_id')
                ->where('r.status', 'posted')->whereBetween('r.receipt_date', [$from, $to])
                ->when($request->filled('type'), fn ($q) => $q->where('r.debtor_id', $request->type))
                ->orderBy('r.receipt_date')->orderBy('r.id')
                ->get(['r.receipt_date', 'r.reference', 'r.amount', 'r.debtor_id', 'd.name as debtor', 'c.name as cashbook']);
            $subtitle = $this->fmtDate($from).' to '.$this->fmtDate($to);

            if ($request->boolean('grouped')) {
                $rows = $list->groupBy('debtor_id')->sortBy(fn ($g) => mb_strtolower($g->first()->debtor))->map(fn ($g) => ['cells' => [$g->first()->debtor, $g->count(), (float) $g->sum('amount')]])->values()->all();
                $rows[] = ['type' => 'total', 'cells' => ['Total', $list->count(), (float) $list->sum('amount')]];
                $report = ['title' => 'Receipt list (grouped by debtor)', 'subtitle' => $subtitle, 'columns' => ['Debtor', 'Receipts', 'Amount'], 'numeric' => [1, 2], 'rows' => $list->isEmpty() ? [] : $rows];
            } else {
                $rows = $list->map(fn ($r) => ['cells' => [$this->fmtDate($r->receipt_date), $r->reference, $r->debtor, $r->cashbook, (float) $r->amount]])->all();
                $rows[] = ['type' => 'total', 'cells' => ['', '', '', 'Total', (float) $list->sum('amount')]];
                $report = ['title' => 'Receipt list', 'subtitle' => $subtitle, 'columns' => ['Date', 'Reference', 'Debtor', 'Paid into', 'Amount'], 'numeric' => [4], 'rows' => $list->isEmpty() ? [] : $rows];
            }
        }

        return $this->respond($request, 'Receipt list', $report, 'reports.forms.payments',
            ['from' => $from, 'to' => $to, 'types' => Debtor::orderBy('name')->pluck('name', 'id')->all(), 'typeLabel' => 'Debtor']);
    }
}
