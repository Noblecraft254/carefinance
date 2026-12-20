<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Entries that appear on the bank statement first (interest, charges) and are posted to their GL accounts.
        Schema::create('bank_entries', function (Blueprint $t) {
            $t->id();
            $t->string('entry_no', 30)->unique();
            $t->date('entry_date')->index();
            $t->unsignedBigInteger('cashbook_id')->index();
            $t->enum('type', ['interest', 'charges', 'other_in', 'other_out']);
            $t->decimal('amount', 15, 2);
            $t->unsignedBigInteger('account_id');            // the GL account on the other side (income or expense)
            $t->string('reference', 100)->nullable();
            $t->string('description', 191)->nullable();
            $t->enum('status', ['posted', 'reversed'])->default('posted');
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('bank_reconciliations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('cashbook_id')->index();
            $t->date('statement_date');
            $t->decimal('statement_balance', 15, 2);
            $t->enum('status', ['draft', 'completed'])->default('draft');
            $t->string('notes')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->unsignedBigInteger('completed_by')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        // A ledger line can be cleared once only, hence the unique key.
        Schema::create('bank_reconciliation_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('reconciliation_id')->index();
            $t->unsignedBigInteger('journal_line_id')->unique();
        });

        Schema::create('cashiers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('staff_no', 30)->nullable();
            $t->string('phone', 30)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('cashier_shifts', function (Blueprint $t) {
            $t->id();
            $t->string('shift_no', 30)->unique();
            $t->unsignedBigInteger('cashier_id')->index();
            $t->date('shift_date')->index();
            $t->string('shift', 20);
            $t->decimal('cash_received', 15, 2)->default(0);
            $t->decimal('cash_refunds', 15, 2)->default(0);
            $t->decimal('mpesa_received', 15, 2)->default(0);
            $t->decimal('mpesa_refunds', 15, 2)->default(0);
            $t->decimal('card_received', 15, 2)->default(0);
            $t->decimal('cheque_received', 15, 2)->default(0);
            $t->decimal('eft_received', 15, 2)->default(0);   // EFT, RTGS and other money transfers
            $t->string('notes')->nullable();
            $t->enum('status', ['open', 'verified', 'cancelled'])->default('open')->index();
            $t->timestamp('verified_at')->nullable();
            $t->unsignedBigInteger('verified_by')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        foreach ([
            'bank_interest_income'   => 'Bank interest income account (credited on bank interest)',
            'bank_charges_expense'   => 'Bank charges expense account (debited on bank charges)',
        ] as $key => $label) {
            Setting::firstOrCreate(['key' => $key], ['label' => $label]);
        }
    }

    public function down(): void
    {
        foreach (['cashier_shifts', 'cashiers', 'bank_reconciliation_items', 'bank_reconciliations', 'bank_entries'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
