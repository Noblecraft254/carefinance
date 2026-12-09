<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Debtor dimension on the shared ledger lines (for debtor ledgers).
        Schema::table('journal_lines', function (Blueprint $t) {
            if (! Schema::hasColumn('journal_lines', 'debtor_id')) {
                $t->unsignedBigInteger('debtor_id')->nullable()->index();
            }
        });

        Schema::create('debtors', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->nullable()->unique();
            $t->string('name');
            $t->string('phone', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('receivable_invoices', function (Blueprint $t) {
            $t->id();
            $t->string('invoice_no', 50)->unique();
            $t->unsignedBigInteger('debtor_id')->index();
            $t->date('invoice_date')->index();
            $t->date('due_date')->nullable();
            $t->string('description', 191)->nullable();
            $t->decimal('total', 15, 2);
            $t->enum('status', ['posted', 'reversed'])->default('posted');
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('receivable_invoice_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('invoice_id')->index();
            $t->unsignedBigInteger('account_id');          // revenue account credited
            $t->string('description')->nullable();
            $t->decimal('amount', 15, 2);
        });

        Schema::create('receivable_receipts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('debtor_id')->index();
            $t->date('receipt_date')->index();
            $t->string('reference', 100);
            $t->unsignedBigInteger('cashbook_id');
            $t->decimal('amount', 15, 2);
            $t->enum('status', ['posted', 'reversed'])->default('posted');
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('receivable_receipt_allocations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('receipt_id')->index();
            $t->unsignedBigInteger('invoice_id')->index();
            $t->decimal('amount', 15, 2);
        });
    }

    public function down(): void
    {
        foreach (['receivable_receipt_allocations', 'receivable_receipts', 'receivable_invoice_lines', 'receivable_invoices', 'debtors'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
