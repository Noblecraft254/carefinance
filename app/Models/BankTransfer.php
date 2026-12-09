<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankTransfer extends Model
{
    protected $guarded = [];
    protected $casts = ['transfer_date' => 'date'];

    public function from() { return $this->belongsTo(Cashbook::class, 'from_cashbook_id'); }
    public function to() { return $this->belongsTo(Cashbook::class, 'to_cashbook_id'); }
}
