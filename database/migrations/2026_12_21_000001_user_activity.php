<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'last_login_at')) $t->timestamp('last_login_at')->nullable();
            if (! Schema::hasColumn('users', 'last_login_ip')) $t->string('last_login_ip', 45)->nullable();
            if (! Schema::hasColumn('users', 'last_seen_at')) $t->timestamp('last_seen_at')->nullable();
        });

        Schema::create('login_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('email')->nullable();
            $t->string('event', 30)->index();      // login, logout, password_changed, reset_link, password_reset
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->string('note', 255)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_logs');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['last_login_at', 'last_login_ip', 'last_seen_at']));
    }
};
