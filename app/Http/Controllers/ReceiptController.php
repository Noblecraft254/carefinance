<?php
namespace App\Http\Controllers;
use App\Models\{Receipt, Supplier, Account, Invoice, ReceiptAllocation};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceiptController extends Controller {
    public function index(Request $r) {
        $receipts = Receipt::with('supplier')->withSum('allocations', 'amount')
            ->when($r->supplier_id, fn($q, $v) => $q->where('supplier_id', $v))
            ->when($r->from, fn($q, $v) => $q->where('payment_date', '>=', $v))
            ->when($r->to, fn($q, $v) => $q->where('payment_date', '<=', $v))
            ->when($r->q, fn($q, $v) => $q->where(fn($w) => $w->where('receipt_no', 'like', "%$v%")->orWhere('reference', 'like', "%$v%")))
            ->orderByDesc('payment_date')->orderByDesc('id')->paginate(25)->withQueryString();
        return view('receipts.index', [
            'receipts' => $receipts, 'suppliers' => Supplier::orderBy('name')->get(),
            'accounts' => Account::where('is_active', true)->where('type', 'asset')->orderBy('code')->get(),
        ]);
    }
    /** JSON: unpaid invoices for a supplier, oldest first. */
    public function openInvoices(Supplier $supplier) {
        return $supplier->invoices()->withSum('allocations', 'amount')->orderBy('due_date')->get()
            ->filter(fn($i) => $i->balance > 0)->values()
            ->map(fn($i) => [
                'id' => $i->id, 'invoice_no' => $i->invoice_no,
                'invoice_date' => $i->invoice_date->format('Y-m-d'), 'due_date' => $i->due_date->format('Y-m-d'),
                'amount' => $i->amount, 'balance' => $i->balance,
            ]);
    }
    public function store(Request $r) {
        $d = $r->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'account_id' => 'required|exists:accounts,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|gt:0',
            'method' => 'required|max:30', 'reference' => 'nullable|max:255', 'notes' => 'nullable|max:255',
            'alloc' => 'nullable|array', 'alloc.*' => 'nullable|numeric|min:0',
        ]);
        $alloc = collect($d['alloc'] ?? [])->filter(fn($v) => (float) $v > 0);
        if ($alloc->sum() > $d['amount'] + 0.001)
            throw ValidationException::withMessages(['alloc' => 'Allocated total exceeds the receipt amount.']);

        DB::transaction(function () use ($d, $alloc) {
            $invoices = Invoice::where('supplier_id', $d['supplier_id'])->whereIn('id', $alloc->keys())
                ->withSum('allocations', 'amount')->lockForUpdate()->get()->keyBy('id');
            foreach ($alloc as $id => $amt) {
                $inv = $invoices[$id] ?? abort(422, 'Invoice does not belong to supplier.');
                if ($amt > $inv->balance + 0.001) abort(422, "Allocation to {$inv->invoice_no} exceeds its balance.");
            }
            $receipt = Receipt::create(collect($d)->except('alloc')->put('receipt_no', 'TMP' . uniqid())->all());
            $receipt->update(['receipt_no' => 'RCP-' . str_pad($receipt->id, 6, '0', STR_PAD_LEFT)]);
            foreach ($alloc as $id => $amt)
                ReceiptAllocation::create(['receipt_id' => $receipt->id, 'invoice_id' => $id, 'amount' => $amt]);
        });
        if ($r->expectsJson()) { session()->flash('ok', 'Receipt captured.'); return response()->json(['ok' => true]); }
        return redirect()->route('receipts.index')->with('ok', 'Receipt captured.');
    }
    public function show(Receipt $receipt) {
        $receipt->load('supplier', 'account', 'allocations.invoice');
        return view('receipts.show', compact('receipt'));
    }
    public function destroy(Receipt $receipt) {
        $receipt->delete(); // allocations cascade
        return redirect()->route('receipts.index')->with('ok', 'Receipt deleted.');
    }
}
