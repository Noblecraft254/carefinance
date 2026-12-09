<?php

namespace App\Services;

use App\Models\Cashbook;
use App\Models\Claim;
use App\Models\Journal;
use App\Models\Remittance;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RemittanceService
{
    public function __construct(private PostingService $posting, private ClaimService $claims) {}

    /**
     * Record an insurer payment and attach it to claims.
     * $allocations is [claim_id => amount]. The total must equal the remittance amount.
     * Posts Dr cashbook account, Cr insurance control (one credit per claim, tagged insurer + patient).
     */
    public function record(array $d, array $allocations): Remittance
    {
        $allocations = array_filter(array_map(fn ($a) => round((float) $a, 2), $allocations), fn ($a) => $a > 0);
        if (! $allocations) {
            throw new InvalidArgumentException('Allocate the payment to at least one invoice.');
        }

        return DB::transaction(function () use ($d, $allocations) {
            $total = round(array_sum($allocations), 2);
            if (abs($total - round((float) $d['amount'], 2)) > 0.004) {
                throw new InvalidArgumentException(sprintf(
                    'Allocated %s does not equal the remittance amount %s.',
                    number_format($total, 2), number_format($d['amount'], 2)
                ));
            }

            $claims = Claim::whereIn('id', array_keys($allocations))
                ->where('insurance_id', $d['insurance_id'])->where('status', 'posted')
                ->lockForUpdate()->get()->keyBy('id');

            $cashbook = Cashbook::findOrFail($d['cashbook_id']);
            $control = Setting::account_id('insurance_control');
            $text = mb_substr('Remittance '.$d['reference'], 0, 191);

            $remittance = Remittance::create([
                'insurance_id' => $d['insurance_id'], 'remit_date' => $d['remit_date'],
                'reference' => $d['reference'], 'cashbook_id' => $cashbook->id,
                'amount' => $total, 'created_by' => auth()->id(),
            ]);

            $lines = [[
                'account_id' => $cashbook->account_id, 'debit' => $total, 'cashbook_id' => $cashbook->id,
                'insurance_company_id' => $d['insurance_id'], 'description' => $text,
            ]];

            foreach ($allocations as $claimId => $amount) {
                $claim = $claims->get($claimId) ?? throw new InvalidArgumentException("Invoice #{$claimId} does not belong to this insurance company or is reversed.");
                $outstanding = round((float) $claim->amount - $this->claims->settled($claim->id), 2);
                if ($amount > $outstanding + 0.004) {
                    throw new InvalidArgumentException("Invoice {$claim->invoice_no}: allocation exceeds the outstanding balance of ".number_format($outstanding, 2).'.');
                }
                $remittance->allocations()->create(['claim_id' => $claim->id, 'amount' => $amount]);
                $lines[] = [
                    'account_id' => $control, 'credit' => $amount,
                    'insurance_company_id' => $d['insurance_id'], 'patient_id' => $claim->patient_id,
                    'description' => mb_substr("{$text} - invoice {$claim->invoice_no}", 0, 191),
                ];
            }

            $journal = $this->posting->post($d['remit_date'], $lines, 'remittance', $remittance->id, $d['reference'], $text);
            $remittance->update(['journal_id' => $journal->id]);

            return $remittance;
        });
    }

    public function reverse(Remittance $remittance, ?string $reason = null): void
    {
        DB::transaction(function () use ($remittance, $reason) {
            $remittance = Remittance::lockForUpdate()->findOrFail($remittance->id);
            if ($remittance->status !== 'posted') {
                throw new InvalidArgumentException('This remittance is already reversed.');
            }
            $this->posting->reverse(Journal::findOrFail($remittance->journal_id), now()->toDateString(), $reason);
            $remittance->update(['status' => 'reversed']);
        });
    }
}
