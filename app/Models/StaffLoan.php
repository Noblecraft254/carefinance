<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffLoan extends Model
{
    protected $guarded = [];
    protected $casts = ['issued_on' => 'date', 'principal' => 'float', 'installment' => 'float', 'balance' => 'float'];

    public function employee() { return $this->belongsTo(Employee::class); }
}
