<?php

namespace App\Services;

use App\Models\BankReconciliation;
use App\Models\Cashbook;
use App\Models\JournalLine;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Matches the ledger lines on a bank cashbook against the bank statement.
 * Money in = debit on the cashbook account, money out = credit. A line can be cleared in one reconciliation only.
 * Difference = statement balance minus (everything cleared so far, including this reconciliation's ticks). It must be 0 to complete.
 */
class BankReconciliationService
{
    public function __construct(private CashbookService $cash) {}

    public function start(int $cashbookId, string $date, float $balance): BankReconciliation
    {
        $cb = Cashbook::findOrFail($cashbookId);
        if ($cb->type === 'petty_cash') {
            throw new InvalidArgumentException('Reconcile bank and M-Pesa cashbooks only.');
        }
        if (BankReconciliation::where('cashbook_id', $cb->id)->where('status', 'draft')->exists()) {
            throw new InvalidArgumentException('There is already a reconciliation in progress for this cashbook. Finish or discard it first.');
        }
        $last = BankReconciliation::where('cashbook_id', $cb->id)->where('status', 'completed')->max('statement_date');
        if ($last && $date < $last) {
            throw new InvalidArgumentException('The statement date cannot be earlier than the last completed reconciliation ('.date('d M Y', strtotime($last)).').');
        }

        return BankReconciliation::create(['cashbook_id' => $cb->id, 'statement_date' => $date, 'statement_balance' => $balance, 'created_by' => auth()->id()]);
    }

    /** Ledger lines on the cashbook account up to the statement date that no other reconciliation has cleared. */
    public function lines(BankReconciliation $r)
    {
        $cb = Cashbook::findOrFail($r->cashbook_id);

        return JournalLine::query()->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journal_lines.account_id', $cb->account_id)
            ->where('journals.journal_date', '<=', $r->statement_date->toDateString())
            ->whereNotIn('journal_lines.id', DB::table('bank_reconciliation_items')->where('reconciliation_id', '<>', $r->id)->select('journal_line_id'))
            ->orderBy('journals.journal_date')->orderBy('journal_lines.id')
            ->select('journal_lines.id', 'journal_lines.debit', 'journal_lines.credit', 'journal_lines.description', 'journals.journal_no', 'journals.journal_date', 'journals.source_type', 'journals.description as jdesc')
            ->get();
    }

    public function ticked(BankReconciliation $r): array
    {
        return DB::table('bank_reconciliation_items')->where('reconciliation_id', $r->id)->pluck('journal_line_id')->map(fn ($i) => (int) $i)->all();
    }

    /** Sum (debit - credit) of everything cleared by earlier completed reconciliations of this cashbook. */
    public function clearedBefore(BankReconciliation $r): float
    {
        return round((float) DB::table('bank_reconciliation_items as i')->join('bank_reconciliations as x', 'x.id', '=', 'i.reconciliation_id')
            ->join('journal_lines as jl', 'jl.id', '=', 'i.journal_line_id')
            ->where('x.cashbook_id', $r->cashbook_id)->where('x.status', 'completed')->where('x.id', '<>', $r->id)
            ->selectRaw('COALESCE(SUM(jl.debit - jl.credit),0) as b')->value('b'), 2);
    }

    public function save(BankReconciliation $r, array $ids, ?string $date = null, ?float $balance = null): BankReconciliation
    {
        return DB::transaction(function () use ($r, $ids, $date, $balance) {
            $r = BankReconciliation::lockForUpdate()->findOrFail($r->id);
            if ($r->status !== 'draft') {
                throw new InvalidArgumentException('This reconciliation is completed. Re-open it to make changes.');
            }
            $r->update(array_filter(['statement_date' => $date, 'statement_balance' => $balance], fn ($v) => $v !== null));
            $r->refresh();

            $allowed = $this->lines($r)->pluck('id')->map(fn ($i) => (int) $i)->all();
            $ids = array_values(array_intersect(array_unique(array_map('intval', $ids)), $allowed));

            DB::table('bank_reconciliation_items')->where('reconciliation_id', $r->id)->delete();
            foreach (array_chunk($ids, 500) as $chunk) {
                DB::table('bank_reconciliation_items')->insert(array_map(fn ($id) => ['reconciliation_id' => $r->id, 'journal_line_id' => $id], $chunk));
            }

            return $r;
        });
    }

    public function difference(BankReconciliation $r): float
    {
        $ticked = (float) DB::table('bank_reconciliation_items as i')->join('journal_lines as jl', 'jl.id', '=', 'i.journal_line_id')
            ->where('i.reconciliation_id', $r->id)->selectRaw('COALESCE(SUM(jl.debit - jl.credit),0) as b')->value('b');

        return round((float) $r->statement_balance - ($this->clearedBefore($r) + $ticked), 2);
    }

    public function complete(BankReconciliation $r, array $ids, ?string $date, ?float $balance): BankReconciliation
    {
        return DB::transaction(function () use ($r, $ids, $date, $balance) {
            $r = $this->save($r, $ids, $date, $balance);
            $diff = $this->difference($r);
            if (abs($diff) > 0.004) {
                throw new InvalidArgumentException('The difference is '.number_format($diff, 2).'. Tick the items that are on the bank statement until the difference is 0.00, or add missing bank entries first.');
            }
            $r->update(['status' => 'completed', 'completed_at' => now(), 'completed_by' => auth()->id()]);

            return $r;
        });
    }

    /** Only the latest completed reconciliation of a cashbook can be re-opened. */
    public function reopen(BankReconciliation $r): void
    {
        DB::transaction(function () use ($r) {
            $r = BankReconciliation::lockForUpdate()->findOrFail($r->id);
            if ($r->status !== 'completed') {
                throw new InvalidArgumentException('This reconciliation is not completed.');
            }
            if (BankReconciliation::where('cashbook_id', $r->cashbook_id)->where('id', '>', $r->id)->exists()) {
                throw new InvalidArgumentException('A later reconciliation exists for this cashbook. Re-open or discard that one first.');
            }
            $r->update(['status' => 'draft', 'completed_at' => null, 'completed_by' => null]);
        });
    }

    public function discard(BankReconciliation $r): void
    {
        if ($r->status !== 'draft') {
            throw new InvalidArgumentException('Only a reconciliation in progress can be discarded.');
        }
        DB::transaction(function () use ($r) {
            DB::table('bank_reconciliation_items')->where('reconciliation_id', $r->id)->delete();
            $r->delete();
        });
    }

    /** Reconciliation statement: bank balance, add deposits not yet banked, less payments not yet presented, equals the cashbook. */
    public function report(BankReconciliation $r): array
    {
        $cb = Cashbook::findOrFail($r->cashbook_id);
        $date = $r->statement_date->toDateString();

        $outstanding = JournalLine::query()->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journal_lines.account_id', $cb->account_id)->where('journals.journal_date', '<=', $date)
            ->whereNotIn('journal_lines.id', DB::table('bank_reconciliation_items as i')->join('bank_reconciliations as x', 'x.id', '=', 'i.reconciliation_id')
                ->where('x.cashbook_id', $r->cashbook_id)->where('x.status', 'completed')->where('x.id', '<=', $r->id)->select('i.journal_line_id'))
            ->orderBy('journals.journal_date')->orderBy('journal_lines.id')
            ->get(['journal_lines.debit', 'journal_lines.credit', 'journal_lines.description', 'journals.journal_no', 'journals.journal_date', 'journals.description as jdesc']);

        $fmt = fn ($d) => date('d M Y', strtotime($d));
        $in = $outstanding->where('debit', '>', 0);
        $out = $outstanding->where('credit', '>', 0);
        $stmt = (float) $r->statement_balance;
        $deposits = (float) $in->sum('debit');
        $payments = (float) $out->sum('credit');
        $adjusted = round($stmt + $deposits - $payments, 2);
        $book = $this->cash->balance($cb, $date);

        $rows = [['type' => 'total', 'cells' => ['', '', 'Balance per bank statement', $stmt]]];
        $rows[] = ['type' => 'section', 'label' => 'Add: money received but not yet on the bank statement'];
        foreach ($in as $l) $rows[] = ['cells' => [$fmt($l->journal_date), $l->journal_no, $l->description ?: $l->jdesc, (float) $l->debit]];
        $rows[] = ['type' => 'total', 'cells' => ['', '', 'Total deposits not yet banked', $deposits]];
        $rows[] = ['type' => 'section', 'label' => 'Less: payments not yet on the bank statement'];
        foreach ($out as $l) $rows[] = ['cells' => [$fmt($l->journal_date), $l->journal_no, $l->description ?: $l->jdesc, (float) $l->credit]];
        $rows[] = ['type' => 'total', 'cells' => ['', '', 'Total payments not yet presented', $payments]];
        $rows[] = ['type' => 'total', 'cells' => ['', '', 'Adjusted bank balance', $adjusted]];
        $rows[] = ['cells' => ['', '', 'Balance per cashbook at '.$fmt($date), $book]];
        $rows[] = ['type' => 'total', 'cells' => ['', '', 'Difference', round($adjusted - $book, 2)]];

        return ['title' => 'Bank reconciliation - '.$cb->name, 'subtitle' => 'As at '.$fmt($date).($r->status === 'completed' ? ' | completed '.$r->completed_at->format('d M Y H:i') : ' | in progress'),
                'columns' => ['Date', 'Journal', 'Description', 'Amount'], 'numeric' => [3], 'rows' => $rows];
    }
}
