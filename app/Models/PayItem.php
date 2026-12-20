<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayItem extends Model
{
    protected $guarded = [];
    protected $casts = ['taxable' => 'boolean', 'is_active' => 'boolean'];

    public function account() { return $this->belongsTo(Account::class); }
}
