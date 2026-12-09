<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RemittanceAllocation extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function claim() { return $this->belongsTo(Claim::class); }
}
