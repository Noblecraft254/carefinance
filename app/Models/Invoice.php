<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model {
    protected $guarded = [];
    protected $casts = ['invoice_date' => 'date', 'due_date' => 'date', 'reversed_at' => 'date', 'amount' => 'float'];

    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function account() { return $this->belongsTo(Account::class); }
    public function items() { return $this->hasMany(InvoiceItem::class); }
    public function allocations() { return $this->hasMany(ReceiptAllocation::class); }
    public function creditNotes() { return $this->hasMany(CreditNote::class); }

    /** SQL for "amount already settled" = allocations from live receipts + live credit notes. */
    public static function settledSql(): string {
        return "(COALESCE((select sum(ra.amount) from receipt_allocations ra join receipts r on r.id = ra.receipt_id
                    where ra.invoice_id = invoices.id and r.reversed_at is null), 0)
               + COALESCE((select sum(cn.amount) from credit_notes cn
                    where cn.invoice_id = invoices.id and cn.reversed_at is null), 0))";
    }
    public function scopeWithSettled($q) {
        return $q->select('invoices.*')->selectRaw(self::settledSql() . ' as settled');
    }
    public function getPaidAttribute(): float {
        $v = array_key_exists('settled', $this->attributes)
            ? $this->attributes['settled']
            : static::withSettled()->whereKey($this->id)->value('settled');
        return (float) $v;
    }
    public function getBalanceAttribute(): float {
        return $this->reversed_at ? 0.0 : round($this->amount - $this->paid, 2);
    }
}
