<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankEntry extends Model
{
    protected $guarded = [];
    protected $casts = ['entry_date' => 'date'];

    /** type => [label, money comes in?, default setting key] */
    public const TYPES = [
        'interest'  => ['Bank interest', true, 'bank_interest_income'],
        'charges'   => ['Bank charges', false, 'bank_charges_expense'],
        'other_in'  => ['Other money in (on statement only)', true, null],
        'other_out' => ['Other money out (on statement only)', false, null],
    ];

    public function cashbook() { return $this->belongsTo(Cashbook::class); }
    public function account() { return $this->belongsTo(Account::class); }
}
