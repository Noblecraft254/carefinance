<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $keys = [
            'insurance_control'         => 'Insurance claims control account (debited on claims)',
            'claims_revenue'            => 'Claims revenue account (credited on claims)',
            'other_receivables_control' => 'Other receivables control account',
            'trade_payables_control'    => 'Trade payables control account',
            'petty_cash_account'        => 'Petty cash account',
            'payee_reimbursement'       => 'Payee reimbursement payable account',
            'default_bank'              => 'Default bank account',
            'claims_discount'           => 'Insurance discounts account (debited on discounts)',
            'bank_interest_income'      => 'Bank interest income account (credited on bank interest)',
            'bank_charges_expense'      => 'Bank charges expense account (debited on bank charges)',
            'cashier_revenue'           => 'Cashier collections revenue account (credited when a shift is verified)',
            'payroll_salaries_expense'  => 'Payroll: salaries and wages expense account (debited on approval)',
            'payroll_employer_expense'  => 'Payroll: employer costs expense account (employer NSSF and housing levy)',
            'payroll_net_payable'       => 'Payroll: net salaries payable account (credited on approval, debited when paid)',
            'payroll_paye_payable'      => 'Payroll: PAYE payable account',
            'payroll_nssf_payable'      => 'Payroll: NSSF payable account (employee and employer)',
            'payroll_shif_payable'      => 'Payroll: SHIF payable account',
            'payroll_housing_payable'   => 'Payroll: Affordable Housing Levy payable account (employee and employer)',
            'staff_loans'               => 'Staff loans and advances receivable account',
            'receivables_credit_note'   => 'Other receivables credit notes account (debited on credit notes)',
        ];
        foreach ($keys as $key => $label) {
            Setting::firstOrCreate(['key' => $key], ['label' => $label]);
        }
    }
}
