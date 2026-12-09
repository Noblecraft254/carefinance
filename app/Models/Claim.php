<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Claim extends Model
{
    protected $guarded = [];
    protected $casts = ['claim_date' => 'date'];

    /** Amount already settled by posted (non-reversed) remittances. Use inside queries on the claims table. */
    public const PAID_SQL = "(SELECT COALESCE(SUM(a.amount),0) FROM remittance_allocations a JOIN remittances r ON r.id = a.remittance_id WHERE a.claim_id = claims.id AND r.status = 'posted')";

    /** Amount discounted by posted credit notes (discounts). */
    public const DISCOUNT_SQL = "(SELECT COALESCE(SUM(d.amount),0) FROM claim_discounts d WHERE d.claim_id = claims.id AND d.status = 'posted')";

    /** Remittances plus discounts: everything that reduces the claim. */
    public const SETTLED_SQL = '('.self::PAID_SQL.' + '.self::DISCOUNT_SQL.')';

    public function batch() { return $this->belongsTo(ClaimBatch::class, 'batch_id'); }
    public function insurance() { return $this->belongsTo(Insurance::class, 'insurance_id'); }
    public function patient() { return $this->belongsTo(Patient::class); }
}
