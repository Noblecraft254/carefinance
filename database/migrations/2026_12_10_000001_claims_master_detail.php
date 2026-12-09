<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Claims become master / detail:
 *   claim_batches (master): batch no, source, control and revenue accounts, status, staff, created date
 *   claims        (detail): every Excel column (invoice date, pno, pname, invoice_no, insurance, scheme/service, account_no, amount)
 *
 * The old staging tables (claim_import_batches / claim_import_rows) are folded in: staged and rejected rows now live in
 * claims with status 'staged' / 'rejected'. Existing claims are moved under batches, so nothing is lost.
 * MySQL / MariaDB only (uses ALTER TABLE ... MODIFY). Take a backup first.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('claim_batches', function (Blueprint $t) {
            $t->id();
            $t->string('batch_no', 30)->nullable()->unique();
            $t->enum('source', ['excel', 'manual'])->default('excel');
            $t->string('filename')->nullable();
            $t->unsignedBigInteger('insurance_id')->nullable();        // single entry: the one insurance company
            $t->unsignedBigInteger('control_account_id')->nullable();  // insurance control account used when posted
            $t->unsignedBigInteger('revenue_account_id')->nullable();  // claims revenue account used when posted
            $t->unsignedInteger('claim_count')->default(0);
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->enum('status', ['pending', 'posted', 'reversed', 'discarded'])->default('pending')->index();
            $t->unsignedBigInteger('created_by')->nullable();          // staff
            $t->timestamps();
        });

        // Detail rows may be invalid while staged, so the data columns must accept NULL.
        DB::statement('ALTER TABLE claims MODIFY claim_date DATE NULL, MODIFY insurance_id BIGINT UNSIGNED NULL, MODIFY patient_id BIGINT UNSIGNED NULL, MODIFY invoice_no VARCHAR(50) NULL, MODIFY amount DECIMAL(15,2) NULL');
        DB::statement("ALTER TABLE claims MODIFY status ENUM('staged','rejected','posted','reversed') NOT NULL DEFAULT 'posted'");

        Schema::table('claims', function (Blueprint $t) {
            if (! Schema::hasColumn('claims', 'batch_id'))   $t->unsignedBigInteger('batch_id')->nullable()->index();
            if (! Schema::hasColumn('claims', 'row_no'))     $t->unsignedInteger('row_no')->nullable();
            if (! Schema::hasColumn('claims', 'pno'))        $t->string('pno', 30)->nullable()->index();
            if (! Schema::hasColumn('claims', 'pname'))      $t->string('pname', 50)->nullable();
            if (! Schema::hasColumn('claims', 'account_no')) $t->string('account_no', 50)->nullable();
            if (! Schema::hasColumn('claims', 'error'))      $t->string('error')->nullable();
        });

        // ---- move existing data ----
        $control = DB::table('settings')->where('key', 'insurance_control')->value('account_id');
        $revenue = DB::table('settings')->where('key', 'claims_revenue')->value('account_id');
        $no = fn ($id) => 'CB-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);

        DB::statement('UPDATE claims c JOIN patients p ON p.id = c.patient_id SET c.pno = p.pno, c.pname = p.pname WHERE c.pno IS NULL');

        if (Schema::hasTable('claim_import_batches')) {
            foreach (DB::table('claim_import_batches')->orderBy('id')->get() as $b) {
                DB::table('claim_batches')->insert([
                    'id' => $b->id, 'batch_no' => $no($b->id), 'source' => 'excel', 'filename' => $b->filename,
                    'control_account_id' => $control, 'revenue_account_id' => $revenue, 'status' => $b->status,
                    'created_by' => $b->created_by, 'created_at' => $b->created_at, 'updated_at' => $b->updated_at,
                ]);
            }
            if (Schema::hasColumn('claims', 'import_batch_id')) {
                DB::statement('UPDATE claims SET batch_id = import_batch_id WHERE import_batch_id IS NOT NULL');
            }
        }

        // Single entries made before this change: one batch each.
        foreach (DB::table('claims')->whereNull('batch_id')->orderBy('id')->get(['id', 'insurance_id', 'status', 'created_by', 'created_at', 'updated_at']) as $c) {
            $id = DB::table('claim_batches')->insertGetId([
                'source' => 'manual', 'insurance_id' => $c->insurance_id, 'control_account_id' => $control, 'revenue_account_id' => $revenue,
                'status' => $c->status === 'reversed' ? 'reversed' : 'posted', 'created_by' => $c->created_by,
                'created_at' => $c->created_at, 'updated_at' => $c->updated_at,
            ]);
            DB::table('claim_batches')->where('id', $id)->update(['batch_no' => $no($id)]);
            DB::table('claims')->where('id', $c->id)->update(['batch_id' => $id]);
        }

        // Uploads still waiting for review keep their rows.
        if (Schema::hasTable('claim_import_rows') && Schema::hasTable('claim_import_batches')) {
            foreach (DB::table('claim_import_batches')->where('status', 'pending')->pluck('id') as $bid) {
                DB::table('claim_import_rows')->where('batch_id', $bid)->orderBy('id')->chunk(500, function ($rows) use ($bid) {
                    DB::table('claims')->insert($rows->map(fn ($r) => [
                        'batch_id' => $bid, 'row_no' => $r->row_no, 'claim_date' => $r->claim_date, 'insurance_id' => $r->insurance_id,
                        'pno' => $r->pno, 'pname' => $r->pname, 'invoice_no' => $r->invoice_no, 'service' => $r->service,
                        'account_no' => $r->account_no ?? null, 'amount' => $r->amount, 'error' => $r->error,
                        'status' => $r->error === null ? 'staged' : 'rejected', 'created_at' => now(), 'updated_at' => now(),
                    ])->all());
                });
            }
        }

        DB::statement("UPDATE claim_batches b SET
            b.claim_count  = (SELECT COUNT(*) FROM claims c WHERE c.batch_id = b.id AND c.status IN ('staged','posted','reversed')),
            b.total_amount = (SELECT COALESCE(SUM(c.amount),0) FROM claims c WHERE c.batch_id = b.id AND c.status IN ('staged','posted','reversed'))");

        Schema::dropIfExists('claim_import_rows');
        Schema::dropIfExists('claim_import_batches');
        if (Schema::hasColumn('claims', 'import_batch_id')) {
            Schema::table('claims', fn (Blueprint $t) => $t->dropColumn('import_batch_id'));
        }
    }

    public function down(): void
    {
        throw new RuntimeException('This migration moves data between tables and cannot be rolled back. Restore from your backup instead.');
    }
};
