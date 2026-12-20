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
            'receivables_credit_note'   => 'Other receivables credit notes account (debited on credit notes)',
        ];
        foreach ($keys as $key => $label) {
            Setting::firstOrCreate(['key' => $key], ['label' => $label]);
        }
    }
}
