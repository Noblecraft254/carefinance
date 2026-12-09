<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReceivableInvoice extends Model
{
    protected $guarded = [];
    protected $casts = ['invoice_date' => 'date', 'due_date' => 'date'];

    /** Amount settled by posted (non-reversed) receipts. Use inside queries on receivable_invoices. */
    public const PAID_SQL = "(SELECT COALESCE(SUM(a.amount),0) FROM receivable_receipt_allocations a JOIN receivable_receipts r ON r.id = a.receipt_id WHERE a.invoice_id = receivable_invoices.id AND r.status = 'posted')";

    public const CREDIT_SQL = "(SELECT COALESCE(SUM(c.amount),0) FROM receivable_credit_notes c WHERE c.invoice_id = receivable_invoices.id AND c.status = 'posted')";

    public const SETTLED_SQL = '('.self::PAID_SQL.' + '.self::CREDIT_SQL.')';

    public function debtor() { return $this->belongsTo(Debtor::class); }
    public function lines() { return $this->hasMany(ReceivableInvoiceLine::class, 'invoice_id'); }
}
