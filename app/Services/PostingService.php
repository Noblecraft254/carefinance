<?php

namespace App\Services;

use App\Models\AccountingPeriod;
use App\Models\Journal;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Every module posts through here, so the GL, patient ledger, insurer ledger,
 * supplier ledger and petty cash reports can never disagree.
 *
 * Line keys: account_id, debit, credit, and optional patient_id, insurance_company_id,
 * supplier_id, payee_id, cost_center_id, cashbook_id, description.
 */
class PostingService
{
    private const DIMENSIONS = [
        'patient_id', 'insurance_company_id', 'supplier_id', 'debtor_id',
        'payee_id', 'cost_center_id', 'cashbook_id', 'description',
    ];

    public function post(
        string $date,
        array $lines,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?string $reference = null,
        ?string $description = null
    ): Journal {
        // journals.source_type is varchar(20) and NOT NULL in your payables schema.
        $sourceType = $sourceType ?: 'manual';
        if (strlen($sourceType) > 20) {
            throw new InvalidArgumentException("source_type '{$sourceType}' is longer than 20 characters.");
        }

        $lines = array_values(array_filter(
            $lines,
            fn ($l) => round(($l['debit'] ?? 0) + ($l['credit'] ?? 0), 2) > 0
        ));

        if (count($lines) < 2) {
            throw new InvalidArgumentException('A journal needs at least two lines with amounts.');
        }

        $debits = round(array_sum(array_column($lines, 'debit')), 2);
        $credits = round(array_sum(array_column($lines, 'credit')), 2);
        if (abs($debits - $credits) > 0.004) {
            throw new InvalidArgumentException("Journal does not balance: debits {$debits}, credits {$credits}.");
        }

        $closed = AccountingPeriod::where('is_closed', true)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->exists();
        if ($closed) {
            throw new InvalidArgumentException("The accounting period for {$date} is closed.");
        }

        return DB::transaction(function () use ($date, $lines, $sourceType, $sourceId, $reference, $description) {
            $journal = Journal::create([
                'journal_no'   => 'TMP-'.uniqid(),
                'journal_date' => $date,
                'source_type'  => $sourceType,
                'source_id'    => $sourceId,
                'reference'    => $reference,
                'description'  => $description,
                'created_by'   => auth()->id(),
            ]);
            $journal->update(['journal_no' => 'JV-'.str_pad($journal->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($lines as $l) {
                $journal->lines()->create(array_merge(
                    ['account_id' => $l['account_id'], 'debit' => $l['debit'] ?? 0, 'credit' => $l['credit'] ?? 0],
                    array_intersect_key($l, array_flip(self::DIMENSIONS))
                ));
            }

            return $journal->load('lines');
        });
    }

    /** Posted entries are never edited: reverse them with a mirror journal. */
    public function reverse(Journal $journal, string $date, ?string $reason = null): Journal
    {
        if ($journal->is_reversal) {
            throw new InvalidArgumentException('A reversal journal cannot itself be reversed.');
        }
        if (Journal::where('reversal_of', $journal->id)->exists()) {
            throw new InvalidArgumentException('This journal has already been reversed.');
        }

        return DB::transaction(function () use ($journal, $date, $reason) {
            $lines = $journal->lines->map(fn ($l) => array_merge(
                $l->only(self::DIMENSIONS),
                ['account_id' => $l->account_id, 'debit' => $l->credit, 'credit' => $l->debit]
            ))->all();

            $reversal = $this->post(
                $date, $lines, $journal->source_type, $journal->source_id,
                $journal->journal_no, 'Reversal of '.$journal->journal_no.($reason ? ': '.$reason : '')
            );
            $reversal->update(['reversal_of' => $journal->id, 'is_reversal' => true]);

            return $reversal;
        });
    }
}
