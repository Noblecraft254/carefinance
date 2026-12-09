<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PettyCashAllocation extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function costCenter() { return $this->belongsTo(CostCenter::class); }
    public function account() { return $this->belongsTo(Account::class); }
}
