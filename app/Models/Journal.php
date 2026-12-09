<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Journal extends Model
{
    protected $guarded = [];
    protected $casts = ['journal_date' => 'date'];

    public function lines() { return $this->hasMany(JournalLine::class); }
}
