<?php

namespace App\Services;

use App\Models\BankTransfer;
use App\Models\Cashbook;
use App\Models\Journal;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TransferService
{
    public function __construct(private PostingService $posting) {}

    /** Move money between cashbooks: Dr the receiving cashbook account, Cr the sending one. */
    public function record(array $d): BankTransfer
    {
        if ((int) $d['from_cashbook_id'] === (int) $d['to_cashbook_id']) {
            throw new InvalidArgumentException('Choose two different cashbooks.');
        }

        return DB::transaction(function () use ($d) {
            $from = Cashbook::findOrFail($d['from_cashbook_id']);
            $to = Cashbook::findOrFail($d['to_cashbook_id']);
            if ($from->account_id === $to->account_id) {
                throw new InvalidArgumentException('Both cashbooks use the same GL account, so there is nothing to move.');
            }

            $t = BankTransfer::create([
                'transfer_no' => 'TMP-'.uniqid(), 'transfer_date' => $d['transfer_date'],
                'from_cashbook_id' => $from->id, 'to_cashbook_id' => $to->id, 'amount' => $d['amount'],
                'reference' => $d['reference'] ?? null, 'description' => $d['description'] ?? null,
                'created_by' => auth()->id(),
            ]);
            $t->update(['transfer_no' => 'TRF-'.str_pad($t->id, 6, '0', STR_PAD_LEFT)]);

            $text = mb_substr("Transfer {$t->transfer_no}: {$from->name} to {$to->name}".(($d['description'] ?? null) ? ' - '.$d['description'] : ''), 0, 191);
            $journal = $this->posting->post($d['transfer_date'], [
                ['account_id' => $to->account_id, 'debit' => $d['amount'], 'cashbook_id' => $to->id, 'description' => $text],
                ['account_id' => $from->account_id, 'credit' => $d['amount'], 'cashbook_id' => $from->id, 'description' => $text],
            ], 'transfer', $t->id, $d['reference'] ?? $t->transfer_no, $text);

            $t->update(['journal_id' => $journal->id]);

            return $t;
        });
    }

    public function reverse(BankTransfer $transfer, ?string $reason = null): void
    {
        DB::transaction(function () use ($transfer, $reason) {
            $transfer = BankTransfer::lockForUpdate()->findOrFail($transfer->id);
            if ($transfer->status !== 'posted') {
                throw new InvalidArgumentException('This transfer is already reversed.');
            }
            $this->posting->reverse(Journal::findOrFail($transfer->journal_id), now()->toDateString(), $reason);
            $transfer->update(['status' => 'reversed']);
        });
    }
}
