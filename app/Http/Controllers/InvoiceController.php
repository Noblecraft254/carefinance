<?php
namespace App\Http\Controllers;
use App\Models\{Invoice, Supplier, Account};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller {
    public function index(Request $r) {
        $settled = Invoice::settledSql();
        $invoices = Invoice::with('supplier')->withSettled()
            ->when($r->supplier_id, fn($q, $v) => $q->where('supplier_id', $v))
            ->when($r->from, fn($q, $v) => $q->where('invoice_date', '>=', $v))
            ->when($r->to, fn($q, $v) => $q->where('invoice_date', '<=', $v))
            ->when($r->q, fn($q, $v) => $q->where('invoice_no', 'like', "%$v%"))
            ->when($r->status === 'open', fn($q) => $q->whereNull('invoices.reversed_at')->whereRaw("invoices.amount > $settled"))
            ->when($r->status === 'paid', fn($q) => $q->whereNull('invoices.reversed_at')->whereRaw("invoices.amount <= $settled"))
            ->when($r->status === 'reversed', fn($q) => $q->whereNotNull('invoices.reversed_at'))
            ->orderByDesc('invoice_date')->orderByDesc('id')->paginate(25)->withQueryString();
        return view('invoices.index', [
            'invoices' => $invoices,
            'suppliers' => Supplier::orderBy('name')->get(),
            'accounts' => Account::where('is_active', true)->whereIn('type', ['expense', 'asset'])->orderBy('code')->get(),
        ]);
    }

    public function store(Request $r) {
        Invoice::create($this->data($r));
        return $this->done($r, 'Invoice captured.');
    }

    public function update(Request $r, Invoice $invoice) {
        if ($invoice->reversed_at) $this->fail('invoice', 'A reversed invoice cannot be edited.');
        $d = $this->data($r, $invoice);
        if ((int) $d['supplier_id'] !== $invoice->supplier_id
            && ($invoice->allocations()->exists() || $invoice->creditNotes()->exists()))
            $this->fail('supplier_id', 'Supplier cannot be changed once payments or credit notes exist for this invoice.');
        $settled = $invoice->paid;
        if ($d['amount'] + 0.001 < $settled)
            $this->fail('amount', 'Amount cannot be less than the ' . number_format($settled, 2) . ' already paid/credited.');
        $invoice->update($d);
        return $this->done($r, 'Invoice updated.');
    }

    public function reverse(Request $r, Invoice $invoice) {
        if ($invoice->reversed_at) $this->fail('invoice', 'Invoice is already reversed.');
        $d = $r->validate([
            'reversed_at' => ['required', 'date', 'after_or_equal:' . $invoice->invoice_date->toDateString()],
            'reversal_reason' => 'required|max:255',
        ]);
        if ($invoice->paid > 0.004)
            $this->fail('invoice', 'Payments or credit notes are applied to this invoice. Reverse those first.');
        $invoice->update($d);
        return $this->done($r, 'Invoice reversed.');
    }

    public function show(Invoice $invoice) {
        $invoice->load('supplier', 'account', 'allocations.receipt', 'creditNotes');
        return view('invoices.show', compact('invoice'));
    }

    private function data(Request $r, ?Invoice $inv = null): array {
        $d = $r->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'account_id' => 'required|exists:accounts,id',
            'invoice_no' => ['required', 'max:50', Rule::unique('invoices')->where('supplier_id', $r->supplier_id)->ignore($inv)],
            'invoice_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:invoice_date',
            'amount' => 'required|numeric|gt:0',
            'description' => 'nullable|max:255',
        ]);
        $d['due_date'] = $d['due_date'] ?? Carbon::parse($d['invoice_date'])->addDays(Supplier::find($d['supplier_id'])->payment_terms_days);
        return $d;
    }
    private function fail(string $field, string $msg): never { throw ValidationException::withMessages([$field => $msg]); }
    private function done(Request $r, string $msg) {
        session()->flash('ok', $msg);
        return $r->expectsJson() ? response()->json(['ok' => true]) : redirect()->route('invoices.index');
    }
}
