<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model {
    protected $guarded = [];
    protected $casts = ['invoice_date' => 'date', 'due_date' => 'date', 'amount' => 'float'];
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function account() { return $this->belongsTo(Account::class); }
    public function allocations() { return $this->hasMany(ReceiptAllocation::class); }
    public function getPaidAttribute(): float {
        return (float) ($this->allocations_sum_amount ?? $this->allocations()->sum('amount'));
    }
    public function getBalanceAttribute(): float { return round($this->amount - $this->paid, 2); }
}
