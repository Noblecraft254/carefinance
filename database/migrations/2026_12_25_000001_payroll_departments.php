<?php

use App\Support\Perm;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Payroll gets its own departments, unrelated to petty cash cost centres. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120)->unique();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::table('employees', function (Blueprint $t) {
            if (! Schema::hasColumn('employees', 'department_id')) $t->unsignedBigInteger('department_id')->nullable()->index();
        });
        Schema::table('payslips', function (Blueprint $t) {
            if (! Schema::hasColumn('payslips', 'department_id')) $t->unsignedBigInteger('department_id')->nullable();
        });

        // Anything already imported against a cost centre keeps its grouping: a department with the same name is created for it.
        if (Schema::hasColumn('employees', 'cost_center_id') && Schema::hasTable('cost_centers')) {
            $ids = DB::table('employees')->whereNotNull('cost_center_id')->distinct()->pluck('cost_center_id');
            foreach (DB::table('cost_centers')->whereIn('id', $ids)->get() as $c) {
                $dept = DB::table('departments')->where('name', $c->name)->value('id')
                    ?: DB::table('departments')->insertGetId(['name' => $c->name, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('employees')->where('cost_center_id', $c->id)->update(['department_id' => $dept]);
                DB::table('payslips')->where('cost_center_id', $c->id)->update(['department_id' => $dept]);
            }
            Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('cost_center_id'));
        }
        if (Schema::hasColumn('payslips', 'cost_center_id')) {
            Schema::table('payslips', fn (Blueprint $t) => $t->dropColumn('cost_center_id'));
        }

        Perm::syncNewPermissions();
    }

    public function down(): void
    {
        Schema::table('payslips', fn (Blueprint $t) => $t->dropColumn('department_id'));
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('department_id'));
        Schema::dropIfExists('departments');
    }
};
