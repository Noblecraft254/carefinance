<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\ClaimDiscount;
use App\Models\Journal;
use App\Models\Patient;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** A discount is a credit note pegged on one claim: Dr discount account, Cr insurance control (insurer + patient). */
class DiscountService
{
    public function __construct(private PostingService $posting, private ClaimService $claims) {}

    public function create(array $d): ClaimDiscount
    {
        return DB::transaction(function () use ($d) {
            $claim = Claim::lockForUpdate()->findOrFail($d['claim_id']);
            if ($claim->status !== 'posted') {
                throw new InvalidArgumentException('That claim is reversed, so it cannot be discounted.');
            }
            $amount = round((float) $d['amount'], 2);
            $outstanding = round((float) $claim->amount - $this->claims->settled($claim->id), 2);
            if ($amount > $outstanding + 0.004) {
                throw new InvalidArgumentException('The discount '.number_format($amount, 2).' is more than the outstanding balance of '.number_format($outstanding, 2).' on invoice '.$claim->invoice_no.'.');
            }

            $x = ClaimDiscount::create([
                'discount_no' => 'TMP-'.uniqid(), 'claim_id' => $claim->id, 'discount_date' => $d['discount_date'],
                'amount' => $amount, 'reason' => $d['reason'] ?? null, 'created_by' => auth()->id(),
            ]);
            $x->update(['discount_no' => 'DSC-'.str_pad($x->id, 6, '0', STR_PAD_LEFT)]);

            $patient = Patient::find($claim->patient_id);
            $text = mb_substr("Discount {$x->discount_no} on invoice {$claim->invoice_no} - ".($patient->pname ?? ''), 0, 191);
            $journal = $this->posting->post($d['discount_date'], [
                ['account_id' => Setting::account_id('claims_discount'), 'debit' => $amount, 'insurance_company_id' => $claim->insurance_id, 'patient_id' => $claim->patient_id, 'description' => $text],
                ['account_id' => Setting::account_id('insurance_control'), 'credit' => $amount, 'insurance_company_id' => $claim->insurance_id, 'patient_id' => $claim->patient_id, 'description' => $text],
            ], 'discount', $x->id, $claim->invoice_no, $text);

            $x->update(['journal_id' => $journal->id]);

            return $x;
        });
    }

    public function reverse(ClaimDiscount $discount, ?string $reason = null): void
    {
        DB::transaction(function () use ($discount, $reason) {
            $discount = ClaimDiscount::lockForUpdate()->findOrFail($discount->id);
            if ($discount->status !== 'posted') {
                throw new InvalidArgumentException('This discount is already reversed.');
            }
            $this->posting->reverse(Journal::findOrFail($discount->journal_id), now()->toDateString(), $reason);
            $discount->update(['status' => 'reversed']);
        });
    }
}
