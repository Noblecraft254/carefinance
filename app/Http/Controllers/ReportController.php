<?php
namespace App\Http\Controllers;
use App\Models\{Supplier, Invoice, Receipt, CreditNote};
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller {
    /** Supplier statement between two dates, with reversals shown as their own lines. */
    public function statement(Request $r) {
        $suppliers = Supplier::orderBy('name')->get();
        $data = null;
        if ($r->supplier_id) {
            $r->validate(['supplier_id' => 'exists:suppliers,id', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from']);
            $from = $r->from; $to = $r->to;
            $s = Supplier::withBalance(Carbon::parse($from)->subDay()->toDateString())->findOrFail($r->supplier_id);
            $bf = $s->balance;

            $rows = collect();
            $in = fn($d) => $d && $d->toDateString() >= $from && $d->toDateString() <= $to;
            $push = function ($date, $ref, $desc, $debit, $credit, $k) use (&$rows) {
                $rows->push(compact('date', 'ref', 'desc', 'debit', 'credit', 'k'));
            };
            $range = fn($q, $col) => $q->where(fn($w) => $w->whereBetween($col, [$from, $to])->orWhereBetween('reversed_at', [$from, $to]));

            foreach ($range(Invoice::where('supplier_id', $s->id), 'invoice_date')->get() as $i) {
                if ($in($i->invoice_date)) $push($i->invoice_date, $i->invoice_no, $i->description ?: 'Invoice', 0, $i->amount, 1);
                if ($in($i->reversed_at)) $push($i->reversed_at, $i->invoice_no, 'Reversal of invoice: ' . $i->reversal_reason, $i->amount, 0, 4);
            }
            foreach ($range(Receipt::where('supplier_id', $s->id), 'payment_date')->get() as $p) {
                if ($in($p->payment_date)) $push($p->payment_date, $p->receipt_no, 'Payment ' . $p->method . ($p->reference ? " ({$p->reference})" : ''), $p->amount, 0, 2);
                if ($in($p->reversed_at)) $push($p->reversed_at, $p->receipt_no, 'Reversal of payment: ' . $p->reversal_reason, 0, $p->amount, 5);
            }
            foreach ($range(CreditNote::where('supplier_id', $s->id), 'note_date')->get() as $c) {
                if ($in($c->note_date)) $push($c->note_date, $c->credit_note_no, 'Credit note' . ($c->reason ? ": {$c->reason}" : ''), $c->amount, 0, 3);
                if ($in($c->reversed_at)) $push($c->reversed_at, $c->credit_note_no, 'Reversal of credit note: ' . $c->reversal_reason, 0, $c->amount, 6);
            }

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
