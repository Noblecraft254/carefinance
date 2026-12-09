<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Safe to run on top of the payables app: accounts, journals and journal_lines are
 * reused if they exist (only missing columns are added, existing rows are kept).
 * If your tables have different names, change the three constants below.
 */
return new class extends Migration {
    private const ACCOUNTS = 'accounts';
    private const JOURNALS = 'journals';
    private const LINES = 'journal_lines';


    public function up(): void
    {
        $this->accounts();

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->foreignId('account_id')->nullable()->constrained(self::ACCOUNTS)->nullOnDelete();
            $t->string('label');
            $t->timestamps();
        });

        Schema::create('cost_centers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('payees', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 30)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Bank accounts, petty cash and M-Pesa. Each one maps to a GL account.
        Schema::create('cashbooks', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->enum('type', ['bank', 'petty_cash', 'mpesa']);
            $t->foreignId('account_id')->constrained(self::ACCOUNTS);
            $t->string('account_number', 50)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('accounting_periods', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->date('start_date');
            $t->date('end_date');
            $t->boolean('is_closed')->default(false);
            $t->timestamps();
        });

        $this->journals();
        $this->journalLines();
    }

    private function accounts(): void
    {
        if (! Schema::hasTable(self::ACCOUNTS)) {
            Schema::create(self::ACCOUNTS, function (Blueprint $t) {
                $t->id();
                $t->string('code', 20)->unique();
                $t->string('name');
                $t->enum('type', ['asset', 'liability', 'equity', 'income', 'expense']);
                $t->unsignedBigInteger('parent_id')->nullable();
                $t->boolean('is_active')->default(true);
                $t->timestamps();
            });
            return;
        }

        Schema::table(self::ACCOUNTS, function (Blueprint $t) {
            if (! Schema::hasColumn(self::ACCOUNTS, 'type')) {
                $t->enum('type', ['asset', 'liability', 'equity', 'income', 'expense'])->default('asset');
            }
            if (! Schema::hasColumn(self::ACCOUNTS, 'is_active')) {
                $t->boolean('is_active')->default(true);
            }
        });
    }

    /**
     * Your payables journals table already has journal_no, journal_date, source_type, source_id,
     * is_reversal and description, so those are reused as they are. Only three columns are added.
     */
    private function journals(): void
    {
        if (! Schema::hasTable(self::JOURNALS)) {
            Schema::create(self::JOURNALS, function (Blueprint $t) {
                $t->id();
                $t->string('journal_no', 30)->unique();
                $t->date('journal_date')->index();
                $t->string('source_type', 20);
                $t->unsignedBigInteger('source_id')->nullable();
                $t->boolean('is_reversal')->default(false);
                $t->string('description', 191)->nullable();
                $t->timestamps();
                $t->index(['source_type', 'source_id']);
            });
        }

        Schema::table(self::JOURNALS, function (Blueprint $t) {
            if (! Schema::hasColumn(self::JOURNALS, 'reference'))   $t->string('reference')->nullable();
            if (! Schema::hasColumn(self::JOURNALS, 'reversal_of')) $t->unsignedBigInteger('reversal_of')->nullable()->index();
            if (! Schema::hasColumn(self::JOURNALS, 'created_by'))  $t->unsignedBigInteger('created_by')->nullable();
        });
    }

    /**
     * Your journal_lines already has journal_id, account_id, supplier_id, debit, credit and description.
     * Only the new ledger dimensions are added (supplier_id is kept as it is).
     */
    private function journalLines(): void
    {
        if (! Schema::hasTable(self::LINES)) {
            Schema::create(self::LINES, function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('journal_id')->index();
                $t->unsignedBigInteger('account_id')->index();
                $t->unsignedBigInteger('supplier_id')->nullable()->index();
                $t->decimal('debit', 15, 2)->default(0);
                $t->decimal('credit', 15, 2)->default(0);
                $t->string('description', 191)->nullable();
                $t->timestamps();
            });
        }

        Schema::table(self::LINES, function (Blueprint $t) {
            foreach (['patient_id', 'insurance_company_id', 'payee_id', 'cost_center_id', 'cashbook_id'] as $dim) {
                if (! Schema::hasColumn(self::LINES, $dim)) {
                    $t->unsignedBigInteger($dim)->nullable()->index();
                }
            }
        });
    }

    public function down(): void
    {
        foreach (['accounting_periods', 'cashbooks', 'payees', 'cost_centers', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
        // Leaves your journals and journal_lines tables (and their data) in place.
        // Added columns are not dropped automatically so that no accounting data can be lost on rollback.
    }
};
