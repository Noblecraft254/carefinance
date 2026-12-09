<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReceivableCreditNote extends Model
{
    protected $guarded = [];
    protected $casts = ['note_date' => 'date'];

    public function invoice() { return $this->belongsTo(ReceivableInvoice::class, 'invoice_id'); }
    public function debtor() { return $this->belongsTo(Debtor::class); }
}
