<?php
namespace App\Console\Commands;
use App\Models\{CreditNote, Invoice, Journal, Receipt, Supplier};
use App\Services\Ledger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RebuildLedger extends Command {
    protected $signature = 'ledger:rebuild {--opening-date= : Y-m-d date used when converting legacy supplier opening balances}';
    protected $description = 'Convert legacy opening balances to invoices and (re)post every document to the general ledger';

    public function handle(): int {
        $legacy = Supplier::where('opening_balance', '!=', 0)->get();
        if ($legacy->isNotEmpty() && !$this->option('opening-date')) {
            $this->error($legacy->count() . ' supplier(s) still carry an opening balance. Re-run with --opening-date=YYYY-MM-DD');
            return self::FAILURE;
        }
        DB::transaction(function () use ($legacy) {
            foreach ($legacy as $s) {
                $amount = (float) $s->opening_balance;
                $s->update(['opening_balance' => 0]);
                Ledger::captureOpening($s, $amount, $this->option('opening-date'));
            }
            Journal::where('source_type', '!=', 'manual')->get()->each->delete();   // manual journals are kept

            Invoice::with('items')->orderBy('id')->chunkById(200, function ($rows) {
                foreach ($rows as $i) {
                    Ledger::postInvoice($i);
                    if ($i->reversed_at) Ledger::reverse('invoice', $i->id, $i->reversed_at->toDateString(), $i->reversal_reason ?? '');
                }
            });
            Receipt::orderBy('id')->chunkById(200, function ($rows) {
                foreach ($rows as $r) {
                    Ledger::postReceipt($r);
                    if ($r->reversed_at) Ledger::reverse('receipt', $r->id, $r->reversed_at->toDateString(), $r->reversal_reason ?? '');
                }
            });
            CreditNote::orderBy('id')->chunkById(200, function ($rows) {
                foreach ($rows as $c) {
                    Ledger::postCreditNote($c);
                    if ($c->reversed_at) Ledger::reverse('credit_note', $c->id, $c->reversed_at->toDateString(), $c->reversal_reason ?? '');
                }
            });
        });
        $this->info('Ledger rebuilt: ' . Journal::count() . ' journals.');
        return self::SUCCESS;
    }
}
