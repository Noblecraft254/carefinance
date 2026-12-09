<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Claim batch (master). Each batch holds its claims (details) in the claims table. */
class ClaimBatch extends Model
{
    protected $guarded = [];

    public const STATUS_LABELS = [
        'pending'   => ['Awaiting posting', 'warning'],
        'posted'    => ['Posted', 'success'],
        'reversed'  => ['Reversed', 'secondary'],
        'discarded' => ['Discarded', 'dark'],
    ];

    public function claims() { return $this->hasMany(Claim::class, 'batch_id'); }
    public function controlAccount() { return $this->belongsTo(Account::class, 'control_account_id'); }
    public function revenueAccount() { return $this->belongsTo(Account::class, 'revenue_account_id'); }
    public function insurance() { return $this->belongsTo(Insurance::class, 'insurance_id'); }
}
