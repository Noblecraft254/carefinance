<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        foreach (['invoices', 'receipts'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->date('reversed_at')->nullable();
                $t->string('reversal_reason')->nullable();
            });
        }
    }
    public function down(): void {
        foreach (['invoices', 'receipts'] as $table) {
            Schema::table($table, function (Blueprint $t) { $t->dropColumn(['reversed_at', 'reversal_reason']); });
        }
    }
};
