<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Verified cashier shifts post to the GL: Dr the cashbook of each payment method, Cr the revenue account. */
return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE cashier_shifts MODIFY status ENUM('open','verified','cancelled','reversed') NOT NULL DEFAULT 'open'");
        Schema::table('cashier_shifts', function (Blueprint $t) {
            if (! Schema::hasColumn('cashier_shifts', 'journal_id')) $t->unsignedBigInteger('journal_id')->nullable();
        });

        // Which cashbook receives each payment method.
        Schema::create('cashier_shift_cashbooks', function (Blueprint $t) {
            $t->id();
            $t->string('method', 20)->unique();      // cash, mpesa, card, cheque, eft
            $t->unsignedBigInteger('cashbook_id');
            $t->timestamps();
        });

        Setting::firstOrCreate(['key' => 'cashier_revenue'], ['label' => 'Cashier collections revenue account (credited when a shift is verified)']);
    }

    public function down(): void
    {
        Schema::dropIfExists('cashier_shift_cashbooks');
    }
};
