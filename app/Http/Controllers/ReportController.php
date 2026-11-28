<?php
namespace App\Http\Controllers;
use App\Models\{Supplier, Invoice, Receipt};
use Illuminate\Http\Request;

class ReportController extends Controller {
    /** Supplier statement between two dates with running balance. */
    public function statement(Request $r) {
        $suppliers = Supplier::orderBy('name')->get();
        $data = null;
        if ($r->supplier_id) {
            $r->validate(['supplier_id' => 'exists:suppliers,id', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from']);
            $s = Supplier::findOrFail($r->supplier_id);
            $bf = (float) $s->opening_balance
                + Invoice::where('supplier_id', $s->id)->where('invoice_date', '<', $r->from)->sum('amount')
                - Receipt::where('supplier_id', $s->id)->where('payment_date', '<', $r->from)->sum('amount');
            $rows = collect();
            foreach (Invoice::where('supplier_id', $s->id)->whereBetween('invoice_date', [$r->from, $r->to])->get() as $i)
                $rows->push(['date' => $i->invoice_date, 'ref' => $i->invoice_no, 'desc' => $i->description ?: 'Invoice', 'debit' => 0, 'credit' => $i->amount, 'k' => 1]);
            foreach (Receipt::where('supplier_id', $s->id)->whereBetween('payment_date', [$r->from, $r->to])->get() as $p)
                $rows->push(['date' => $p->payment_date, 'ref' => $p->receipt_no, 'desc' => 'Payment ' . $p->method . ($p->reference ? " ({$p->reference})" : ''), 'debit' => $p->amount, 'credit' => 0, 'k' => 2]);
            $run = $bf;
            $rows = $rows->sortBy(fn($x) => $x['date']->format('Ymd') . $x['k'])->values()->map(function ($x) use (&$run) {
                $run += $x['credit'] - $x['debit']; $x['balance'] = $run; return $x;
            });
            $data = ['supplier' => $s, 'bf' => $bf, 'rows' => $rows, 'closing' => $run];
        }
        return view('reports.statement', compact('suppliers', 'data'));
    }
    /** Balances of all suppliers as at a date. */
    public function balances(Request $r) {
        $asAt = $r->get('as_at', now()->toDateString());
        $rows = Supplier::withBalance($asAt)->orderBy('name')->get()
            ->when(!$r->boolean('all'), fn($c) => $c->filter(fn($s) => abs($s->balance) > 0.004))->values();
        return view('reports.balances', compact('rows', 'asAt'));
    }
}
