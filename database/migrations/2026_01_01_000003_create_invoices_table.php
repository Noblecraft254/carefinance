<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $t->foreignId('account_id')->constrained('accounts')->restrictOnDelete(); // expense/asset account
            $t->string('invoice_no', 50);
            $t->date('invoice_date');
            $t->date('due_date');
            $t->decimal('amount', 15, 2);
            $t->string('description')->nullable();
            $t->timestamps();
            $t->unique(['supplier_id', 'invoice_no']);
            $t->index('invoice_date');
        });
    }
    public function down(): void { Schema::dropIfExists('invoices'); }
};
