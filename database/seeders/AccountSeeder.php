<?php
namespace Database\Seeders;
use App\Models\Account;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder {
    public function run(): void {
        $rows = [
            ['1000','Cash on Hand','asset'], ['1010','Bank - Main','asset'], ['1200','Inventory','asset'],
            ['2000','Accounts Payable','liability'],
            ['5000','Purchases','expense'], ['5100','Rent','expense'], ['5200','Utilities','expense'],
            ['5300','Office Supplies','expense'], ['5400','Professional Fees','expense'], ['5500','Transport & Fuel','expense'],
        ];
        foreach ($rows as [$c,$n,$t]) Account::firstOrCreate(['code'=>$c], ['name'=>$n,'type'=>$t]);
    }
}
