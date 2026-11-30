<?php
namespace Database\Seeders;
use App\Models\Account;
use Illuminate\Database\Seeder;

class LedgerAccountSeeder extends Seeder {
    public function run(): void {
        $rows = [
            ['1000', 'Cash on Hand', 'asset', true], ['1010', 'Bank - Main', 'asset', true],
            ['2000', 'Accounts Payable', 'liability', false],
            ['3000', 'Owner Capital', 'equity', false], ['3999', 'Opening Balance Equity', 'equity', false],
            ['4000', 'Other Income', 'income', false],
        ];
        foreach ($rows as [$c, $n, $t, $cash]) {
            Account::firstOrCreate(['code' => $c], ['name' => $n, 'type' => $t, 'is_cash' => $cash]);
        }
    }
}
