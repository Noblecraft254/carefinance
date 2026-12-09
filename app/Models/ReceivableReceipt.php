<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReceivableReceipt extends Model
{
    protected $guarded = [];
    protected $casts = ['receipt_date' => 'date'];

    public function debtor() { return $this->belongsTo(Debtor::class); }
    public function cashbook() { return $this->belongsTo(Cashbook::class); }
    public function allocations() { return $this->hasMany(ReceivableReceiptAllocation::class, 'receipt_id'); }
}
