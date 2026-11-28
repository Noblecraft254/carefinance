<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('receipts', function (Blueprint $t) {
            $t->id();
            $t->string('receipt_no', 30)->unique();
            $t->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $t->foreignId('account_id')->constrained('accounts')->restrictOnDelete(); // cash/bank paid from
            $t->date('payment_date');
            $t->decimal('amount', 15, 2);
            $t->string('method', 30)->default('Bank');
            $t->string('reference')->nullable();
            $t->string('notes')->nullable();
            $t->timestamps();
            $t->index('payment_date');
        });
        Schema::create('receipt_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('receipt_id')->constrained()->cascadeOnDelete();
            $t->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $t->decimal('amount', 15, 2);
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('receipt_allocations');
        Schema::dropIfExists('receipts');
    }
};
