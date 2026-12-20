<?php

use App\Support\Perm;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60)->unique();
            $t->string('description')->nullable();
            $t->boolean('is_admin')->default(false);    // full access, cannot be restricted
            $t->boolean('is_system')->default(false);   // predefined: cannot be renamed or deleted
            $t->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('role_id');
            $t->string('permission', 80);
            $t->boolean('allowed')->default(false);      // 1 = menu item visible and usable, 0 = hidden and blocked
            $t->unique(['role_id', 'permission']);
            $t->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->unsignedBigInteger('role_id')->nullable()->index();
        });

        Perm::seedDefaults();

        // Nobody is locked out on the day this goes live: every existing user starts as Administrator.
        // Change them under Setup > Users and activity.
        $admin = DB::table('roles')->where('name', 'Administrator')->value('id');
        DB::table('users')->whereNull('role_id')->update(['role_id' => $admin]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role_id'));
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('roles');
    }
};
