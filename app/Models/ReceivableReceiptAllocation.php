<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReceivableReceiptAllocation extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function invoice() { return $this->belongsTo(ReceivableInvoice::class, 'invoice_id'); }
}
