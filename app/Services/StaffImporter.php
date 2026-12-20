<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copies the legacy pr_staff table into employees. Used by both the seeder and the artisan command.
 * Legacy column meaning for bank details: `bank` = bank code (72), `branch` = bank and branch text, `bankcode` = branch code (003).
 */
class StaffImporter
{
    private array $departments = [];

    /** @return array{created:int,updated:int,skipped:int,unmatched:array,no_salary:array,exceptions:array,salaries:int} */
    public function run(string $table = 'pr_staff', bool $all = false, ?string $salariesCsv = null, bool $dry = false): array
    {
        $table = trim($table);
        if ($table === '' || ctype_digit($table)) $table = 'pr_staff';      // a stray value such as 1 in the environment must not be taken as a table name
        if (! Schema::hasTable($table) && Schema::hasTable(strtolower($table))) $table = strtolower($table);
        if (! Schema::hasTable($table)) {
            $db = DB::getDatabaseName();
            $like = collect(DB::select('SHOW TABLES'))->map(fn ($r) => array_values((array) $r)[0])->filter(fn ($t) => stripos($t, 'staff') !== false)->values()->all();
            throw new \RuntimeException("Table '{$table}' not found in database '{$db}' (the database this application is connected to)."
                .($like ? ' Tables with staff in the name: '.implode(', ', $like).'.' : ' No table with staff in its name exists there.')
                .' Load database/legacy/pr_staff_table.sql and your pr_staff INSERT file into that same database.');
        }
        $this->departments = Department::all()->all();

        $csv = $salariesCsv ?: database_path('legacy/sept_2026_basic.csv');
        $basic = [];
        if (is_readable($csv)) {
            foreach (array_slice(file($csv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), 1) as $l) {
                [$no, $b] = array_pad(str_getcsv($l), 2, null);
                if ($no !== null && is_numeric($b)) $basic[trim($no)] = (float) $b;
            }
        }

        $out = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'unmatched' => [], 'no_salary' => [], 'exceptions' => [], 'salaries' => count($basic)];

