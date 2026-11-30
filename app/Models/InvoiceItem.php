<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model {
    protected $guarded = [];
    protected $casts = ['quantity' => 'float', 'unit_price' => 'float', 'line_total' => 'float'];
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function account() { return $this->belongsTo(Account::class); }
}
