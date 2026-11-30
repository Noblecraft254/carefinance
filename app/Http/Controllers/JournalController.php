<?php
namespace App\Http\Controllers;
use App\Models\{Account, Journal};
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalController extends Controller {
    public function index(Request $r) {
        $journals = Journal::with('lines.account')
            ->when($r->source, fn($q, $v) => $q->where('source_type', $v))
            ->when($r->from, fn($q, $v) => $q->where('journal_date', '>=', $v))
            ->when($r->to, fn($q, $v) => $q->where('journal_date', '<=', $v))
            ->when($r->q, fn($q, $v) => $q->where(fn($w) => $w->where('journal_no', 'like', "%$v%")->orWhere('description', 'like', "%$v%")))
            ->orderByDesc('journal_date')->orderByDesc('id')->paginate(25)->withQueryString();
        return view('gl.journals', [
            'journals' => $journals,
            'reversed' => Journal::where('source_type', 'manual')->where('is_reversal', true)->pluck('source_id')->all(),
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    /** Manual journal (opening cash/bank balances, capital, income, adjustments...). */
    public function store(Request $r) {
        $d = $r->validate([
            'journal_date' => 'required|date', 'description' => 'required|max:255',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|exists:accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0', 'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.description' => 'nullable|max:255',
        ]);
        $ap = Ledger::account('ap')->id;
        foreach ($d['lines'] as $l)
            if ((int) $l['account_id'] === $ap)
                throw ValidationException::withMessages(['lines' => 'Accounts Payable is posted by invoices, receipts and credit notes only.']);
        DB::transaction(function () use ($d) {
            $j = Ledger::post('manual', null, $d['journal_date'], $d['description'], $d['lines']);
            $j->update(['source_id' => $j->id]);
        });
        session()->flash('ok', 'Journal posted.');
        return $r->expectsJson() ? response()->json(['ok' => true]) : redirect()->route('journals.index');
    }

    public function reverse(Request $r, Journal $journal) {
        $already = Journal::where('source_type', 'manual')->where('source_id', $journal->id)->where('is_reversal', true)->exists();
        if ($journal->source_type !== 'manual' || $journal->is_reversal || $already)
            throw ValidationException::withMessages(['journal' => 'Only a live manual journal can be reversed here. Reverse invoices, receipts and credit notes from their own lists.']);
        $d = $r->validate([
            'reversed_at' => ['required', 'date', 'after_or_equal:' . $journal->journal_date->toDateString()],
            'reversal_reason' => 'required|max:255',
        ]);
        DB::transaction(fn() => Ledger::reverse('manual', $journal->id, $d['reversed_at'], $d['reversal_reason']));
        session()->flash('ok', 'Journal reversed.');
        return $r->expectsJson() ? response()->json(['ok' => true]) : redirect()->route('journals.index');
    }
}
