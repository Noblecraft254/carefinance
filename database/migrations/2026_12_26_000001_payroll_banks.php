<?php

use App\Support\Perm;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Payroll bank list (code + name) and each bank's branches (code + name), maintained under Payroll settings. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('banks', function (Blueprint $t) {
            $t->id();
            $t->string('code', 10)->unique();
            $t->string('name', 120);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('bank_branches', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('bank_id')->index();
            $t->string('code', 10);
            $t->string('name', 120)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['bank_id', 'code']);
        });

        $now = now();
        foreach (config('banks', []) as $code => $name) {
            DB::table('banks')->insert(['code' => (string) $code, 'name' => $name, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }
        // Banks and branches already on staff records join the lists.
        if (Schema::hasTable('employees')) {
            foreach (DB::table('employees')->whereNotNull('bank_code')->where('bank_code', '!=', '')->select('bank_code', 'bank_name', 'branch_code')->distinct()->get() as $e) {
                $bank = DB::table('banks')->where('code', $e->bank_code)->value('id')
                    ?: DB::table('banks')->insertGetId(['code' => $e->bank_code, 'name' => $e->bank_name ?: 'Bank '.$e->bank_code, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
                if ($e->branch_code && ! DB::table('bank_branches')->where('bank_id', $bank)->where('code', $e->branch_code)->exists()) {
                    DB::table('bank_branches')->insert(['bank_id' => $bank, 'code' => $e->branch_code, 'name' => null, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
                }
            }
        }
        Perm::syncNewPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_branches');
        Schema::dropIfExists('banks');
    }
};
