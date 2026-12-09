<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PettyCashVoucher extends Model
{
    protected $guarded = [];
    protected $casts = ['pcv_date' => 'date', 'reimbursement_paid' => 'boolean'];

    public const STATUS_LABELS = [
        'requested'          => ['Awaiting receipts', 'secondary'],
        'receipts_submitted' => ['Awaiting verification', 'warning'],
        'verified'           => ['Verified', 'success'],
        'cancelled'          => ['Cancelled', 'dark'],
        'reversed'           => ['Reversed', 'dark'],
    ];

    public function payee() { return $this->belongsTo(Payee::class); }
    public function cashbook() { return $this->belongsTo(Cashbook::class); }
    public function receipts() { return $this->hasMany(PettyCashReceipt::class, 'voucher_id'); }
    public function allocations() { return $this->hasMany(PettyCashAllocation::class, 'voucher_id'); }

    public function isEditable(): bool { return in_array($this->status, ['requested', 'receipts_submitted']); }

    /** Cash that has physically left the cashbook but is not in the GL yet (voucher not verified). */
    public function pendingCashOut(): float
    {
        if ($this->status === 'requested') {
            return (float) $this->amount;
        }
        if ($this->status === 'receipts_submitted') {
            return (float) $this->amount - (float) $this->refund_amount + ($this->reimbursement_paid ? (float) $this->reimbursement_amount : 0);
        }
        return 0.0;
    }
}
