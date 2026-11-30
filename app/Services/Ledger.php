<?php
namespace App\Services;
use App\Models\{Account, CreditNote, Invoice, Journal, Receipt, Supplier};
use Illuminate\Validation\ValidationException;

/**
 * Double-entry posting engine.
 *   Invoice      Dr each item's account (one line per row)   Cr Accounts Payable (one block, tagged with supplier)
 *   Receipt      Dr Accounts Payable                         Cr cash/bank account
 *   Credit note  Dr Accounts Payable                         Cr the chosen expense/asset account
 *   Reversal     mirror image of the original journal, dated on the reversal date
 */
class Ledger {
    public static function account(string $key): Account {
        $code = config("ledger.{$key}_code");
        return Account::where('code', $code)->first()
            ?? throw ValidationException::withMessages(['ledger' => "Ledger account $code is missing. Run: php artisan db:seed --class=LedgerAccountSeeder"]);
    }

    public static function post(string $type, ?int $id, string $date, string $desc, array $lines, bool $reversal = false): Journal {
        $lines = collect($lines)->map(fn($l) => [
            'account_id' => $l['account_id'], 'supplier_id' => $l['supplier_id'] ?? null,
            'debit' => round((float) ($l['debit'] ?? 0), 2), 'credit' => round((float) ($l['credit'] ?? 0), 2),
            'description' => $l['description'] ?? null,
        ])->filter(fn($l) => $l['debit'] > 0 || $l['credit'] > 0)->values();

        if ($lines->isEmpty() || abs($lines->sum('debit') - $lines->sum('credit')) > 0.004)
            throw ValidationException::withMessages(['ledger' => 'Journal is not balanced (debits must equal credits).']);

        $j = Journal::create(['journal_no' => 'TMP' . uniqid(), 'journal_date' => $date, 'source_type' => $type,
            'source_id' => $id, 'is_reversal' => $reversal, 'description' => $desc]);
        $j->update(['journal_no' => 'JV-' . str_pad($j->id, 6, '0', STR_PAD_LEFT)]);
        $j->lines()->createMany($lines->all());
        return $j;
    }

    public static function unpost(string $type, int $id): void {
        Journal::where('source_type', $type)->where('source_id', $id)->where('is_reversal', false)->get()->each->delete();
    }

    public static function postInvoice(Invoice $inv): void {
        $inv->load('items');
        $lines = $inv->items->map(fn($i) => [
            'account_id' => $i->account_id, 'debit' => $i->line_total, 'description' => $i->description ?: $inv->description,
        ])->all();
        $lines[] = ['account_id' => self::account('ap')->id, 'supplier_id' => $inv->supplier_id, 'credit' => $inv->amount, 'description' => "Invoice {$inv->invoice_no}"];
        self::post('invoice', $inv->id, $inv->invoice_date->toDateString(), "Invoice {$inv->invoice_no}", $lines);
    }

    public static function postReceipt(Receipt $r): void {
        self::post('receipt', $r->id, $r->payment_date->toDateString(), "Payment {$r->receipt_no}", [
            ['account_id' => self::account('ap')->id, 'supplier_id' => $r->supplier_id, 'debit' => $r->amount, 'description' => "Payment {$r->receipt_no}"],
            ['account_id' => $r->account_id, 'credit' => $r->amount, 'description' => "Payment {$r->receipt_no}"],
        ]);
    }

    public static function postCreditNote(CreditNote $c): void {
        self::post('credit_note', $c->id, $c->note_date->toDateString(), "Credit note {$c->credit_note_no}", [
            ['account_id' => self::account('ap')->id, 'supplier_id' => $c->supplier_id, 'debit' => $c->amount, 'description' => "Credit note {$c->credit_note_no}"],
            ['account_id' => $c->account_id, 'credit' => $c->amount, 'description' => $c->reason ?: "Credit note {$c->credit_note_no}"],
        ]);
    }

    /** Post the mirror image of every live journal of this source. */
    public static function reverse(string $type, int $id, string $date, string $reason): void {
        $orig = Journal::with('lines')->where('source_type', $type)->where('source_id', $id)->where('is_reversal', false)->get();
        foreach ($orig as $j) {
            self::post($type, $id, $date, "Reversal of {$j->journal_no}: $reason",
                $j->lines->map(fn($l) => [
                    'account_id' => $l->account_id, 'supplier_id' => $l->supplier_id,
                    'debit' => $l->credit, 'credit' => $l->debit, 'description' => $l->description,
                ])->all(), true);
        }
    }

    /** Supplier opening balance: positive => auto invoice; negative (advance) => opening payment on account. */
    public static function captureOpening(Supplier $s, float $amount, string $date): void {
        $eq = self::account('opening');
        if ($amount > 0) {
            $inv = Invoice::create(['supplier_id' => $s->id, 'invoice_no' => 'OB-' . $s->code, 'invoice_date' => $date,
                'due_date' => $date, 'amount' => $amount, 'description' => 'Opening balance']);
            $inv->items()->create(['account_id' => $eq->id, 'description' => 'Opening balance', 'quantity' => 1, 'unit_price' => $amount, 'line_total' => $amount]);
            self::postInvoice($inv);
        } elseif ($amount < 0) {
            $r = Receipt::create(['receipt_no' => 'TMP' . uniqid(), 'supplier_id' => $s->id, 'account_id' => $eq->id,
                'payment_date' => $date, 'amount' => abs($amount), 'method' => 'Opening Balance',
                'reference' => 'OB-' . $s->code, 'notes' => 'Opening balance (advance paid to supplier)']);
            $r->update(['receipt_no' => 'RCP-' . str_pad($r->id, 6, '0', STR_PAD_LEFT)]);
            self::postReceipt($r);
        }
    }
}
