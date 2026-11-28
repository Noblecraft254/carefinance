<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CreditNote extends Model {
    protected $guarded = [];
    protected $casts = ['note_date' => 'date', 'reversed_at' => 'date', 'amount' => 'float'];
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function account() { return $this->belongsTo(Account::class); }
}
