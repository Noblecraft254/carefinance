<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Cashbook;
use App\Models\Debtor;
use App\Models\Journal;
use App\Models\ReceivableCreditNote;
use App\Models\ReceivableInvoice;
use App\Models\ReceivableReceipt;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Other (non-insurance) receivables: debtor invoices and receipts, posted through the shared GL. */
class ReceivableService
{
    public function __construct(private PostingService $posting) {}

    /** Invoice: Dr other receivables control (tagged debtor), Cr one revenue account per line. */
    public function createInvoice(array $d, array $lines): ReceivableInvoice
    {
        $lines = array_values(array_filter($lines, fn ($l) => (float) ($l['amount'] ?? 0) > 0));
        if (! $lines) {
            throw new InvalidArgumentException('Add at least one invoice line with an amount.');
        }
        foreach ($lines as $l) {
            if (empty($l['account_id']) || ! Account::whereKey($l['account_id'])->exists()) {
                throw new InvalidArgumentException('Choose a revenue account on every invoice line.');
            }
        }
        $total = round(array_sum(array_map(fn ($l) => (float) $l['amount'], $lines)), 2);

        return DB::transaction(function () use ($d, $lines, $total) {
            $no = trim($d['invoice_no'] ?? '');
            if ($no !== '' && ReceivableInvoice::where('invoice_no', $no)->exists()) {
                throw new InvalidArgumentException("Invoice number {$no} already exists.");
            }

            $invoice = ReceivableInvoice::create([
                'invoice_no' => $no !== '' ? $no : 'TMP-'.uniqid(), 'debtor_id' => $d['debtor_id'],
                'invoice_date' => $d['invoice_date'], 'due_date' => $d['due_date'] ?? null,
                'description' => $d['description'] ?? null, 'total' => $total, 'created_by' => auth()->id(),
            ]);
            if ($no === '') {
                $invoice->update(['invoice_no' => 'RINV-'.str_pad($invoice->id, 6, '0', STR_PAD_LEFT)]);
            }

            $debtor = Debtor::findOrFail($d['debtor_id']);
            $text = mb_substr("Invoice {$invoice->invoice_no} - {$debtor->name}", 0, 191);
            $journalLines = [['account_id' => Setting::account_id('other_receivables_control'), 'debit' => $total, 'debtor_id' => $debtor->id, 'description' => $text]];
            foreach ($lines as $l) {
                $invoice->lines()->create(['account_id' => $l['account_id'], 'description' => $l['description'] ?? null, 'amount' => round((float) $l['amount'], 2)]);
                $journalLines[] = ['account_id' => $l['account_id'], 'credit' => round((float) $l['amount'], 2), 'description' => mb_substr(($l['description'] ?? '') ?: $text, 0, 191)];
            }

            $journal = $this->posting->post($d['invoice_date'], $journalLines, 'recv_invoice', $invoice->id, $invoice->invoice_no, $text);
            $invoice->update(['journal_id' => $journal->id]);

            return $invoice;
        });
    }

    public function paid(int $invoiceId): float
    {
        return (float) DB::table('receivable_receipt_allocations as a')
            ->join('receivable_receipts as r', 'r.id', '=', 'a.receipt_id')
            ->where('a.invoice_id', $invoiceId)->where('r.status', 'posted')->sum('a.amount');
    }

