<?php

use App\Support\Perm;
use Illuminate\Database\Migrations\Migration;

/** Gives every role a row for the new "Dashboard: staff" permission (Administrator, Accountant and Manager start with it on). */
return new class extends Migration {
    public function up(): void
    {
        Perm::syncNewPermissions();
    }

    public function down(): void
    {
    }
};
