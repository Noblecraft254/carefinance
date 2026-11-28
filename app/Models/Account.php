<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Account extends Model {
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];
    public function invoices() { return $this->hasMany(Invoice::class); }
    public function receipts() { return $this->hasMany(Receipt::class); }
}
