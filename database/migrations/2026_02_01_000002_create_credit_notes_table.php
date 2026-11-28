<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('credit_notes', function (Blueprint $t) {
            $t->id();
            $t->string('credit_note_no', 30)->unique();
            $t->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $t->foreignId('invoice_id')->nullable()->constrained('invoices')->restrictOnDelete(); // optional link
            $t->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $t->date('note_date');
            $t->decimal('amount', 15, 2);
            $t->string('reason')->nullable();
            $t->date('reversed_at')->nullable();
            $t->string('reversal_reason')->nullable();
            $t->timestamps();
            $t->index('note_date');
        });
    }
    public function down(): void { Schema::dropIfExists('credit_notes'); }
};
