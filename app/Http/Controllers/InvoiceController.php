<?php
namespace App\Http\Controllers;
use App\Models\{Invoice, Supplier, Account};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller {
    public function index(Request $r) {
        $invoices = Invoice::with('supplier')->withSum('allocations', 'amount')
            ->when($r->supplier_id, fn($q, $v) => $q->where('supplier_id', $v))
            ->when($r->from, fn($q, $v) => $q->where('invoice_date', '>=', $v))
            ->when($r->to, fn($q, $v) => $q->where('invoice_date', '<=', $v))
            ->when($r->q, fn($q, $v) => $q->where('invoice_no', 'like', "%$v%"))
            ->when($r->status === 'open', fn($q) => $q->whereRaw('amount > COALESCE((select sum(amount) from receipt_allocations where invoice_id = invoices.id),0)'))
            ->when($r->status === 'paid', fn($q) => $q->whereRaw('amount <= COALESCE((select sum(amount) from receipt_allocations where invoice_id = invoices.id),0)'))
            ->orderByDesc('invoice_date')->orderByDesc('id')->paginate(25)->withQueryString();
        return view('invoices.index', [
            'invoices' => $invoices, 'suppliers' => Supplier::orderBy('name')->get(),
            'accounts' => Account::where('is_active', true)->whereIn('type', ['expense', 'asset'])->orderBy('code')->get(),
        ]);
    }
    public function store(Request $r) {
        $d = $r->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'account_id' => 'required|exists:accounts,id',
            'invoice_no' => ['required', 'max:50', Rule::unique('invoices')->where('supplier_id', $r->supplier_id)],
            'invoice_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:invoice_date',
            'amount' => 'required|numeric|gt:0',
            'description' => 'nullable|max:255',
        ]);
        $d['due_date'] = $d['due_date'] ?? \Carbon\Carbon::parse($d['invoice_date'])->addDays(Supplier::find($d['supplier_id'])->payment_terms_days);
        Invoice::create($d);
        if ($r->expectsJson()) { session()->flash('ok', 'Invoice captured.'); return response()->json(['ok' => true]); }
        return redirect()->route('invoices.index')->with('ok', 'Invoice captured.');
    }
    public function show(Invoice $invoice) {
        $invoice->load('supplier', 'account', 'allocations.receipt');
        return view('invoices.show', compact('invoice'));
    }
    public function destroy(Invoice $invoice) {
        if ($invoice->allocations()->exists())
            return back()->withErrors('Invoice has payments allocated; delete those receipts first.');
        $invoice->delete();
        return redirect()->route('invoices.index')->with('ok', 'Invoice deleted.');
    }
}
