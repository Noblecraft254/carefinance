<?php
namespace App\Http\Controllers;
use App\Models\{Receipt, Supplier, Account, Invoice, ReceiptAllocation, CreditNote};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\Ledger;

class ReceiptController extends Controller {
    public function index(Request $r) {
        $receipts = Receipt::with('supplier')->withSum('allocations', 'amount')
            ->when($r->supplier_id, fn($q, $v) => $q->where('supplier_id', $v))
            ->when($r->from, fn($q, $v) => $q->where('payment_date', '>=', $v))
            ->when($r->to, fn($q, $v) => $q->where('payment_date', '<=', $v))
            ->when($r->q, fn($q, $v) => $q->where(fn($w) => $w->where('receipt_no', 'like', "%$v%")->orWhere('reference', 'like', "%$v%")))
            ->when($r->status === 'reversed', fn($q) => $q->whereNotNull('reversed_at'))
            ->when($r->status === 'active', fn($q) => $q->whereNull('reversed_at'))
            ->orderByDesc('payment_date')->orderByDesc('id')->paginate(25)->withQueryString();
        return view('receipts.index', [
            'receipts' => $receipts,
            'suppliers' => Supplier::orderBy('name')->get(),
            'accounts' => Account::where('is_active', true)->where('type', 'asset')->orderBy('code')->get(),
        ]);
    }

    /**
     * JSON: invoices a payment/credit note can still be applied to, oldest due first.
     * ?receipt=ID or ?credit_note=ID adds back that document's own current allocation (for editing).
     * `balance` = amount available to allocate; `current` = this document's existing allocation.
     */
    public function openInvoices(Request $r, Supplier $supplier) {
        $rid = $r->integer('receipt'); $cid = $r->integer('credit_note');
        return $supplier->invoices()->whereNull('reversed_at')->withSettled()->orderBy('due_date')->get()
            ->map(function ($i) use ($rid, $cid) {
                $own = 0.0;
                if ($rid) $own = (float) $i->allocations()->where('receipt_id', $rid)->sum('amount');
                if ($cid) $own = (float) CreditNote::where('id', $cid)->where('invoice_id', $i->id)->whereNull('reversed_at')->sum('amount');
                return [
                    'id' => $i->id, 'invoice_no' => $i->invoice_no,
                    'invoice_date' => $i->invoice_date->format('Y-m-d'), 'due_date' => $i->due_date->format('Y-m-d'),
                    'amount' => $i->amount, 'balance' => round($i->balance + $own, 2), 'current' => $own,
                ];
            })->filter(fn($x) => $x['balance'] > 0.004)->values();
    }

    public function store(Request $r) {
        $this->save($r);
        return $this->done($r, 'Receipt captured.');
    }

    public function update(Request $r, Receipt $receipt) {
        if ($receipt->reversed_at) $this->fail('receipt', 'A reversed receipt cannot be edited.');
        $this->save($r, $receipt);
        return $this->done($r, 'Receipt updated.');
    }

    public function reverse(Request $r, Receipt $receipt) {
        if ($receipt->reversed_at) $this->fail('receipt', 'Receipt is already reversed.');
        $d = $r->validate([
            'reversed_at' => ['required', 'date', 'after_or_equal:' . $receipt->payment_date->toDateString()],
            'reversal_reason' => 'required|max:255',
        ]);
        DB::transaction(function () use ($receipt, $d) {
            $receipt->update($d);
            Ledger::reverse('receipt', $receipt->id, $d['reversed_at'], $d['reversal_reason']);
        });
        return $this->done($r, 'Receipt reversed.');
    }

    public function show(Receipt $receipt) {
        $receipt->load('supplier', 'account', 'allocations.invoice');
        return view('receipts.show', compact('receipt'));
    }

    private function save(Request $r, ?Receipt $receipt = null): void {
        $d = $r->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'account_id' => 'required|exists:accounts,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|gt:0',
            'method' => 'required|max:30', 'reference' => 'nullable|max:255', 'notes' => 'nullable|max:255',
            'alloc' => 'nullable|array', 'alloc.*' => 'nullable|numeric|min:0',
        ]);
        $alloc = collect($d['alloc'] ?? [])->filter(fn($v) => (float) $v > 0);
        if ($alloc->sum() > $d['amount'] + 0.001) $this->fail('alloc', 'Allocated total exceeds the receipt amount.');
        $fields = collect($d)->except('alloc')->all();

        DB::transaction(function () use ($fields, $d, $alloc, $receipt) {
            if ($receipt) { $receipt->allocations()->delete(); $receipt->update($fields); } // re-allocate from scratch
            $invoices = Invoice::where('supplier_id', $d['supplier_id'])->whereNull('reversed_at')
                ->whereIn('id', $alloc->keys())->withSettled()->lockForUpdate()->get()->keyBy('id');
            foreach ($alloc as $id => $amt) {
                $inv = $invoices[$id] ?? $this->fail('alloc', 'An invoice does not belong to this supplier or is reversed.');
                if ($amt > $inv->balance + 0.001) $this->fail('alloc', "Allocation to {$inv->invoice_no} exceeds its balance of " . number_format($inv->balance, 2) . '.');
            }
            if (!$receipt) {
                $receipt = Receipt::create($fields + ['receipt_no' => 'TMP' . uniqid()]);
                $receipt->update(['receipt_no' => 'RCP-' . str_pad($receipt->id, 6, '0', STR_PAD_LEFT)]);
            }
            foreach ($alloc as $id => $amt)
                ReceiptAllocation::create(['receipt_id' => $receipt->id, 'invoice_id' => $id, 'amount' => $amt]);
                Ledger::unpost('receipt', $receipt->id);
                Ledger::postReceipt($receipt);
        });
    }
    private function fail(string $field, string $msg): never { throw ValidationException::withMessages([$field => $msg]); }
    private function done(Request $r, string $msg) {
        session()->flash('ok', $msg);
        return $r->expectsJson() ? response()->json(['ok' => true]) : redirect()->route('receipts.index');
    }
}
