<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClaimDiscount extends Model
{
    protected $guarded = [];
    protected $casts = ['discount_date' => 'date'];

    public function claim() { return $this->belongsTo(Claim::class); }
}
