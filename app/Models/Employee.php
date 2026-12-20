<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $guarded = [];
    protected $casts = [
        'is_active' => 'boolean', 'payetype' => 'boolean', 'exempt_relief' => 'boolean', 'shif_relief' => 'boolean', 'pays_paye' => 'boolean', 'pays_nssf' => 'boolean', 'pays_shif' => 'boolean', 'pays_housing' => 'boolean',
        'date_joined' => 'date', 'date_left' => 'date', 'dob' => 'date', 'basic_salary' => 'float', 'fixed_paye_rate' => 'float',
    ];
    public const METHODS = ['bank' => 'Bank transfer', 'mpesa' => 'M-Pesa', 'cash' => 'Cash'];

    public function department() { return $this->belongsTo(Department::class); }

    public function payTo(): string
    {
        return match ($this->payment_method) {
            'mpesa' => 'M-Pesa '.$this->mpesa_phone,
            'bank' => trim(($this->bank_name ?: 'Bank').' '.$this->bank_account),
            default => 'Cash',
        };
    }
}
