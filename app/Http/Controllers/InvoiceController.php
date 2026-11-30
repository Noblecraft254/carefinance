<?php
namespace App\Http\Controllers;
use App\Models\{Invoice, Supplier, Account};
use App\Services\Ledger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller {
    public function index(Request $r) {
        $settled = Invoice::settledSql();
        $invoices = Invoice::with('supplier', 'items')->withSettled()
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
        [$d, $items] = $this->data($r);
        DB::transaction(function () use ($d, $items) {
            $inv = Invoice::create($d);
            $inv->items()->createMany($items->all());
            Ledger::postInvoice($inv);
        });
        return $this->done($r, 'Invoice captured.');
    }

    public function update(Request $r, Invoice $invoice) {
        if ($invoice->reversed_at) $this->fail('invoice', 'A reversed invoice cannot be edited.');
        [$d, $items] = $this->data($r, $invoice);
        if ((int) $d['supplier_id'] !== $invoice->supplier_id
            && ($invoice->allocations()->exists() || $invoice->creditNotes()->exists()))
            $this->fail('supplier_id', 'Supplier cannot be changed once payments or credit notes exist for this invoice.');
        $settled = $invoice->paid;
        if ($d['amount'] + 0.001 < $settled)
            $this->fail('items', 'Invoice total cannot be less than the ' . number_format($settled, 2) . ' already paid/credited.');

        DB::transaction(function () use ($invoice, $d, $items) {
            $invoice->update($d);
            $invoice->items()->delete();
            $invoice->items()->createMany($items->all());
            Ledger::unpost('invoice', $invoice->id);
            Ledger::postInvoice($invoice);
        });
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
        DB::transaction(function () use ($invoice, $d) {
            $invoice->update($d);
            Ledger::reverse('invoice', $invoice->id, $d['reversed_at'], $d['reversal_reason']);
        });
        return $this->done($r, 'Invoice reversed.');
    }

    public function show(Invoice $invoice) {
        $invoice->load('supplier', 'items.account', 'allocations.receipt', 'creditNotes');
        return view('invoices.show', compact('invoice'));
    }

    /** @return array{0: array, 1: \Illuminate\Support\Collection} header data (with computed total) and item rows */
    private function data(Request $r, ?Invoice $inv = null): array {
        $d = $r->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'invoice_no' => ['required', 'max:50', Rule::unique('invoices')->where('supplier_id', $r->supplier_id)->ignore($inv)],
            'invoice_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:invoice_date',
            'description' => 'nullable|max:255',
            'items' => 'required|array|min:1',
            'items.*.account_id' => 'required|exists:accounts,id',
            'items.*.description' => 'nullable|max:255',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);
        $items = collect($d['items'])->values()->map(fn($i) => [
            'account_id' => $i['account_id'], 'description' => $i['description'] ?? null,
            'quantity' => $i['quantity'], 'unit_price' => $i['unit_price'],
            'line_total' => round($i['quantity'] * $i['unit_price'], 2),
        ]);
        unset($d['items']);
        $d['amount'] = round($items->sum('line_total'), 2);
        if ($d['amount'] <= 0) $this->fail('items', 'Invoice total must be greater than zero.');
        $d['due_date'] = $d['due_date'] ?? Carbon::parse($d['invoice_date'])->addDays(Supplier::find($d['supplier_id'])->payment_terms_days);
        return [$d, $items];
    }
    private function fail(string $field, string $msg): never { throw ValidationException::withMessages([$field => $msg]); }
    private function done(Request $r, string $msg) {
        session()->flash('ok', $msg);
        return $r->expectsJson() ? response()->json(['ok' => true]) : redirect()->route('invoices.index');
    }
}
