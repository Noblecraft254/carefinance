<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Remittance extends Model
{
    protected $guarded = [];
    protected $casts = ['remit_date' => 'date'];

    public function insurance() { return $this->belongsTo(Insurance::class, 'insurance_id'); }
    public function cashbook() { return $this->belongsTo(Cashbook::class); }
    public function allocations() { return $this->hasMany(RemittanceAllocation::class); }
}
