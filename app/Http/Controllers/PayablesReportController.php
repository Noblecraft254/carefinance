<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use App\Models\Setting;
use App\Support\Suppliers;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Payables reports. They read the trade payables control account on the shared ledger (credits are supplier
 * invoices, debits are payments and credit notes), so they work with the payables module you already built.
 */
class PayablesReportController extends Controller
{
    use RendersReports;

    private function lines(int $control)
    {
        return DB::table('journal_lines as jl')->join('journals as j', 'j.id', '=', 'jl.journal_id')
            ->where('jl.account_id', $control)->whereNotNull('jl.supplier_id');
    }

    private function notMapped(RuntimeException $e)
    {
        return redirect()->route('settings.index')->withErrors([$e->getMessage()]);
    }

    public function suppliers(Request $request)
    {
        $report = null;
        if ($this->shouldRun($request)) {
            if (! Schema::hasTable('suppliers')) {
                return back()->withErrors(['suppliers' => 'No suppliers table found.']);
            }
            $cols = array_values(array_diff(Schema::getColumnListing('suppliers'), ['id', 'created_at', 'updated_at', 'deleted_at']));
            $order = Suppliers::nameColumn() ?? ($cols[0] ?? 'id');
            $rows = DB::table('suppliers')->orderBy($order)->get()->map(fn ($r) => ['cells' => array_map(fn ($c) => (string) ($r->$c ?? ''), $cols)])->all();
            $report = ['title' => 'List of suppliers', 'subtitle' => count($rows).' suppliers', 'columns' => array_map(fn ($c) => ucfirst(str_replace('_', ' ', $c)), $cols), 'numeric' => [], 'rows' => $rows];
        }

        return $this->respond($request, 'List of suppliers', $report, 'reports.forms.none');
    }

    /** Supplier statement: opening balance, invoices (credits), payments and credit notes (debits), running balance owed. */
    public function statement(Request $request)
    {
        [$from, $to] = $this->dateRange($request, now()->startOfYear()->toDateString());
        $suppliers = Suppliers::names();
        asort($suppliers, SORT_NATURAL | SORT_FLAG_CASE);
        $report = null;

        if ($this->shouldRun($request)) {
            $id = (int) $request->input('supplier_id');
            if (! $id || ! isset($suppliers[$id])) {
                return back()->withErrors(['supplier_id' => 'Choose a supplier.'])->withInput();
            }
            try { $control = Setting::account_id('trade_payables_control'); } catch (RuntimeException $e) { return $this->notMapped($e); }

            $base = fn () => $this->lines($control)->where('jl.supplier_id', $id);
            $prior = $base()->where('j.journal_date', '<', $from)->selectRaw('COALESCE(SUM(jl.credit - jl.debit),0) as bal')->value('bal');
            $balance = (float) $prior;

            $lines = $base()->whereBetween('j.journal_date', [$from, $to])->orderBy('j.journal_date')->orderBy('jl.id')
                ->get(['jl.debit', 'jl.credit', 'jl.description', 'j.journal_no', 'j.journal_date', 'j.source_type', 'j.description as jdesc']);

            $rows = [['cells' => ['', '', '', 'Opening balance', '', '', $balance]]];
            foreach ($lines as $l) {
                $balance += (float) $l->credit - (float) $l->debit;
                $rows[] = ['cells' => [$this->fmtDate($l->journal_date), $l->journal_no, str_replace('_', ' ', (string) $l->source_type), $l->description ?: $l->jdesc,
                    $l->credit > 0 ? (float) $l->credit : '', $l->debit > 0 ? (float) $l->debit : '', $balance]];
            }
            $rows[] = ['type' => 'total', 'cells' => ['', '', '', 'Closing balance', (float) $lines->sum('credit'), (float) $lines->sum('debit'), $balance]];

            $report = ['title' => 'Supplier statement: '.$suppliers[$id], 'subtitle' => $this->fmtDate($from).' to '.$this->fmtDate($to).' | amounts owed to the supplier',
                'columns' => ['Date', 'Reference', 'Type', 'Description', 'Invoiced / credit', 'Paid / debit', 'Balance owed'], 'numeric' => [4, 5, 6], 'rows' => $rows];
        }

        return $this->respond($request, 'Supplier statement', $report, 'reports.forms.supplier-statement', ['suppliers' => $suppliers, 'from' => $from, 'to' => $to]);
    }

