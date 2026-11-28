<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->string('contact_person')->nullable();
            $t->string('phone', 50)->nullable();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->string('tax_pin', 50)->nullable();
            $t->unsignedSmallInteger('payment_terms_days')->default(30);
            $t->decimal('opening_balance', 15, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('suppliers'); }
};
