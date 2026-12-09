<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Petty cash receipts: ETR receipt and eTIMS scanned flags.
        Schema::table('petty_cash_receipts', function (Blueprint $t) {
            if (! Schema::hasColumn('petty_cash_receipts', 'etr_receipt')) $t->boolean('etr_receipt')->default(false);
            if (! Schema::hasColumn('petty_cash_receipts', 'etims_scanned')) $t->boolean('etims_scanned')->default(false);
        });

        // Whole Excel batches can now be reversed.
        DB::statement("ALTER TABLE claim_import_batches MODIFY status ENUM('pending','posted','discarded','reversed') NOT NULL DEFAULT 'pending'");

        // Insurance discounts: a credit note pegged on one claim (invoice).
        Schema::create('claim_discounts', function (Blueprint $t) {
            $t->id();
            $t->string('discount_no', 30)->unique();
            $t->unsignedBigInteger('claim_id')->index();
            $t->date('discount_date')->index();
            $t->decimal('amount', 15, 2);
            $t->string('reason', 191)->nullable();
            $t->enum('status', ['posted', 'reversed'])->default('posted');
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        // Other receivables credit notes, pegged on one invoice.
        Schema::create('receivable_credit_notes', function (Blueprint $t) {
            $t->id();
            $t->string('credit_note_no', 30)->unique();
            $t->unsignedBigInteger('invoice_id')->index();
            $t->unsignedBigInteger('debtor_id')->index();
            $t->date('note_date')->index();
            $t->decimal('amount', 15, 2);
            $t->string('reason', 191)->nullable();
            $t->enum('status', ['posted', 'reversed'])->default('posted');
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receivable_credit_notes');
        Schema::dropIfExists('claim_discounts');
    }
};
