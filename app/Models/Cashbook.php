<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cashbook extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];
}