    public function reverseInvoice(ReceivableInvoice $invoice, ?string $reason = null): void
    {
        DB::transaction(function () use ($invoice, $reason) {
            $invoice = ReceivableInvoice::lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->status !== 'posted') throw new InvalidArgumentException('This invoice is already reversed.');
            if ($this->paid($invoice->id) > 0) throw new InvalidArgumentException('This invoice has receipts allocated to it. Reverse those receipts first.');
            if ($this->credited($invoice->id) > 0) throw new InvalidArgumentException('This invoice has a credit note against it. Reverse the credit note first.');
            $this->posting->reverse(Journal::findOrFail($invoice->journal_id), now()->toDateString(), $reason);
            $invoice->update(['status' => 'reversed']);
        });
    }

    /** Receipt: Dr cashbook account, Cr other receivables control per invoice (tagged debtor). Must be fully allocated. */
    public function recordReceipt(array $d, array $allocations): ReceivableReceipt
    {
        $allocations = array_filter(array_map(fn ($a) => round((float) $a, 2), $allocations), fn ($a) => $a > 0);
        if (! $allocations) {
            throw new InvalidArgumentException('Allocate the receipt to at least one invoice.');
        }

        return DB::transaction(function () use ($d, $allocations) {
            $total = round(array_sum($allocations), 2);
            if (abs($total - round((float) $d['amount'], 2)) > 0.004) {
                throw new InvalidArgumentException(sprintf('Allocated %s does not equal the amount received %s.', number_format($total, 2), number_format($d['amount'], 2)));
            }

            $invoices = ReceivableInvoice::whereIn('id', array_keys($allocations))
                ->where('debtor_id', $d['debtor_id'])->where('status', 'posted')->lockForUpdate()->get()->keyBy('id');
            $cashbook = Cashbook::findOrFail($d['cashbook_id']);
            $control = Setting::account_id('other_receivables_control');
            $text = mb_substr('Receipt '.$d['reference'], 0, 191);

            $receipt = ReceivableReceipt::create([
                'debtor_id' => $d['debtor_id'], 'receipt_date' => $d['receipt_date'], 'reference' => $d['reference'],
                'cashbook_id' => $cashbook->id, 'amount' => $total, 'created_by' => auth()->id(),
            ]);

            $lines = [['account_id' => $cashbook->account_id, 'debit' => $total, 'cashbook_id' => $cashbook->id, 'debtor_id' => $d['debtor_id'], 'description' => $text]];
            foreach ($allocations as $invoiceId => $amount) {
                $invoice = $invoices->get($invoiceId) ?? throw new InvalidArgumentException("Invoice #{$invoiceId} does not belong to this debtor or is reversed.");
                $outstanding = round((float) $invoice->total - $this->settled($invoice->id), 2);
                if ($amount > $outstanding + 0.004) {
                    throw new InvalidArgumentException("Invoice {$invoice->invoice_no}: allocation exceeds the outstanding balance of ".number_format($outstanding, 2).'.');
                }
                $receipt->allocations()->create(['invoice_id' => $invoice->id, 'amount' => $amount]);
                $lines[] = ['account_id' => $control, 'credit' => $amount, 'debtor_id' => $d['debtor_id'], 'description' => mb_substr("{$text} - invoice {$invoice->invoice_no}", 0, 191)];
            }

            $journal = $this->posting->post($d['receipt_date'], $lines, 'recv_receipt', $receipt->id, $d['reference'], $text);
            $receipt->update(['journal_id' => $journal->id]);

            return $receipt;
        });
    }

    public function credited(int $invoiceId): float
    {
        return (float) DB::table('receivable_credit_notes')->where('invoice_id', $invoiceId)->where('status', 'posted')->sum('amount');
    }

    /** Receipts plus credit notes already applied to the invoice. */
    public function settled(int $invoiceId): float
    {
        return $this->paid($invoiceId) + $this->credited($invoiceId);
    }

    /** Credit note on one invoice: Dr credit notes account, Cr other receivables control (tagged debtor). */
    public function createCreditNote(array $d): ReceivableCreditNote
    {
        return DB::transaction(function () use ($d) {
            $invoice = ReceivableInvoice::lockForUpdate()->findOrFail($d['invoice_id']);
            if ($invoice->status !== 'posted') {
                throw new InvalidArgumentException('That invoice is reversed, so it cannot be credited.');
            }
            $amount = round((float) $d['amount'], 2);
            $outstanding = round((float) $invoice->total - $this->settled($invoice->id), 2);
            if ($amount > $outstanding + 0.004) {
                throw new InvalidArgumentException('The credit note '.number_format($amount, 2).' is more than the outstanding balance of '.number_format($outstanding, 2).' on '.$invoice->invoice_no.'.');
            }

            $n = ReceivableCreditNote::create([
                'credit_note_no' => 'TMP-'.uniqid(), 'invoice_id' => $invoice->id, 'debtor_id' => $invoice->debtor_id,
                'note_date' => $d['note_date'], 'amount' => $amount, 'reason' => $d['reason'] ?? null, 'created_by' => auth()->id(),
            ]);
            $n->update(['credit_note_no' => 'RCN-'.str_pad($n->id, 6, '0', STR_PAD_LEFT)]);

            $debtor = Debtor::find($invoice->debtor_id);
            $text = mb_substr("Credit note {$n->credit_note_no} on {$invoice->invoice_no} - ".($debtor->name ?? ''), 0, 191);
            $journal = $this->posting->post($d['note_date'], [
                ['account_id' => Setting::account_id('receivables_credit_note'), 'debit' => $amount, 'debtor_id' => $invoice->debtor_id, 'description' => $text],
                ['account_id' => Setting::account_id('other_receivables_control'), 'credit' => $amount, 'debtor_id' => $invoice->debtor_id, 'description' => $text],
            ], 'recv_credit', $n->id, $invoice->invoice_no, $text);
            $n->update(['journal_id' => $journal->id]);

            return $n;
        });
    }

    public function reverseCreditNote(ReceivableCreditNote $note, ?string $reason = null): void
    {
        DB::transaction(function () use ($note, $reason) {
            $note = ReceivableCreditNote::lockForUpdate()->findOrFail($note->id);
            if ($note->status !== 'posted') throw new InvalidArgumentException('This credit note is already reversed.');
            $this->posting->reverse(Journal::findOrFail($note->journal_id), now()->toDateString(), $reason);
            $note->update(['status' => 'reversed']);
        });
    }

    public function reverseReceipt(ReceivableReceipt $receipt, ?string $reason = null): void
    {
        DB::transaction(function () use ($receipt, $reason) {
            $receipt = ReceivableReceipt::lockForUpdate()->findOrFail($receipt->id);
            if ($receipt->status !== 'posted') throw new InvalidArgumentException('This receipt is already reversed.');
            $this->posting->reverse(Journal::findOrFail($receipt->journal_id), now()->toDateString(), $reason);
            $receipt->update(['status' => 'reversed']);
        });
    }
}
