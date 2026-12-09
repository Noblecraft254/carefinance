<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Staff names carried over from the old system, where there is no matching user account. Used by the voucher print. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('petty_cash_vouchers', function (Blueprint $t) {
            if (! Schema::hasColumn('petty_cash_vouchers', 'prepared_by_name')) $t->string('prepared_by_name', 100)->nullable();
            if (! Schema::hasColumn('petty_cash_vouchers', 'approved_by_name')) $t->string('approved_by_name', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('petty_cash_vouchers', fn (Blueprint $t) => $t->dropColumn(['prepared_by_name', 'approved_by_name']));
    }
};
