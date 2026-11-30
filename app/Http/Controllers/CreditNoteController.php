<?php
namespace App\Http\Controllers;
use App\Models\{CreditNote, Supplier, Account, Invoice};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\Ledger;

class CreditNoteController extends Controller {
    public function index(Request $r) {
        $creditNotes = CreditNote::with(['supplier', 'invoice'])
            ->when($r->supplier_id, fn($q, $v) => $q->where('supplier_id', $v))
            ->when($r->from, fn($q, $v) => $q->where('note_date', '>=', $v))
            ->when($r->to, fn($q, $v) => $q->where('note_date', '<=', $v))
            ->when($r->q, fn($q, $v) => $q->where(fn($w) => $w->where('credit_note_no', 'like', "%$v%")->orWhere('reason', 'like', "%$v%")))
            ->when($r->status === 'reversed', fn($q) => $q->whereNotNull('reversed_at'))
            ->when($r->status === 'active', fn($q) => $q->whereNull('reversed_at'))
            ->orderByDesc('note_date')->orderByDesc('id')->paginate(25)->withQueryString();
        return view('credit-notes.index', [
            'creditNotes' => $creditNotes,
            'suppliers' => Supplier::orderBy('name')->get(),
            'accounts' => Account::where('is_active', true)->whereIn('type', ['expense', 'asset'])->orderBy('code')->get(),
        ]);
    }

    public function store(Request $r) {
        $this->save($r);
        return $this->done($r, 'Credit note captured.');
    }

    public function update(Request $r, CreditNote $creditNote) {
        if ($creditNote->reversed_at) $this->fail('credit_note', 'A reversed credit note cannot be edited.');
        $this->save($r, $creditNote);
        return $this->done($r, 'Credit note updated.');
    }

    public function reverse(Request $r, CreditNote $creditNote) {
        if ($creditNote->reversed_at) $this->fail('credit_note', 'Credit note is already reversed.');
        $d = $r->validate([
            'reversed_at' => ['required', 'date', 'after_or_equal:' . $creditNote->note_date->toDateString()],
            'reversal_reason' => 'required|max:255',
        ]);
        DB::transaction(function () use ($creditNote, $d) {
            $creditNote->update($d);
            Ledger::reverse('credit_note', $creditNote->id, $d['reversed_at'], $d['reversal_reason']);
        });
        return $this->done($r, 'Credit note reversed.');
    }

private function save(Request $r, ?CreditNote $cn = null): void {
    $d = $r->validate([
        'supplier_id' => 'required|exists:suppliers,id',
        'account_id' => 'required|exists:accounts,id',
        'invoice_id' => 'required|exists:invoices,id',   // now mandatory
        'note_date' => 'required|date',
        'amount' => 'required|numeric|gt:0',
        'reason' => 'nullable|max:255',
    ]);

    DB::transaction(function () use ($d, $cn) {
        $inv = Invoice::withSettled()->lockForUpdate()->find($d['invoice_id']);
        if ($inv->supplier_id != $d['supplier_id'] || $inv->reversed_at)
            $this->fail('invoice_id', 'Invoice does not belong to this supplier or is reversed.');

        // when editing, this credit note's own amount is added back before comparing
        $own = ($cn && !$cn->reversed_at && $cn->invoice_id == $inv->id) ? $cn->amount : 0;
        $available = round($inv->balance + $own, 2);

        if ($available <= 0)
            $this->fail('invoice_id', 'This invoice has no outstanding balance to credit.');
        if ($d['amount'] > $available + 0.001)
            $this->fail('amount', 'Credit note cannot exceed the outstanding balance of ' . number_format($available, 2) . '.');

        if ($cn) { $cn->update($d); } else {
            $cn = CreditNote::create($d + ['credit_note_no' => 'TMP' . uniqid()]);
            $cn->update(['credit_note_no' => 'CN-' . str_pad($cn->id, 6, '0', STR_PAD_LEFT)]);
        }
        Ledger::unpost('credit_note', $cn->id);
        Ledger::postCreditNote($cn);
    });
}
    private function fail(string $field, string $msg): never { throw ValidationException::withMessages([$field => $msg]); }
    private function done(Request $r, string $msg) {
        session()->flash('ok', $msg);
        return $r->expectsJson() ? response()->json(['ok' => true]) : redirect()->route('credit-notes.index');
    }
}
