<?php
namespace App\Http\Controllers;
use App\Models\{Account, Supplier};
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GlReportController extends Controller {
    /** Debit/credit totals per account for journals dated within [from, to]. */
    private function sums(?string $from, string $to) {
        return DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')
            ->when($from, fn($q) => $q->where('j.journal_date', '>=', $from))
            ->where('j.journal_date', '<=', $to)
            ->groupBy('l.account_id')->selectRaw('l.account_id, SUM(l.debit) as d, SUM(l.credit) as c')->get()->keyBy('account_id');
    }
    private function withSums(?string $from, string $to) {
        $s = $this->sums($from, $to);
        return Account::orderBy('code')->get()->map(function ($a) use ($s) {
            $a->d = (float) ($s[$a->id]->d ?? 0); $a->c = (float) ($s[$a->id]->c ?? 0); return $a;
        });
    }

    public function trialBalance(Request $r) {
        $asAt = $r->get('as_at', now()->toDateString());
        $all = $this->withSums(null, $asAt)->map(function ($a) {
            $bal = $a->d - $a->c; $a->dr = $bal > 0 ? $bal : 0; $a->cr = $bal < 0 ? -$bal : 0; return $a;
        });
        $rows = $r->boolean('all') ? $all : $all->filter(fn($a) => $a->dr + $a->cr > 0.004)->values();
        $ap = $all->firstWhere('id', Ledger::account('ap')->id);
        $control = $ap->c - $ap->d;
        $subledger = (float) Supplier::withBalance($asAt)->get()->sum('balance');
        return view('gl.trial-balance', compact('rows', 'asAt', 'control', 'subledger'));
    }

    public function profitLoss(Request $r) {
        $from = $r->get('from', now()->startOfYear()->toDateString()); $to = $r->get('to', now()->toDateString());
        $all = $this->withSums($from, $to);
        $income = $all->where('type', 'income')->map(function ($a) { $a->amt = $a->c - $a->d; return $a; })->filter(fn($a) => abs($a->amt) > 0.004)->values();
        $expenses = $all->where('type', 'expense')->map(function ($a) { $a->amt = $a->d - $a->c; return $a; })->filter(fn($a) => abs($a->amt) > 0.004)->values();
        return view('gl.profit-loss', compact('income', 'expenses', 'from', 'to'));
    }

    public function balanceSheet(Request $r) {
        $asAt = $r->get('as_at', now()->toDateString());
        $all = $this->withSums(null, $asAt);
        $by = fn($type, $debitNormal) => $all->where('type', $type)->map(function ($a) use ($debitNormal) {
            $a->amt = $debitNormal ? $a->d - $a->c : $a->c - $a->d; return $a;
        })->filter(fn($a) => abs($a->amt) > 0.004)->values();
        $assets = $by('asset', true); $liabilities = $by('liability', false); $equity = $by('equity', false);
        $profit = $all->whereIn('type', ['income', 'expense'])->sum(fn($a) => $a->c - $a->d);   // cumulative profit (loss)
        $totalAssets = $assets->sum('amt'); $totalLiab = $liabilities->sum('amt'); $totalEquity = $equity->sum('amt') + $profit;
        return view('gl.balance-sheet', compact('assets', 'liabilities', 'equity', 'profit', 'totalAssets', 'totalLiab', 'totalEquity', 'asAt'));
    }

    /** Direct-method cash flow: every cash/bank journal, grouped by the account on the other side. */
    public function cashFlow(Request $r) {
        $from = $r->get('from', now()->startOfYear()->toDateString()); $to = $r->get('to', now()->toDateString());
        $cashBefore = (float) DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('a.is_cash', true)->where('j.journal_date', '<', $from)->sum(DB::raw('l.debit - l.credit'));
        $cashTo = (float) DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('a.is_cash', true)->where('j.journal_date', '<=', $to)->sum(DB::raw('l.debit - l.credit'));

        $moves = DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('a.is_cash', false)->whereBetween('j.journal_date', [$from, $to])
            ->whereExists(fn($q) => $q->select(DB::raw(1))->from('journal_lines as cl')->join('accounts as ca', 'ca.id', '=', 'cl.account_id')
                ->whereColumn('cl.journal_id', 'j.id')->where('ca.is_cash', true))
            ->groupBy('a.id', 'a.code', 'a.name', 'a.type')
            ->selectRaw('a.id, a.code, a.name, a.type, SUM(l.credit - l.debit) as effect')->get()
            ->filter(fn($m) => abs($m->effect) > 0.004);

        $apId = Ledger::account('ap')->id;
        $sections = $moves->groupBy(fn($m) => ($m->id == $apId || in_array($m->type, ['income', 'expense'])) ? 'Operating activities'
            : ($m->type === 'asset' ? 'Investing activities' : 'Financing activities'));
        $net = (float) $moves->sum('effect');
        return view('gl.cash-flow', compact('sections', 'from', 'to', 'cashBefore', 'cashTo', 'net'));
    }

    /** Account transactions statement (ledger), optional supplier filter for the payables control account. */
    public function ledger(Request $r) {
        $accounts = Account::orderBy('code')->get(); $suppliers = Supplier::orderBy('name')->get(); $data = null;
        $from = $r->get('from', now()->startOfYear()->toDateString()); $to = $r->get('to', now()->toDateString());
        if ($r->account_id) {
            $r->validate(['account_id' => 'exists:accounts,id', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from']);
            $acc = Account::findOrFail($r->account_id);
            $base = DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->where('l.account_id', $acc->id)
                ->when($r->supplier_id, fn($q, $v) => $q->where('l.supplier_id', $v));
            $bf = (float) (clone $base)->where('j.journal_date', '<', $from)->sum(DB::raw('l.debit - l.credit'));
            $run = $bf;
            $lines = (clone $base)->whereBetween('j.journal_date', [$from, $to])->orderBy('j.journal_date')->orderBy('j.id')->orderBy('l.id')
                ->get(['j.journal_date', 'j.journal_no', 'j.source_type', 'j.description as jdesc', 'l.description as ldesc', 'l.debit', 'l.credit'])
                ->map(function ($x) use (&$run) { $run += $x->debit - $x->credit; $x->balance = $run; return $x; });
            $data = ['account' => $acc, 'bf' => $bf, 'lines' => $lines, 'closing' => $run];
        }
        return view('gl.ledger', compact('accounts', 'suppliers', 'data', 'from', 'to'));
    }
}
