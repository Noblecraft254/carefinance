<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model {
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];
    public function invoices() { return $this->hasMany(Invoice::class); }
    public function receipts() { return $this->hasMany(Receipt::class); }

    /** Adds `invoiced` and `paid` columns (optionally up to and including $asAt). */
    public function scopeWithBalance($q, $asAt = null) {
        $inv = Invoice::selectRaw('COALESCE(SUM(amount),0)')->whereColumn('supplier_id', 'suppliers.id');
        $rec = Receipt::selectRaw('COALESCE(SUM(amount),0)')->whereColumn('supplier_id', 'suppliers.id');
        if ($asAt) { $inv->where('invoice_date', '<=', $asAt); $rec->where('payment_date', '<=', $asAt); }
        return $q->select('suppliers.*')->selectSub($inv, 'invoiced')->selectSub($rec, 'paid');
    }
    public function getBalanceAttribute(): float {
        return (float) $this->opening_balance + (float) ($this->invoiced ?? 0) - (float) ($this->paid ?? 0);
    }
}
