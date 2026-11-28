<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Receipt extends Model {
    protected $guarded = [];
    protected $casts = ['payment_date' => 'date', 'reversed_at' => 'date', 'amount' => 'float'];
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function account() { return $this->belongsTo(Account::class); }
    public function allocations() { return $this->hasMany(ReceiptAllocation::class); }
}
