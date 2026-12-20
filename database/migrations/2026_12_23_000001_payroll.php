<?php

use App\Models\Setting;
use App\Support\Perm;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('staff_no', 20)->unique();
            $t->string('name');
            $t->string('id_number', 30)->nullable();
            $t->string('kra_pin', 20)->nullable();
            $t->string('nssf_no', 30)->nullable();
            $t->string('sha_no', 30)->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('job_title')->nullable();
            $t->unsignedBigInteger('cost_center_id')->nullable()->index();
            $t->date('date_joined')->nullable();
            $t->date('date_left')->nullable();
            $t->boolean('is_active')->default(true);
            $t->string('payment_method', 10)->default('bank');     // bank, mpesa, cash
            $t->string('bank_name')->nullable();
            $t->string('bank_account', 40)->nullable();
            $t->string('mpesa_phone', 20)->nullable();
            $t->decimal('basic_salary', 14, 2)->default(0);
            $t->string('gender', 10)->nullable();
            $t->date('dob')->nullable();
            $t->string('address')->nullable();
            $t->string('bank_code', 20)->nullable();
            $t->boolean('payetype')->default(false);               // 0 = normal scale (PAYE bands table), 1 = one rate mode
            $t->decimal('fixed_paye_rate', 7, 4)->default(0);      // one rate mode: percent of taxable pay, e.g. 30
            $t->boolean('exempt_relief')->default(false);          // true = does not get the annual relief
            $t->boolean('shif_relief')->default(true);             // reduce taxable pay by SHIF (percentage set in payroll settings)
            $t->boolean('pays_paye')->default(true);
            $t->boolean('pays_nssf')->default(true);
            $t->boolean('pays_shif')->default(true);
            $t->boolean('pays_housing')->default(true);
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('pay_items', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('kind', 10);                                // earning, deduction
            $t->boolean('taxable')->default(true);                 // earnings only
            $t->unsignedBigInteger('account_id')->nullable();     // earning: expense account. deduction: payable account
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('employee_pay_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('employee_id');
            $t->unsignedBigInteger('pay_item_id');
            $t->decimal('amount', 14, 2);
            $t->boolean('is_active')->default(true);
            $t->unique(['employee_id', 'pay_item_id']);
        });

        Schema::create('staff_loans', function (Blueprint $t) {
            $t->id();
            $t->string('loan_no', 20)->unique();
            $t->unsignedBigInteger('employee_id')->index();
            $t->string('type', 10)->default('loan');               // loan, advance
            $t->date('issued_on');
            $t->decimal('principal', 14, 2);
            $t->decimal('installment', 14, 2);
            $t->decimal('balance', 14, 2);
            $t->unsignedBigInteger('cashbook_id')->nullable();
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->string('status', 12)->default('active');           // active, cleared, reversed
            $t->string('notes')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $t) {
            $t->id();
            $t->string('run_no', 20)->unique();
            $t->date('period');                                    // first day of the month
            $t->string('status', 12)->default('draft')->index();  // draft, approved, reversed
            $t->unsignedInteger('employees')->default(0);
            foreach (['gross', 'nontaxable', 'nssf_ee', 'nssf_er', 'shif', 'housing_ee', 'housing_er', 'paye', 'other_deductions', 'loan_deductions', 'net'] as $c) {
                $t->decimal($c, 16, 2)->default(0);
            }
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->unsignedBigInteger('prepared_by')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->string('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('payslips', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('run_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->string('staff_no', 20);
            $t->string('name');
            $t->string('id_number', 30)->nullable();
            $t->string('kra_pin', 20)->nullable();
            $t->string('nssf_no', 30)->nullable();
            $t->string('sha_no', 30)->nullable();
            $t->string('job_title')->nullable();
            $t->unsignedBigInteger('cost_center_id')->nullable();
            $t->string('payment_method', 10)->default('bank');
            $t->string('pay_to')->nullable();                      // bank account or M-Pesa number at the time
            $t->string('note')->nullable();                        // e.g. pro-rated for days worked
            foreach (['basic', 'taxable_earnings', 'nontaxable_earnings', 'gross', 'nssf', 'shif', 'housing', 'taxable_pay', 'tax_charged', 'personal_relief',
                      'paye', 'other_deductions', 'loan_deductions', 'net', 'er_nssf', 'er_housing'] as $c) {
                $t->decimal($c, 14, 2)->default(0);
            }
            $t->timestamp('paid_at')->nullable();
            $t->unsignedBigInteger('payment_journal_id')->nullable()->index();
            $t->unique(['run_id', 'employee_id']);
        });

        Schema::create('payslip_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('payslip_id')->index();
            $t->string('kind', 10);                                // earning, deduction, loan
            $t->unsignedBigInteger('pay_item_id')->nullable();
            $t->unsignedBigInteger('loan_id')->nullable();
            $t->string('label');
            $t->decimal('amount', 14, 2);
            $t->boolean('taxable')->default(true);
            $t->unsignedBigInteger('account_id')->nullable();
        });

        Schema::create('payroll_adjustments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('run_id')->index();
            $t->unsignedBigInteger('employee_id');
            $t->unsignedBigInteger('pay_item_id');
            $t->decimal('amount', 14, 2);
            $t->string('note')->nullable();
            $t->timestamps();
        });

        // Statutory rates and limits, each valid from a date, so a change in law needs a new row and no code change.
        Schema::create('payroll_rates', function (Blueprint $t) {
            $t->id();
            $t->string('key', 40);
            $t->decimal('value', 14, 4);
            $t->date('effective_from');
            $t->unique(['key', 'effective_from']);
        });

        Schema::create('paye_bands', function (Blueprint $t) {
            $t->id();
            $t->date('effective_from')->index();
            $t->decimal('band_from', 14, 2);
            $t->decimal('band_to', 14, 2)->nullable();             // null = no upper limit
            $t->decimal('rate', 7, 4);
        });

        Schema::create('payroll_remittances', function (Blueprint $t) {
            $t->id();
            $t->string('remit_no', 20)->unique();
            $t->date('remit_date');
            $t->string('liability', 30);                           // paye, nssf, shif, housing or item:ID
            $t->string('label');
            $t->decimal('amount', 14, 2);
            $t->unsignedBigInteger('cashbook_id');
            $t->unsignedBigInteger('account_id');
            $t->string('reference')->nullable();
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->string('status', 12)->default('posted');          // posted, reversed
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        $this->seedRates();
        $this->seedItems();

        foreach ([
            'payroll_salaries_expense' => 'Payroll: salaries and wages expense account (debited on approval)',
            'payroll_employer_expense' => 'Payroll: employer costs expense account (employer NSSF and housing levy)',
            'payroll_net_payable'      => 'Payroll: net salaries payable account (credited on approval, debited when paid)',
            'payroll_paye_payable'     => 'Payroll: PAYE payable account',
            'payroll_nssf_payable'     => 'Payroll: NSSF payable account (employee and employer)',
            'payroll_shif_payable'     => 'Payroll: SHIF payable account',
            'payroll_housing_payable'  => 'Payroll: Affordable Housing Levy payable account (employee and employer)',
            'staff_loans'              => 'Staff loans and advances receivable account',
        ] as $k => $label) {
            Setting::firstOrCreate(['key' => $k], ['label' => $label]);
        }

        Perm::syncNewPermissions();
    }

    private function seedRates(): void
    {
        $r = [];
        $add = fn (string $d, array $kv) => array_walk($kv, function ($v, $k) use (&$r, $d) { $r[] = ['key' => $k, 'value' => $v, 'effective_from' => $d]; });
        // NSSF Act 2013 phases
        $add('2024-02-01', ['nssf_rate' => 0.06, 'nssf_lel' => 7000, 'nssf_uel' => 36000]);
        $add('2025-02-01', ['nssf_lel' => 8000, 'nssf_uel' => 72000]);
        $add('2026-02-01', ['nssf_lel' => 9000, 'nssf_uel' => 108000]);
        // SHIF (replaced NHIF in Oct 2024), housing levy (from Mar 2024), annual relief
        $add('2024-10-01', ['shif_rate' => 0.0275, 'shif_min' => 300]);
        $add('2024-03-01', ['housing_rate' => 0.015, 'housing_rate_er' => 0.015]);
        $add('2023-07-01', ['annual_relief' => 28800]);          // spread evenly: 2,400 a month
        $add('2024-10-01', ['shif_relief_pct' => 100]);          // share of SHIF that reduces taxable pay when the employee's SHIF relief box is ticked
        DB::table('payroll_rates')->insert($r);

        $bands = [[0, 24000, 0.10], [24000, 32333, 0.25], [32333, 500000, 0.30], [500000, 800000, 0.325], [800000, null, 0.35]];
        DB::table('paye_bands')->insert(array_map(fn ($b) => ['effective_from' => '2023-07-01', 'band_from' => $b[0], 'band_to' => $b[1], 'rate' => $b[2]], $bands));
    }

    /** Predefined allowances and deductions (names only; map each deduction to its payable account in Payroll settings). */
    private function seedItems(): void
    {
        $rows = [['Other allowance', 'earning', 1]];
        foreach (['HELB', 'Pension', 'Salary advance', 'Sacco', 'Tuition fees', 'Welfare', 'Medical', 'Optical', 'Pharmacy', 'Laboratory', 'Radiology', 'Dental', 'Other deductions'] as $n) {
            $rows[] = [$n, 'deduction', 0];
        }
        DB::table('pay_items')->insert(array_map(fn ($r) => ['name' => $r[0], 'kind' => $r[1], 'taxable' => $r[2], 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()], $rows));
    }

    public function down(): void
    {
        foreach (['payroll_remittances', 'paye_bands', 'payroll_rates', 'payroll_adjustments', 'payslip_lines', 'payslips', 'payroll_runs', 'staff_loans', 'employee_pay_items', 'pay_items', 'employees'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
