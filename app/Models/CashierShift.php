<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashierShift extends Model
{
    protected $guarded = [];
    protected $casts = ['shift_date' => 'date'];

    public const SHIFTS = ['Morning', 'Afternoon', 'Evening', 'Night'];
    public const METHODS = ['cash' => 'Cash', 'mpesa' => 'M-Pesa', 'card' => 'Credit cards', 'cheque' => 'Cheques', 'eft' => 'EFT / RTGS / money transfers'];
    public const STATUS_LABELS = ['open' => ['Captured', 'warning'], 'verified' => ['Verified and posted', 'success'], 'cancelled' => ['Cancelled', 'dark'], 'reversed' => ['Reversed', 'secondary']];

    /** Money collected, net of refunds, for every payment method. Used in SQL and in PHP. */
    public const TOTAL_SQL = '(cash_received - cash_refunds + mpesa_received - mpesa_refunds + card_received + cheque_received + eft_received)';

    public function cashier() { return $this->belongsTo(Cashier::class); }

    public function getCashNetAttribute(): float { return round($this->cash_received - $this->cash_refunds, 2); }
    public function getMpesaNetAttribute(): float { return round($this->mpesa_received - $this->mpesa_refunds, 2); }
    public function getTotalAttribute(): float { return round($this->cash_net + $this->mpesa_net + $this->card_received + $this->cheque_received + $this->eft_received, 2); }
}
