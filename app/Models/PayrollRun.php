<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollRun extends Model
{
    protected $guarded = [];
    protected $casts = ['period' => 'date', 'approved_at' => 'datetime'];
    public const STATUS = ['draft' => 'Draft', 'approved' => 'Approved and posted', 'reversed' => 'Reversed'];

    public function payslips() { return $this->hasMany(Payslip::class, 'run_id'); }
    public function journal() { return $this->belongsTo(Journal::class); }
}