        foreach (DB::table($table)->orderBy('id')->get() as $r) {
            $active = strcasecmp(trim((string) $r->status), 'Active') === 0;
            $staffNo = trim((string) $r->staff_no);
            if ($staffNo === '' || (! $active && ! $all)) { $out['skipped']++; continue; }

            $dept = trim((string) $r->department);
            $payWord = strtoupper(preg_replace('/\s+/', '', $dept));
            $centre = null;
            if (! in_array($payWord, ['BANKTRANSFER', 'CASH', ''], true)) {
                $centre = $this->findDepartment($dept);
                if (! $centre) {
                    // payroll departments are their own list, so a new one is simply created (nothing to match in the GL)
                    $out['unmatched'][$dept] = ($out['unmatched'][$dept] ?? 0) + 1;
                    if (! $dry) {
                        $centre = Department::create(['name' => strtoupper(preg_replace('/\s+/', ' ', $dept)), 'is_active' => true]);
                        $this->departments[] = $centre;
                    }
                }
            }

            $account = preg_replace('/\s+/', '', (string) $r->accountno);
            [$bankName, $bankCode, $branchCode] = $this->bank($r);

            if (! $dry && $bankCode) {
                $bk = Bank::ensure($bankCode, $bankName);
                if ($branchCode) $bk->branches()->firstOrCreate(['code' => $branchCode], ['name' => null, 'is_active' => true]);
            }

            $data = [
                'name' => preg_replace('/\s+/', ' ', trim((string) $r->staffnames)),
                'id_number' => trim((string) $r->idno) ?: null, 'kra_pin' => trim((string) $r->kra_pinno) ?: null, 'nssf_no' => trim((string) $r->nssfno) ?: null, 'sha_no' => trim((string) $r->shifno) ?: null,
                'gender' => trim((string) $r->gender) ?: null, 'dob' => $this->date($r->dob), 'phone' => trim((string) $r->cellphone) ?: null, 'email' => trim((string) $r->email) ?: null,
                'address' => trim(implode(', ', array_filter([trim((string) $r->pobox), trim((string) $r->city)]))) ?: null,
                'department_id' => $centre?->id, 'date_joined' => $this->date($r->dateofemployment), 'is_active' => $active,
                'payment_method' => $payWord === 'CASH' ? 'cash' : ($account !== '' ? 'bank' : 'cash'),
                'bank_name' => $bankName, 'bank_code' => $bankCode, 'branch_code' => $branchCode, 'bank_account' => $account ?: null,
                'payetype' => (int) $r->payetype === 1, 'fixed_paye_rate' => (float) $r->fxdpaye, 'exempt_relief' => (int) $r->no_relief === 1, 'shif_relief' => (int) $r->shifmode === 1,
                'pays_paye' => (int) $r->paye === 1, 'pays_nssf' => (int) $r->nssf === 1, 'pays_shif' => (int) $r->shif === 1, 'pays_housing' => (int) $r->hlevy === 1,
            ];

            $existing = Employee::where('staff_no', $staffNo)->first();
            if ($existing) {
                if (isset($basic[$staffNo])) $data['basic_salary'] = $basic[$staffNo];
                if (! $dry) $existing->update($data);
                $out['updated']++;
            } else {
                $data['basic_salary'] = $basic[$staffNo] ?? 0;
                if (! $dry) Employee::create($data + ['staff_no' => $staffNo]);
                $out['created']++;
            }
            if ($active && (($basic[$staffNo] ?? ($existing->basic_salary ?? 0)) <= 0)) $out['no_salary'][] = $staffNo.' '.$data['name'];
            if ($active && $data['pays_paye'] && ! $data['kra_pin']) $out['exceptions'][] = [$staffNo, $data['name'], 'No KRA PIN'];
            if ($active && $data['payment_method'] === 'bank' && ! $data['bank_account']) $out['exceptions'][] = [$staffNo, $data['name'], 'No bank account'];
            if ($active && $data['payment_method'] === 'bank' && ! $bankCode) $out['exceptions'][] = [$staffNo, $data['name'], 'No bank code (needed for the bank paying report)'];
            if ($active && ! $centre && ! isset($out['unmatched'][$dept])) $out['exceptions'][] = [$staffNo, $data['name'], 'No department ('.($dept ?: 'blank').')'];
        }

        return $out;
    }

    /** @return array{0:?string,1:?string,2:?string} bank name, bank code, branch code */
    private function bank(object $r): array
    {
        $bank = trim((string) $r->bank);
        $branch = trim((string) $r->branch);
        $bc = preg_replace('/\D/', '', (string) $r->bankcode);
        $branchCode = ($bc !== '' && strlen($bc) <= 4) ? str_pad($bc, 3, '0', STR_PAD_LEFT) : null;

        if ($bank !== '' && preg_match('/^\d+$/', $bank)) {
            $code = str_pad($bank, 2, '0', STR_PAD_LEFT);

            return [Bank::where('code', $code)->value('name') ?: config('banks.'.$code) ?: ($branch ?: null), $code, $branchCode];
        }

        return [$bank ?: ($branch ?: null), null, $branchCode];
    }

    private function date($v): ?string
    {
        $v = trim((string) $v);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && $v > '1900-01-01' ? $v : null;
    }

    private function norm(string $s): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($s));
    }

    /** Exact name first, then names within two typos (the old data has ADMINSTRATION, MAINTAINANCE). */
    private function findDepartment(string $name): ?Department
    {
        $n = $this->norm($name);
        foreach ($this->departments as $c) {
            if ($this->norm((string) $c->name) === $n) return $c;
        }
        $best = null; $bestD = 3;
        foreach ($this->departments as $c) {
            $d = levenshtein($n, $this->norm((string) $c->name));
            if ($d < $bestD && strlen($n) >= 6) { $best = $c; $bestD = $d; }
        }

        return $best;
    }
}
