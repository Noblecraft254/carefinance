<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('accounts', function (Blueprint $t) { $t->boolean('is_cash')->default(false); });
        DB::table('accounts')->whereIn('code', ['1000', '1010'])->update(['is_cash' => true]);

        Schema::create('journals', function (Blueprint $t) {
            $t->id();
            $t->string('journal_no', 30)->unique();
            $t->date('journal_date');
            $t->string('source_type', 20);               // invoice | receipt | credit_note | manual
            $t->unsignedBigInteger('source_id')->nullable();
            $t->boolean('is_reversal')->default(false);
            $t->string('description')->nullable();
            $t->timestamps();
            $t->index(['source_type', 'source_id']);
            $t->index('journal_date');
        });
        Schema::create('journal_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_id')->constrained()->cascadeOnDelete();
            $t->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
            $t->decimal('debit', 15, 2)->default(0);
            $t->decimal('credit', 15, 2)->default(0);
            $t->string('description')->nullable();
            $t->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $t->string('description')->nullable();
            $t->decimal('quantity', 12, 3)->default(1);
            $t->decimal('unit_price', 15, 2)->default(0);
            $t->decimal('line_total', 15, 2)->default(0);
            $t->timestamps();
        });

        // Existing invoices become single-line invoices.
        DB::statement("INSERT INTO invoice_items (invoice_id, account_id, description, quantity, unit_price, line_total, created_at, updated_at)
                       SELECT id, account_id, COALESCE(description, 'Invoice'), 1, amount, amount, NOW(), NOW() FROM invoices WHERE account_id IS NOT NULL");

        // The header no longer carries an account (each item row does).
        Schema::table('invoices', function (Blueprint $t) { $t->dropForeign(['account_id']); });
        DB::statement('ALTER TABLE invoices MODIFY account_id BIGINT UNSIGNED NULL');
        Schema::table('invoices', function (Blueprint $t) { $t->foreign('account_id')->references('id')->on('accounts')->restrictOnDelete(); });
    }

    public function down(): void {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journals');
        Schema::table('accounts', function (Blueprint $t) { $t->dropColumn('is_cash'); });
    }
};
