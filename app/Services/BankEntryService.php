<?php

namespace App\Services;

use App\Models\BankEntry;
use App\Models\Cashbook;
use App\Models\Journal;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Items that reach the bank before the cashbook knows about them. Each one posts to its own GL account:
 *   interest / other money in:   Dr bank (cashbook), Cr income or other account
 *   charges / other money out:   Dr expense or other account, Cr bank (cashbook)
 */
class BankEntryService
{
    public function __construct(private PostingService $posting) {}

    /** Control accounts need a patient, insurer, supplier or debtor on every line, so they cannot be used here. */
    private function controlIds(): array
    {
        return Setting::whereIn('key', ['insurance_control', 'other_receivables_control', 'trade_payables_control'])->pluck('account_id')->filter()->map(fn ($i) => (int) $i)->all();
    }

    public function record(array $d): BankEntry
    {
        $type = BankEntry::TYPES[$d['type']] ?? throw new InvalidArgumentException('Unknown entry type.');
        $cashbook = Cashbook::findOrFail($d['cashbook_id']);
        if ($cashbook->type === 'petty_cash') {
            throw new InvalidArgumentException('Bank entries are for bank and M-Pesa cashbooks.');
        }

        $accountId = (int) ($d['account_id'] ?? 0);
        if (! $accountId && $type[2]) {
            $accountId = (int) Setting::where('key', $type[2])->value('account_id');
        }
        if (! $accountId) {
            throw new InvalidArgumentException('Choose the GL account for this entry'.($type[2] ? ', or map it under Setup > Control accounts.' : '.'));
        }
        if ($accountId === (int) $cashbook->account_id) {
            throw new InvalidArgumentException('The GL account cannot be the cashbook account itself.');
        }
        if (in_array($accountId, $this->controlIds(), true)) {
            throw new InvalidArgumentException('Insurance, payables and other receivables control accounts cannot be used here. Post those through their own screens.');
        }

        return DB::transaction(function () use ($d, $type, $cashbook, $accountId) {
            $e = BankEntry::create([
                'entry_no' => 'TMP-'.uniqid(), 'entry_date' => $d['entry_date'], 'cashbook_id' => $cashbook->id, 'type' => $d['type'],
                'amount' => $d['amount'], 'account_id' => $accountId, 'reference' => $d['reference'] ?? null,
                'description' => $d['description'] ?? null, 'created_by' => auth()->id(),
            ]);
            $e->update(['entry_no' => 'BNK-'.str_pad((string) $e->id, 6, '0', STR_PAD_LEFT)]);

            $text = mb_substr($type[0].' - '.$cashbook->name.(($d['description'] ?? null) ? ': '.$d['description'] : ''), 0, 191);
            $bank = ['account_id' => $cashbook->account_id, 'cashbook_id' => $cashbook->id, 'description' => $text];
            $other = ['account_id' => $accountId, 'description' => $text];
            $lines = $type[1]
                ? [$bank + ['debit' => $d['amount']], $other + ['credit' => $d['amount']]]
                : [$other + ['debit' => $d['amount']], $bank + ['credit' => $d['amount']]];

            $journal = $this->posting->post($d['entry_date'], $lines, 'bank_entry', $e->id, $d['reference'] ?? $e->entry_no, $text);
            $e->update(['journal_id' => $journal->id]);

            return $e;
        });
    }

    public function reverse(BankEntry $entry, ?string $reason = null): void
    {
        DB::transaction(function () use ($entry, $reason) {
            $e = BankEntry::lockForUpdate()->findOrFail($entry->id);
            if ($e->status !== 'posted') {
                throw new InvalidArgumentException('This entry is already reversed.');
            }
            $cleared = DB::table('bank_reconciliation_items as i')->join('journal_lines as jl', 'jl.id', '=', 'i.journal_line_id')
                ->where('jl.journal_id', $e->journal_id)->exists();
            if ($cleared) {
                throw new InvalidArgumentException('This entry has been reconciled. Re-open that reconciliation first.');
            }
            $this->posting->reverse(Journal::findOrFail($e->journal_id), now()->toDateString(), $reason);
            $e->update(['status' => 'reversed']);
        });
    }
}
