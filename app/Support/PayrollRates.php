<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Statutory rates and PAYE bands in force on a given date. */
class PayrollRates
{
    public array $v = [];
    public array $bands = [];

    public function __construct(string $date)
    {
        foreach (DB::table('payroll_rates')->where('effective_from', '<=', $date)->orderBy('effective_from')->get() as $r) {
            $this->v[$r->key] = (float) $r->value;     // later rows overwrite earlier ones
        }
        $from = DB::table('paye_bands')->where('effective_from', '<=', $date)->max('effective_from');
        if ($from) {
            $this->bands = DB::table('paye_bands')->where('effective_from', $from)->orderBy('band_from')->get()
                ->map(fn ($b) => [(float) $b->band_from, $b->band_to === null ? null : (float) $b->band_to, (float) $b->rate])->all();
        }
        foreach (['nssf_rate', 'nssf_lel', 'nssf_uel', 'shif_rate', 'shif_min', 'housing_rate', 'annual_relief'] as $k) {
            if (! isset($this->v[$k])) throw new RuntimeException("Payroll rate '{$k}' has no value in force on {$date}. Add it under Payroll > Statutory rates.");
        }
        if (! $this->bands) throw new RuntimeException("No PAYE bands in force on {$date}. Add them under Payroll > Statutory rates.");
    }

    public function get(string $k, float $default = 0.0): float
    {
        return $this->v[$k] ?? $default;
    }

    public function tax(float $taxable): float
    {
        $tax = 0.0;
        foreach ($this->bands as [$from, $to, $rate]) {
            $top = $to === null ? $taxable : min($taxable, $to);
            if ($top > $from) $tax += ($top - $from) * $rate;
        }

        return round($tax, 2);
    }
}
