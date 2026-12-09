<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Models\Setting;
use App\Services\PostingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/** Manual journals and opening balances (both post through the same engine as every other module). */
class JournalController extends Controller
{
    /** Control accounts hold sub-ledger detail (insurer, patient, debtor, supplier), so they cannot be journalled by hand. */
    private function controlIds(): array
    {
        return Setting::whereIn('key', ['insurance_control', 'other_receivables_control', 'trade_payables_control'])
            ->whereNotNull('account_id')->pluck('account_id')->map(fn ($v) => (int) $v)->all();
    }

    public function index(Request $request)
    {
        $rows = Journal::query()->whereIn('source_type', ['manual', 'opening'])
            ->selectRaw('journals.*, (SELECT COALESCE(SUM(debit),0) FROM journal_lines WHERE journal_id = journals.id) AS total')
            ->selectRaw('EXISTS(SELECT 1 FROM journals r WHERE r.reversal_of = journals.id) AS reversed')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('journal_no', 'like', "%{$s}%")->orWhere('description', 'like', "%{$s}%")->orWhere('reference', 'like', "%{$s}%")))
            ->orderByDesc('journal_date')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('journals.index', compact('rows'));
    }

    public function create()
    {
        return view('journals.create', ['accounts' => Account::where('is_active', true)->orderBy('code')->get(), 'controls' => $this->controlIds()]);
    }

    public function store(Request $request, PostingService $posting)
    {
        $data = $request->validate([
            'journal_date' => ['required', 'date'], 'reference' => ['nullable', 'max:100'], 'description' => ['required', 'max:191'],
            'lines' => ['required', 'array'], 'lines.*.account_id' => ['nullable', 'exists:accounts,id'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'], 'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $lines = collect($data['lines'])->filter(fn ($l) => ! empty($l['account_id']) && ((float) ($l['debit'] ?? 0) + (float) ($l['credit'] ?? 0)) > 0)->values();
        if ($lines->contains(fn ($l) => (float) ($l['debit'] ?? 0) > 0 && (float) ($l['credit'] ?? 0) > 0)) {
            return back()->withInput()->withErrors(['journal' => 'A line must be either a debit or a credit, not both.']);
        }
        if ($lines->contains(fn ($l) => in_array((int) $l['account_id'], $this->controlIds(), true))) {
            return back()->withInput()->withErrors(['journal' => 'Insurance, payables and other receivables control accounts cannot be used in a manual journal. Post those through their own screens so the patient, insurer, supplier or debtor is recorded.']);
        }

        try {
            $j = $posting->post($data['journal_date'], $lines->map(fn ($l) => [
                'account_id' => $l['account_id'], 'debit' => round((float) ($l['debit'] ?? 0), 2), 'credit' => round((float) ($l['credit'] ?? 0), 2),
                'description' => mb_substr($l['description'] ?? $data['description'], 0, 191) ?: $data['description'],
            ])->all(), 'manual', null, $data['reference'] ?? null, $data['description']);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['journal' => $e->getMessage()]);
        }

        return redirect()->route('journals.index')->with('status', "{$j->journal_no} posted.");
    }

    public function reverse(Request $request, Journal $journal, PostingService $posting)
    {
        if (! in_array($journal->source_type, ['manual', 'opening'], true)) {
            return back()->withErrors(['journal' => 'Only manual and opening journals can be reversed here.']);
        }
        try {
            $posting->reverse($journal, now()->toDateString(), $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['journal' => $e->getMessage()]);
        }

        return back()->with('status', "{$journal->journal_no} reversed.");
    }

    // ---- opening balances ----------------------------------------------------

    public function opening()
    {
        return view('journals.opening', [
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
            'controls' => $this->controlIds(),
            'existing' => Journal::where('source_type', 'opening')->where('is_reversal', false)
                ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('journals as r')->whereColumn('r.reversal_of', 'journals.id'))->orderBy('journal_date')->get(),
        ]);
    }

    public function storeOpening(Request $request, PostingService $posting)
    {
        $data = $request->validate([
            'journal_date' => ['required', 'date'], 'balancing_account_id' => ['nullable', 'exists:accounts,id'],
            'amounts' => ['required', 'array'], 'amounts.*.debit' => ['nullable', 'numeric', 'min:0'], 'amounts.*.credit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $lines = [];
        foreach ($data['amounts'] as $accountId => $a) {
            $dr = round((float) ($a['debit'] ?? 0), 2); $cr = round((float) ($a['credit'] ?? 0), 2);
            if ($dr > 0 && $cr > 0) return back()->withInput()->withErrors(['journal' => 'An account cannot have both a debit and a credit opening balance.']);
            if ($dr + $cr <= 0) continue;
            if (in_array((int) $accountId, $this->controlIds(), true)) {
                return back()->withInput()->withErrors(['journal' => 'Opening balances for the insurance, payables and other receivables control accounts must come in as claims, supplier invoices or debtor invoices, so each balance has an owner.']);
            }
            $lines[] = ['account_id' => (int) $accountId, 'debit' => $dr, 'credit' => $cr, 'description' => 'Opening balance'];
        }
        if (! $lines) {
            return back()->withInput()->withErrors(['journal' => 'Enter at least one opening balance.']);
        }

        $diff = round(array_sum(array_column($lines, 'debit')) - array_sum(array_column($lines, 'credit')), 2);
        if (abs($diff) > 0.004) {
            if (empty($data['balancing_account_id'])) {
                return back()->withInput()->withErrors(['journal' => 'The balances are '.number_format(abs($diff), 2).' out of balance ('.($diff > 0 ? 'debits exceed credits' : 'credits exceed debits').'). Choose a balancing account, normally opening balance equity, or correct the figures.']);
            }
            $lines[] = ['account_id' => (int) $data['balancing_account_id'], 'debit' => $diff < 0 ? -$diff : 0, 'credit' => $diff > 0 ? $diff : 0, 'description' => 'Opening balance (balancing)'];
        }

        try {
            $j = $posting->post($data['journal_date'], $lines, 'opening', null, 'OPENING', 'Opening balances as at '.$data['journal_date']);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['journal' => $e->getMessage()]);
        }

        return redirect()->route('journals.index')->with('status', "{$j->journal_no}: opening balances posted.");
    }
}
