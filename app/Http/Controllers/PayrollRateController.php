<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Statutory rates and the PAYE scale. Each value applies from a date, so history is kept. */
class PayrollRateController extends Controller
{
    public const LABELS = [
        'annual_relief'   => 'Annual relief (spread evenly over 12 months)',
        'nssf_rate'       => 'NSSF rate, employee and employer (0.06 = 6%)',
        'nssf_lel'        => 'NSSF lower earnings limit',
        'nssf_uel'        => 'NSSF upper earnings limit',
        'shif_rate'       => 'SHIF rate (0.0275 = 2.75%)',
        'shif_min'        => 'SHIF minimum monthly contribution',
        'shif_relief_pct' => 'SHIF relief: percent of SHIF that reduces taxable pay (staff with the SHIF relief box ticked)',
        'housing_rate'    => 'Housing levy rate, employee (0.015 = 1.5%)',
        'housing_rate_er' => 'Housing levy rate, employer',
    ];

    public function index()
    {
        $in = fn (string $table, string $col) => DB::table($table)->where('effective_from', '<=', now()->toDateString())->max($col);
        $current = [];
        foreach (self::LABELS as $k => $label) {
            $row = DB::table('payroll_rates')->where('key', $k)->where('effective_from', '<=', now()->toDateString())->orderByDesc('effective_from')->first();
            $current[$k] = $row;
        }
        $setDate = $in('paye_bands', 'effective_from');

        return view('payroll.rates', [
            'labels' => self::LABELS, 'current' => $current,
            'history' => DB::table('payroll_rates')->orderBy('key')->orderByDesc('effective_from')->get()->groupBy('key'),
            'bandSets' => DB::table('paye_bands')->orderByDesc('effective_from')->orderBy('band_from')->get()->groupBy('effective_from'),
            'activeSet' => $setDate,
        ]);
    }

    public function saveRate(Request $r)
    {
        $d = $r->validate(['key' => ['required', 'in:'.implode(',', array_keys(self::LABELS))], 'value' => 'required|numeric|min:0', 'effective_from' => 'required|date']);
        DB::table('payroll_rates')->updateOrInsert(['key' => $d['key'], 'effective_from' => $d['effective_from']], ['value' => $d['value']]);

        return back()->with('status', 'Rate saved. Runs in months from '.$d['effective_from'].' use it when they are recalculated.');
    }

    public function saveBands(Request $r)
    {
        $d = $r->validate(['effective_from' => 'required|date', 'bands' => 'required|array|min:1', 'bands.*.from' => 'nullable|numeric|min:0', 'bands.*.to' => 'nullable|numeric', 'bands.*.rate' => 'nullable|numeric|min:0|max:1']);
        $bands = collect($d['bands'])->filter(fn ($b) => ($b['rate'] ?? '') !== '' && ($b['from'] ?? '') !== '')->sortBy(fn ($b) => (float) $b['from'])->values();
        if ($bands->isEmpty()) return back()->withErrors('Enter at least one band.');
        if ((float) $bands->first()['from'] !== 0.0) return back()->withErrors('The first band must start at 0.');
        foreach ($bands as $i => $b) {
            $next = $bands[$i + 1] ?? null;
            if ($next && (float) ($b['to'] ?? -1) !== (float) $next['from']) return back()->withErrors("Band ".($i + 1)." must end where band ".($i + 2)." starts.");
            if (! $next && ($b['to'] ?? '') !== '' && $b['to'] !== null) return back()->withErrors('Leave the last band\'s "to" empty (no upper limit).');
        }
        DB::transaction(function () use ($d, $bands) {
            DB::table('paye_bands')->where('effective_from', $d['effective_from'])->delete();
            DB::table('paye_bands')->insert($bands->map(fn ($b) => ['effective_from' => $d['effective_from'], 'band_from' => $b['from'], 'band_to' => ($b['to'] ?? '') === '' ? null : $b['to'], 'rate' => $b['rate']])->all());
        });

        return back()->with('status', 'PAYE scale saved.');
    }
}
