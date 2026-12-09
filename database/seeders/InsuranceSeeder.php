<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InsuranceSeeder extends Seeder
{
    /** Safe to run more than once: rows are matched on id and updated, never duplicated. */
    public function run(): void
    {
        $rows = [
            [2,   'DB8383',  'AMMANAH INSURANCE'],
            [3,   'DB8396',  'Social Health Authority'],
            [4,   'DB8293',  'AAR INSURANCE KENYA LTD'],
            [6,   'DB8401',  'Jamia Mosque Committee Staff'],
            [10,  'DB8395',  'HERITAGE INSURANCE COMPANY KEN'],
            [12,  'DB8292',  'General Debtors Account'],
            [14,  'DB8381',  'Smile Train'],
            [16,  'DB8359',  'Care Staff Medical'],
            [39,  'DB8388',  'BARAKA INSURANCE'],
            [61,  'DB8339',  'CIC INSURANCE GROUP LIMITED'],
            [65,  'DB8338',  'BRITAM INSURANCE COMPANY'],
            [85,  'DB8294',  'NATIONAL SOCIAL SECURITY FUND'],
            [125, '7663/26', 'CIC AFRICA SS LTD'],
            [145, 'DB8342',  'OLD MUTUAL GENERAL INSURANCE'],
            [175, 'DB8290',  'MINET KENYA INSURANCE BROKERS'],
            [184, 'DB8295',  'PARLIAMENTARY SERVICE'],
            [190, 'DB8212',  'APA INSURANCE COMPANY'],
            [214, 'DB8291',  'MUA KENYA'],
            [215, 'DB8398',  'JUBILEE HEALTH INSURANCE LTD'],
            [223, 'DB8396',  'UAP INSURANCE'],
            [224, 'DB8296',  'CIGNA INSURANCE'],
            [225, 'DB8297',  'LIASON GROUP'],
        ];

        foreach ($rows as [$id, $code, $name]) {
            DB::table('insurances')->updateOrInsert(['id' => $id], ['icode' => $code, 'iname' => $name, 'status' => 1]);
        }
    }
}