    public function balances(Request $request)
    {
        $asAt = $request->input('as_at', now()->toDateString());
        $report = null;
        if ($this->shouldRun($request)) {
            try { $control = Setting::account_id('trade_payables_control'); } catch (RuntimeException $e) { return $this->notMapped($e); }

            $bal = $this->lines($control)->where('j.journal_date', '<=', $asAt)
                ->selectRaw('jl.supplier_id, SUM(jl.credit - jl.debit) as bal')->groupBy('jl.supplier_id')
                ->havingRaw('ABS(SUM(jl.credit - jl.debit)) > 0.004')->get();
            $names = Suppliers::names($bal->pluck('supplier_id')->all());
            $sorted = $bal->sortBy(fn ($r) => mb_strtolower($names[$r->supplier_id] ?? ''));

            $rows = $sorted->map(fn ($r) => ['cells' => [$names[$r->supplier_id] ?? '#'.$r->supplier_id, (float) $r->bal]])->values()->all();
            $rows[] = ['type' => 'total', 'cells' => ['Total payable', (float) $bal->sum('bal')]];
            $report = ['title' => 'Supplier balances', 'subtitle' => 'As at '.$this->fmtDate($asAt), 'columns' => ['Supplier', 'Balance owed'], 'numeric' => [1], 'rows' => $bal->isEmpty() ? [] : $rows];
        }

        return $this->respond($request, 'Supplier balances', $report, 'reports.forms.as-at', ['asAt' => $asAt]);
    }

    /** Ageing from the ledger: payments and credit notes are applied to the oldest invoices first. */
    public function ageing(Request $request)
    {
        $asAt = $request->input('as_at', now()->toDateString());
        $report = null;
        if ($this->shouldRun($request)) {
            try { $control = Setting::account_id('trade_payables_control'); } catch (RuntimeException $e) { return $this->notMapped($e); }

            $lines = $this->lines($control)->where('j.journal_date', '<=', $asAt)
                ->orderBy('jl.supplier_id')->orderBy('j.journal_date')->orderBy('jl.id')
                ->get(['jl.supplier_id', 'jl.debit', 'jl.credit', 'j.journal_date']);

            $per = [];
            foreach ($lines as $l) {
                $s = $per[$l->supplier_id] ?? ['q' => [], 'adv' => 0.0];
                if ($l->credit > 0) {
                    $amt = (float) $l->credit;
                    if ($s['adv'] > 0) { $use = min($amt, $s['adv']); $s['adv'] -= $use; $amt -= $use; }
                    if ($amt > 0.004) $s['q'][] = [$l->journal_date, $amt];
                }
                if ($l->debit > 0) {
                    $amt = (float) $l->debit;
                    while ($amt > 0.004 && $s['q']) {
                        $take = min($amt, $s['q'][0][1]); $s['q'][0][1] -= $take; $amt -= $take;
                        if ($s['q'][0][1] <= 0.004) array_shift($s['q']);
                    }
                    if ($amt > 0.004) $s['adv'] += $amt;
                }
                $per[$l->supplier_id] = $s;
            }

            $names = Suppliers::names(array_keys($per));
            $out = [];
            foreach ($per as $id => $s) {
                $b = array_fill(0, 5, 0.0);
                foreach ($s['q'] as [$date, $rem]) {
                    $age = Carbon::parse($date)->diffInDays(Carbon::parse($asAt), false);
                    $b[$age <= 30 ? 0 : ($age <= 60 ? 1 : ($age <= 90 ? 2 : ($age <= 120 ? 3 : 4)))] += $rem;
                }
                $total = array_sum($b) - $s['adv'];
                if (abs($total) < 0.005 && array_sum($b) < 0.005) continue;
                $out[] = ['name' => $names[$id] ?? '#'.$id, 'n' => array_merge($b, [$s['adv'], $total])];
            }
            usort($out, fn ($a, $b) => mb_strtolower($a['name']) <=> mb_strtolower($b['name']));

            $rows = []; $sum = array_fill(0, 7, 0.0);
            foreach ($out as $o) { foreach ($o['n'] as $i => $v) $sum[$i] += $v; $rows[] = ['cells' => array_merge([$o['name']], $o['n'])]; }
            $rows[] = ['type' => 'total', 'cells' => array_merge(['Total'], $sum)];

            $report = ['title' => 'Supplier ageing', 'subtitle' => 'As at '.$this->fmtDate($asAt).' | by invoice date, payments applied to the oldest invoices first',
                       'columns' => ['Supplier', '0-30 days', '31-60 days', '61-90 days', '91-120 days', 'Over 120 days', 'Unapplied payments', 'Total owed'],
                       'numeric' => [1, 2, 3, 4, 5, 6, 7], 'rows' => $out ? $rows : []];
        }

        return $this->respond($request, 'Supplier ageing', $report, 'reports.forms.as-at', ['asAt' => $asAt]);
    }

