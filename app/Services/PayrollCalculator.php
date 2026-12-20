<?php

namespace App\Services;

use App\Support\PayrollRates;

/**
 * Kenyan monthly payroll arithmetic. Order, as on the legacy schedule:
 *   gross pay (basic + taxable allowances)
 *   NSSF, housing levy and (when the employee's SHIF relief box is ticked) SHIF x relief % reduce taxable pay
 *   PAYE: pay type 0 uses the PAYE scale table, pay type 1 (one rate mode) uses the employee's fixed rate
 *   less the annual relief divided by 12, unless the employee is marked exempt from relief
 *   net = gross + non-taxable allowances - NSSF - SHIF - housing levy - PAYE - other deductions - loan recoveries
 */
class PayrollCalculator
{
    /**
     * @param array $in basic, taxable_extra, nontaxable, other_deductions, loan_deductions, payetype, fixed_rate (percent),
     *                  exempt_relief, shif_relief, pays_paye, pays_nssf, pays_shif, pays_housing
     */
    public function compute(array $in, PayrollRates $r): array
    {
        $gross = round($in['basic'] + $in['taxable_extra'], 2);

        $nssf = ($in['pays_nssf'] && $gross > 0) ? round($r->get('nssf_rate') * min($gross, $r->get('nssf_uel')), 2) : 0.0;
        $shif = ($in['pays_shif'] && $gross > 0) ? max($r->get('shif_min'), round($r->get('shif_rate') * $gross, 2)) : 0.0;
        $housing = ($in['pays_housing'] && $gross > 0) ? round($r->get('housing_rate') * $gross, 2) : 0.0;

        $shifForTax = $in['shif_relief'] ? round($shif * $r->get('shif_relief_pct', 100) / 100, 2) : 0.0;
        $taxable = max(0.0, round($gross - $nssf - $housing - $shifForTax, 2));

        $charged = 0.0;
        if ($in['pays_paye']) {
            $charged = $in['payetype'] ? round($taxable * $in['fixed_rate'] / 100, 2) : $r->tax($taxable);
        }
        $relief = ($in['pays_paye'] && ! $in['exempt_relief'] && $taxable > 0) ? round($r->get('annual_relief') / 12, 2) : 0.0;
        $paye = max(0.0, round($charged - $relief, 2));

        $net = round($gross + $in['nontaxable'] - $nssf - $shif - $housing - $paye - $in['other_deductions'] - $in['loan_deductions'], 2);

        return [
            'gross' => $gross, 'nssf' => $nssf, 'shif' => $shif, 'housing' => $housing, 'taxable_pay' => $taxable,
            'tax_charged' => $charged, 'personal_relief' => $relief, 'paye' => $paye, 'net' => $net,
            'er_nssf' => $nssf, 'er_housing' => ($in['pays_housing'] && $gross > 0) ? round($r->get('housing_rate_er', $r->get('housing_rate')) * $gross, 2) : 0.0,
        ];
    }
}
