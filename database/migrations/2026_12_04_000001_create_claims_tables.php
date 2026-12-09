<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Your existing insurances and patients tables are used as they are.
        // These guards only create them on a fresh database.
        if (! Schema::hasTable('insurances')) {
            Schema::create('insurances', function (Blueprint $t) {
                $t->id();
                $t->string('icode', 30)->nullable();
                $t->string('iname', 50)->nullable();
                $t->smallInteger('status')->default(1);
            });
        }
        if (! Schema::hasTable('patients')) {
            Schema::create('patients', function (Blueprint $t) {
                $t->id();
                $t->string('pno', 30)->nullable()->index();
                $t->string('pname', 50)->nullable();
                $t->string('cellphone', 50)->nullable();
                $t->string('nok', 50)->nullable();
                $t->string('nok_contact', 50)->nullable();
            });
        }

        Schema::create('claims', function (Blueprint $t) {
            $t->id();
            $t->date('claim_date')->index();
            $t->unsignedBigInteger('insurance_id');
            $t->unsignedBigInteger('patient_id')->index();
            $t->string('invoice_no', 50);
            $t->string('service')->nullable();
            $t->decimal('amount', 15, 2);
            $t->enum('status', ['posted', 'reversed'])->default('posted');
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->unsignedBigInteger('import_batch_id')->nullable()->index();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->index(['insurance_id', 'invoice_no']);
        });

        Schema::create('claim_import_batches', function (Blueprint $t) {
            $t->id();
            $t->string('filename');
            $t->date('claim_date');
            $t->enum('status', ['pending', 'posted', 'discarded'])->default('pending');
            $t->unsignedInteger('total_rows')->default(0);
            $t->unsignedInteger('valid_rows')->default(0);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('claim_import_rows', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('batch_id')->index();
            $t->unsignedInteger('row_no');
            $t->string('insurance_text')->nullable();
            $t->unsignedBigInteger('insurance_id')->nullable();
            $t->string('pno', 30)->nullable();
            $t->string('pname', 50)->nullable();
            $t->string('invoice_no', 50)->nullable();
            $t->string('service')->nullable();
            $t->decimal('amount', 15, 2)->nullable();
            $t->date('claim_date')->nullable();
            $t->string('error')->nullable();   // null means the row is valid
        });

        Schema::create('remittances', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('insurance_id')->index();
            $t->date('remit_date')->index();
            $t->string('reference', 100);
            $t->unsignedBigInteger('cashbook_id');
            $t->decimal('amount', 15, 2);
            $t->enum('status', ['posted', 'reversed'])->default('posted');
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('remittance_allocations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('remittance_id')->index();
            $t->unsignedBigInteger('claim_id')->index();
            $t->decimal('amount', 15, 2);
        });
    }

    public function down(): void
    {
        foreach (['remittance_allocations', 'remittances', 'claim_import_rows', 'claim_import_batches', 'claims'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
