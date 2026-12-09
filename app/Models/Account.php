<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $guarded = [];

    public function lines() { return $this->hasMany(JournalLine::class); }

    public function getLabelAttribute(): string { return $this->code.' - '.$this->name; }

    // Assets and expenses are debit-normal.
    public function isDebitNormal(): bool { return in_array($this->type, ['asset', 'expense']); }
}
