<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['claims', 'claim_import_rows'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                if (! Schema::hasColumn($table, 'account_no')) {
                    $t->string('account_no', 50)->nullable();   // patient's scheme account number
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['claims', 'claim_import_rows'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                if (Schema::hasColumn($table, 'account_no')) $t->dropColumn('account_no');
            });
        }
    }
};
