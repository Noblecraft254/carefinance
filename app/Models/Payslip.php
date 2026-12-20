<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Payslip extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['paid_at' => 'datetime'];

    public function run() { return $this->belongsTo(PayrollRun::class, 'run_id'); }

    public function lines()
    {
        return DB::table('payslip_lines')->where('payslip_id', $this->id)->orderBy('id')->get();
    }
}
