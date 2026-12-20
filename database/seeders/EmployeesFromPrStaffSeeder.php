<?php

namespace Database\Seeders;

use App\Services\StaffImporter;
use Illuminate\Database\Seeder;

/**
 * Fills `employees` from the imported legacy `pr_staff` table.
 *   php artisan db:seed --class=EmployeesFromPrStaffSeeder
 * Safe to run again: staff are matched on staff_no and updated. Active staff only, unless HOSPITAL_IMPORT_ALL=true is set in .env
 * (then terminated and suspended staff come in as inactive). Basic salaries come from database/legacy/sept_2026_basic.csv.
 */
class EmployeesFromPrStaffSeeder extends Seeder
{
    public function run(StaffImporter $importer): void
    {
        try {
            $r = $importer->run((string) env('HOSPITAL_IMPORT_TABLE', 'pr_staff'), filter_var(env('HOSPITAL_IMPORT_ALL', false), FILTER_VALIDATE_BOOLEAN));
        } catch (\RuntimeException $e) {
            $this->command?->error($e->getMessage());

            return;
        }

        $this->command?->info("Employees: created {$r['created']}, updated {$r['updated']}, skipped {$r['skipped']}. Salaries read from CSV: {$r['salaries']}.");
        foreach ($r['unmatched'] as $dept => $n) $this->command?->line("Department created: {$dept} ({$n} staff)");
        if ($r['no_salary']) $this->command?->warn(count($r['no_salary']).' active staff have no basic salary yet (enter it under Payroll > Employees).');
        if ($r['exceptions']) $this->command?->line(count($r['exceptions']).' items to check, for example: '.implode(' | ', array_map(fn ($e) => "{$e[0]} {$e[2]}", array_slice($r['exceptions'], 0, 5))));
    }
}
