<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Claim balances: what has been remitted and discounted against a claim. Posting lives in ClaimBatchService. */
class ClaimService
{
    public function paid(int $claimId): float
    {
        return (float) DB::table('remittance_allocations as a')
            ->join('remittances as r', 'r.id', '=', 'a.remittance_id')
            ->where('a.claim_id', $claimId)->where('r.status', 'posted')->sum('a.amount');
    }

    public function discounted(int $claimId): float
    {
        return (float) DB::table('claim_discounts')->where('claim_id', $claimId)->where('status', 'posted')->sum('amount');
    }

    /** Remittances plus discounts already applied to the claim. */
    public function settled(int $claimId): float
    {
        return $this->paid($claimId) + $this->discounted($claimId);
    }
}
