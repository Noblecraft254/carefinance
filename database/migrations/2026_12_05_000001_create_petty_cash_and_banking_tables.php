<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Default expense account per cost centre (pre-selected when allocating petty cash).
        Schema::table('cost_centers', function (Blueprint $t) {
            if (! Schema::hasColumn('cost_centers', 'expense_account_id')) {
                $t->unsignedBigInteger('expense_account_id')->nullable();
            }
        });

        Schema::create('petty_cash_vouchers', function (Blueprint $t) {
            $t->id();
            $t->string('pcv_no', 30)->unique();
            $t->date('pcv_date')->index();
            $t->enum('payment_type', ['cash', 'mpesa']);
            $t->unsignedBigInteger('cashbook_id');              // the petty cash or M-Pesa cashbook the money came from
            $t->unsignedBigInteger('payee_id')->index();
            $t->unsignedBigInteger('supplier_id')->nullable();
            $t->decimal('amount', 15, 2);
            $t->string('lpo_no', 50)->nullable();
            $t->string('purpose', 191)->nullable();
            $t->enum('status', ['requested', 'receipts_submitted', 'verified', 'cancelled', 'reversed'])->default('requested')->index();
            $t->decimal('receipts_total', 15, 2)->default(0);
            $t->decimal('refund_amount', 15, 2)->default(0);          // cash the payee returns (issued more than spent)
            $t->decimal('reimbursement_amount', 15, 2)->default(0);   // payee spent own money (spent more than issued)
            $t->boolean('reimbursement_paid')->default(true);         // paid now from the cashbook, otherwise left as a payable
            $t->timestamp('receipts_submitted_at')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->unsignedBigInteger('verified_by')->nullable();
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('petty_cash_receipts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('voucher_id')->index();
            $t->string('receipt_ref', 100);
            $t->date('receipt_date')->nullable();
            $t->string('description')->nullable();
            $t->decimal('amount', 15, 2);
        });

        Schema::create('petty_cash_allocations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('voucher_id')->index();
            $t->unsignedBigInteger('cost_center_id');
            $t->unsignedBigInteger('account_id');                     // expense account debited
            $t->decimal('amount', 15, 2);
            $t->string('description')->nullable();
        });

        Schema::create('bank_transfers', function (Blueprint $t) {
            $t->id();
            $t->string('transfer_no', 30)->unique();
            $t->date('transfer_date')->index();
            $t->unsignedBigInteger('from_cashbook_id');
            $t->unsignedBigInteger('to_cashbook_id');
            $t->decimal('amount', 15, 2);
            $t->string('reference', 100)->nullable();
            $t->string('description', 191)->nullable();
            $t->enum('status', ['posted', 'reversed'])->default('posted');
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['bank_transfers', 'petty_cash_allocations', 'petty_cash_receipts', 'petty_cash_vouchers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
