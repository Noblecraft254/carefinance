<?php

namespace App\Console\Commands;

use App\Services\StaffImporter;
use Illuminate\Console\Command;

/**
 * php artisan hospital:import-staff [--dry-run] [--all] [--salaries=file.csv] [--table=pr_staff]
 * Same logic as the EmployeesFromPrStaffSeeder; use the command when you want a preview (--dry-run) or options.
 */
class ImportLegacyStaff extends Command
{
    protected $signature = 'hospital:import-staff {--table=pr_staff} {--all : also import terminated and suspended staff, marked inactive} {--salaries= : CSV of staff_no,basic} {--dry-run}';
    protected $description = 'Import staff from the legacy pr_staff table';

    public function handle(StaffImporter $importer): int
    {
        try {
            $r = $importer->run($this->option('table'), $this->option('all'), $this->option('salaries') ?: null, $this->option('dry-run'));
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        $this->line('Basic salaries read from the CSV: '.$r['salaries']);
        $this->info(($this->option('dry-run') ? '[dry run] ' : '')."Created {$r['created']}, updated {$r['updated']}, skipped {$r['skipped']} (terminated, suspended or blank).");
        if ($r['unmatched']) {
            $this->warn('New departments '.($this->option('dry-run') ? 'that would be created' : 'created').' (misspellings of an existing name are merged into it):');
            foreach ($r['unmatched'] as $d => $n) $this->line("  {$d}: {$n} staff");
        }
        if ($r['no_salary']) { $this->warn(count($r['no_salary']).' active staff have no basic salary yet:'); foreach (array_slice($r['no_salary'], 0, 15) as $l) $this->line('  '.$l); }
        if ($r['exceptions']) {
            $dir = storage_path('app/staff-import');
            @mkdir($dir, 0775, true);
            $f = fopen($dir.'/exceptions.csv', 'w');
            fputcsv($f, ['staff_no', 'name', 'issue']);
            foreach ($r['exceptions'] as $e) fputcsv($f, $e);
            fclose($f);
            $this->line('Items to check: '.count($r['exceptions']).' written to storage/app/staff-import/exceptions.csv');
        }

        return self::SUCCESS;
    }
}
