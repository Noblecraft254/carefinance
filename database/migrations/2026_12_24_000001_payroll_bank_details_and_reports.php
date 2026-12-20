<?php

use App\Support\Perm;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            if (! Schema::hasColumn('employees', 'branch_code')) $t->string('branch_code', 10)->nullable()->after('bank_code');
        });
        // Bank details are copied onto each payslip so an old month's bank paying report does not change when a staff member changes bank.
        Schema::table('payslips', function (Blueprint $t) {
            foreach (['bank_name' => 255, 'bank_code' => 20, 'branch_code' => 10, 'bank_account' => 40] as $c => $len) {
                if (! Schema::hasColumn('payslips', $c)) $t->string($c, $len)->nullable();
            }
        });
        Perm::syncNewPermissions();   // new report permissions for the existing roles
    }

    public function down(): void
    {
        Schema::table('payslips', fn (Blueprint $t) => $t->dropColumn(['bank_name', 'bank_code', 'branch_code', 'bank_account']));
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('branch_code'));
    }
};