    public function payments(Request $request)
    {
        [$from, $to] = $this->dateRange($request);
        $types = [];
        $report = null;

        try {
            $control = Setting::account_id('trade_payables_control');
            $types = $this->lines($control)->where('jl.debit', '>', 0)->distinct()->orderBy('j.source_type')->pluck('j.source_type')
                ->mapWithKeys(fn ($t) => [$t => ucfirst(str_replace('_', ' ', $t))])->all();
        } catch (RuntimeException $e) {
            if ($this->shouldRun($request)) return $this->notMapped($e);
        }

        if ($this->shouldRun($request)) {
            $lines = $this->lines($control)->whereBetween('j.journal_date', [$from, $to])
                ->when($request->filled('type'), fn ($q) => $q->where('j.source_type', $request->type))
                ->whereRaw('ABS(jl.debit - jl.credit) > 0.004')->where('jl.debit', '>', 0)
                ->orderBy('j.journal_date')->orderBy('jl.id')
                ->get(['jl.supplier_id', 'jl.debit', 'jl.credit', 'jl.description', 'j.journal_no', 'j.journal_date', 'j.source_type', 'j.description as jdesc']);
            $names = Suppliers::names($lines->pluck('supplier_id')->unique()->all());
            $subtitle = $this->fmtDate($from).' to '.$this->fmtDate($to).' | debits to the payables control account'.($request->filled('type') ? ' | type: '.$request->type : '');

            if ($request->boolean('grouped')) {
                $rows = []; $grand = 0.0;
                foreach ($lines->groupBy('supplier_id')->sortBy(fn ($g, $id) => mb_strtolower($names[$id] ?? '')) as $id => $g) {
                    $sum = (float) ($g->sum('debit') - $g->sum('credit')); $grand += $sum;
                    $rows[] = ['cells' => [$names[$id] ?? '#'.$id, $g->count(), $sum]];
                }
                $rows[] = ['type' => 'total', 'cells' => ['Total', $lines->count(), $grand]];
                $report = ['title' => 'Payment list (grouped by supplier)', 'subtitle' => $subtitle, 'columns' => ['Supplier', 'Payments', 'Amount'], 'numeric' => [1, 2], 'rows' => $lines->isEmpty() ? [] : $rows];
            } else {
                $rows = $lines->map(fn ($l) => ['cells' => [$this->fmtDate($l->journal_date), $l->journal_no, $names[$l->supplier_id] ?? '#'.$l->supplier_id, str_replace('_', ' ', $l->source_type), $l->description ?: $l->jdesc, (float) ($l->debit - $l->credit)]])->all();
                $rows[] = ['type' => 'total', 'cells' => ['', '', '', '', 'Total', (float) ($lines->sum('debit') - $lines->sum('credit'))]];
                $report = ['title' => 'Payment list', 'subtitle' => $subtitle, 'columns' => ['Date', 'Journal', 'Supplier', 'Type', 'Description', 'Amount'], 'numeric' => [5], 'rows' => $lines->isEmpty() ? [] : $rows];
            }
        }

        return $this->respond($request, 'Payment list', $report, 'reports.forms.payments', ['from' => $from, 'to' => $to, 'types' => $types, 'typeLabel' => 'Type']);
    }
}
