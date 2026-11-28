<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model {
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];
    public function invoices() { return $this->hasMany(Invoice::class); }
    public function receipts() { return $this->hasMany(Receipt::class); }
    public function creditNotes() { return $this->hasMany(CreditNote::class); }

    /**
     * Adds `invoiced`, `paid`, `credits` (net of reversals) as at $asAt (default: all time).
     * A document counts on its own date; its reversal cancels it from the reversal date.
     */
    public function scopeWithBalance($q, $asAt = null) {
        $d = $asAt ?: '9999-12-31';
        $net = fn($table, $dateCol) =>
            "(select COALESCE(sum(amount),0) from $table where supplier_id = suppliers.id and $dateCol <= ?)
           - (select COALESCE(sum(amount),0) from $table where supplier_id = suppliers.id and reversed_at is not null and reversed_at <= ?)";
        return $q->select('suppliers.*')
            ->selectRaw('(' . $net('invoices', 'invoice_date') . ') as invoiced', [$d, $d])
            ->selectRaw('(' . $net('receipts', 'payment_date') . ') as paid', [$d, $d])
            ->selectRaw('(' . $net('credit_notes', 'note_date') . ') as credits', [$d, $d]);
    }
    public function getBalanceAttribute(): float {
        return (float) $this->opening_balance + (float) ($this->invoiced ?? 0)
             - (float) ($this->paid ?? 0) - (float) ($this->credits ?? 0);
    }
}
