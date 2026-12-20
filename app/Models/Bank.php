<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A bank used for staff pay (payroll settings). */
class Bank extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function branches() { return $this->hasMany(BankBranch::class)->orderBy('code'); }

    /** Bank for a code, created when missing (used by the staff import). */
    public static function ensure(string $code, ?string $name = null): self
    {
        return static::firstOrCreate(['code' => $code], ['name' => $name ?: 'Bank '.$code, 'is_active' => true]);
    }
}
