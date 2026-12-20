<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankReconciliation extends Model
{
    protected $guarded = [];
    protected $casts = ['statement_date' => 'date', 'completed_at' => 'datetime'];

    public function cashbook() { return $this->belongsTo(Cashbook::class); }
}
