<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Cashbook;
use App\Models\CostCenter;
use App\Models\Payee;
use App\Models\PettyCashVoucher;
use App\Services\PettyCashService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Imports the old petty cash vouchers (tables pcv and pcv_details) into the new voucher tables.
 *
 *   php artisan hospital:import-petty-cash            check only, writes the mapping files and exceptions.csv
 *   php artisan hospital:import-petty-cash --commit   import for real
 *
 * Old status 1 -> verified and posted to the GL on the voucher date. Old status 0 -> awaiting receipts, or awaiting
 * verification when details exist. Vouchers with suspect figures are imported as awaiting verification so they can be
 * corrected on screen before they post.
 */
class ImportLegacyPettyCash extends Command
{
    protected $signature = 'hospital:import-petty-cash {--commit : Write to the database} {--dir= : Folder for mapping files and reports}
        {--cash-cashbook= : Petty cash cashbook id} {--mpesa-cashbook= : M-Pesa cashbook id}
        {--skip=PC000002,PC000003,PC000004,PC000005,PC000006 : Old voucher numbers to leave out (test entries). Pass --skip= to skip none}';
    protected $description = 'Import old petty cash vouchers (pcv, pcv_details) into the new petty cash module';

    private string $dir;
    private array $exceptions = [];

    public function handle(PettyCashService $service): int
    {
        foreach (['pcv', 'pcv_details'] as $t) {
            if (! Schema::hasTable($t)) {
                $this->error("Table {$t} not found. Run database/legacy/pcv_tables.sql, then import your old dump first.");
                return self::FAILURE;
            }
        }
        $commit = (bool) $this->option('commit');
        $this->dir = $this->option('dir') ?: storage_path('app/pcv-import');
        if (! is_dir($this->dir)) mkdir($this->dir, 0775, true);

        $cash = $this->cashbook('cash-cashbook', 'petty_cash');
        $mpesa = $this->cashbook('mpesa-cashbook', 'mpesa');
        if (! $cash || ! $mpesa) {
            $this->error('Need a petty cash cashbook (type petty_cash) and an M-Pesa cashbook (type mpesa). Found: '.($cash ? 'petty cash OK' : 'no petty cash').', '.($mpesa ? 'M-Pesa OK' : 'no M-Pesa').'.');
            $this->table(['id', 'name', 'type', 'is_active'], Cashbook::orderBy('id')->get(['id', 'name', 'type', 'is_active'])->map(fn ($c) => [$c->id, $c->name, $c->type, var_export($c->is_active, true)])->all());
            $this->line('The type must be exactly petty_cash or mpesa. Fix it under Banking, or run: UPDATE cashbooks SET type = \'mpesa\', is_active = 1 WHERE id = <id>;  Or pass --cash-cashbook=ID --mpesa-cashbook=ID.');
            return self::FAILURE;
        }

        $skip = array_filter(array_map('trim', explode(',', (string) $this->option('skip'))));
        $vouchers = DB::table('pcv')->orderBy('pno')->get();
        $details = DB::table('pcv_details')->orderBy('id')->get()->groupBy('epno');

        $expenseMap = $this->expenseMap($details);
        $supplierMap = $this->supplierMap($vouchers);

        // ---- plan every voucher ----
        $plan = [];
        $already = 0;
        $skipped = 0;
        foreach ($vouchers as $o) {
            if (in_array($o->pno, $skip, true)) { $skipped++; continue; }
            if (PettyCashVoucher::where('pcv_no', $o->pno)->exists()) { $already++; continue; }
            $plan[] = $this->plan($o, $details->get($o->pno, collect()), $expenseMap, $supplierMap);
        }

        $unmapped = collect($expenseMap)->filter(fn ($m) => ! $m['account_code'] || ! Account::where('code', $m['account_code'])->exists());
        $this->report($plan, $skipped, $already, $unmapped, $supplierMap);
        $this->writeExceptions();

        if (! $commit) {
            $this->warn('Check only. Nothing was written. Fill in the mapping files, then run again with --commit.');
            return self::SUCCESS;
        }
        if ($unmapped->isNotEmpty()) {
            $this->error('Fill in every account_code in expense-map.csv (codes must exist in your chart of accounts) before using --commit.');
            return self::FAILURE;
        }

        // ---- import ----
        $payees = Payee::all()->keyBy(fn ($p) => $this->key($p->name));
        $centres = CostCenter::all()->keyBy(fn ($c) => $this->key($c->name));
        $accounts = Account::pluck('id', 'code');
        $done = 0;
        $failed = [];

        foreach ($plan as $p) {
            try {
                DB::transaction(function () use ($p, $service, $cash, $mpesa, &$payees, &$centres, $accounts, $expenseMap) {
                    $payeeKey = $this->key($p['payee']);
                    $payee = $payees[$payeeKey] ?? ($payees[$payeeKey] = Payee::create(['name' => $p['payee'], 'is_active' => true]));
                    $cashbook = $p['type'] === 'mpesa' ? $mpesa : $cash;

                    $v = $service->requisition([
                        'pcv_date' => $p['date'], 'payment_type' => $p['type'], 'cashbook_id' => $cashbook->id, 'payee_id' => $payee->id,
                        'supplier_id' => $p['supplier_id'], 'amount' => $p['amount'], 'lpo_no' => $p['lpo'], 'purpose' => $p['purpose'],
                    ]);

                    if ($p['stage'] !== 'requested') {
                        $allocs = [];
                        foreach ($p['lines'] as $l) {
                            $m = $expenseMap[$l['key']];
                            $ck = $this->key($m['cost_center']);
                            $centre = $centres[$ck] ?? ($centres[$ck] = $this->newCentre($m['cost_center'], $accounts[$m['account_code']]));
                            $allocs[] = ['cost_center_id' => $centre->id, 'account_id' => $accounts[$m['account_code']], 'amount' => $l['amount'], 'description' => $l['remarks']];
                        }
                        $service->submitReceipts($v, $p['receipts'], $allocs, true);
                        if ($p['stage'] === 'verified') {
                            $service->verify($v);
                        }
                    }

                    $v->update([
                        'pcv_no' => $p['pno'], 'prepared_by_name' => $p['prepared_by'], 'approved_by_name' => $p['stage'] === 'verified' ? $p['approved_by'] : null,
                        'created_at' => $p['captured'], 'receipts_submitted_at' => $p['stage'] === 'requested' ? null : $p['captured'],
                        'verified_at' => $p['stage'] === 'verified' ? $p['captured'] : null,
                    ]);
                });
                $done++;
            } catch (Throwable $e) {
                $failed[] = $p['pno'];
                $this->exceptions[] = [$p['pno'], 'NOT IMPORTED', $e->getMessage()];
            }
        }
        $this->writeExceptions();

        $this->info("Imported {$done} of ".count($plan).' vouchers.');
        if ($failed) {
            $this->error('Not imported: '.implode(', ', $failed).'. See exceptions.csv. Fix the cause and run again: finished vouchers are skipped.');
            return self::FAILURE;
        }
        return self::SUCCESS;
    }

    // ---- planning ----------------------------------------------------------

    private function plan(object $o, $lines, array $expenseMap, array $supplierMap): array
    {
        $pno = $o->pno;
        $fee = round((float) $lines->filter(fn ($l) => $this->key($l->expcode) === 'mpesa charges')->sum('allocate'), 2);
        $total = round((float) $lines->sum('allocate'), 2);
        $amount = round((float) $o->amount, 2);
        $feeCol = round((float) $o->fees, 2);

        // M-Pesa charges can only arise on M-Pesa payments, so a voucher carrying them is treated as M-Pesa.
        $type = ($o->paytype === '1' || $fee > 0 || $feeCol > 0) ? 'mpesa' : 'cash';
        if ($o->paytype === '0' && $type === 'mpesa') $this->note($pno, 'Payment type set to M-Pesa', 'Old type was cash but the voucher carries M-Pesa charges.');

        $stage = 'requested';
        if ($lines->isNotEmpty()) $stage = ((int) $o->status === 1) ? 'verified' : 'receipts_submitted';
        elseif ((int) $o->status === 1) { $stage = 'receipts_submitted'; $this->note($pno, 'Approved but has no details', 'Imported as awaiting verification.'); }

        if ($stage === 'verified') {
            if ($fee > $amount * 0.05 || ($feeCol > $amount * 0.05)) {
                $stage = 'receipts_submitted';
                $this->note($pno, 'Held: M-Pesa charges look wrong', "Charges {$fee} (fees column {$feeCol}) against amount {$amount}. Correct the charge on screen, then verify.");
            } elseif (abs($total - $amount) > 0.01 && abs($total - ($amount + $feeCol)) > 0.01) {
                $stage = 'receipts_submitted';
                $this->note($pno, 'Held: details do not add up', "Details total {$total}, voucher amount {$amount}, fees {$feeCol}.");
            }
        }

        // Verified: issued amount is what left the wallet (amount plus charges). Held vouchers keep the original amount so the difference shows.
        $issued = ($stage === 'verified') ? $total : $amount;

        $receipts = [];
        if ($lines->isNotEmpty()) {
            $ref = trim((string) $o->eref) ?: (trim((string) $o->lpo) ?: $pno);
            $main = round($total - $fee, 2);
            if ($main > 0) $receipts[] = ['receipt_ref' => mb_substr($ref, 0, 100), 'receipt_date' => $o->pdate, 'description' => mb_substr((string) $o->remarks, 0, 191),
                                          'amount' => $main, 'etr_receipt' => (bool) $o->etr, 'etims_scanned' => (bool) $o->scanned];
            if ($fee > 0) $receipts[] = ['receipt_ref' => 'MPESA CHARGES', 'receipt_date' => $o->pdate, 'description' => 'Transaction charges', 'amount' => $fee];
        }

        $items = [];
        foreach ($lines as $l) {
            if ((float) $l->allocate <= 0) { $this->note($pno, 'Detail line left out', "{$l->expcode} amount {$l->allocate}"); continue; }
            $items[] = ['key' => $this->key($l->expcode), 'amount' => round((float) $l->allocate, 2), 'remarks' => mb_substr(trim((string) $l->dremarks), 0, 191) ?: null];
        }

        $supplier = trim((string) $o->supplier);
        $sid = $supplier !== '' ? ($supplierMap[$this->key($supplier)]['id'] ?? null) : null;
        $purpose = trim((string) $o->remarks);
        if ($supplier !== '' && ! $sid) $purpose = trim($purpose.' | Supplier: '.$supplier, ' |');

        // Data quality notes
        $words = $this->words((string) $o->amtinwords);
        if ($words !== null && abs($words - $amount) > 0.5) $this->note($pno, 'Amount in words differs', "Amount {$amount}, words say {$words}.");
        if ((float) $o->refund != 0) $this->note($pno, 'Refund column not zero', (string) $o->refund);
        if ($o->eref && DB::table('pcv')->whereRaw('LOWER(eref) = ?', [mb_strtolower(trim($o->eref))])->where('pno', '<>', $pno)->exists()) {
            $this->note($pno, 'Receipt reference used on another voucher', trim($o->eref));
        }

        return [
            'pno' => $pno, 'date' => $o->pdate, 'type' => $type, 'stage' => $stage, 'payee' => $this->tidy($o->payee) ?: 'Unknown',
            'supplier_id' => $sid, 'amount' => $issued, 'lpo' => mb_substr(trim((string) $o->lpo), 0, 50) ?: null, 'purpose' => mb_substr($purpose, 0, 191) ?: null,
            'receipts' => $receipts, 'lines' => $items, 'prepared_by' => trim((string) $o->pstaff) ?: null, 'approved_by' => trim((string) $o->apstaff) ?: null,
            'captured' => $this->date($o->capturedate) ?: ($o->pdate.' 00:00:00'),
        ];
    }

    // ---- mapping files -----------------------------------------------------

    /** expense-map.csv: old expense name -> cost centre name and the expense account code. Pre-filled where a cost centre already exists. */
    private function expenseMap($details): array
    {
        $file = $this->dir.'/expense-map.csv';
        $rows = $this->readCsv($file);
        $map = [];
        foreach ($rows as $r) {
            $map[$this->key($r['expcode'])] = ['expcode' => $r['expcode'], 'cost_center' => trim($r['cost_center']), 'account_code' => trim($r['account_code'])];
        }

        $totals = [];
        foreach ($details->flatten() as $l) {
            $k = $this->key($l->expcode);
            $totals[$k] = ($totals[$k] ?? ['name' => trim((string) $l->expcode), 'n' => 0, 'sum' => 0]);
            $totals[$k]['n']++;
            $totals[$k]['sum'] += (float) $l->allocate;
        }

        $out = [];
        foreach ($totals as $k => $t) {
            if (isset($map[$k]) && $map[$k]['cost_center'] !== '') { $out[$k] = $map[$k]; continue; }
            $existing = $this->findCentre($t['name']);
            $account = $existing ? $this->centreAccount($existing) : null;
            $out[$k] = ['expcode' => $t['name'], 'cost_center' => $existing->name ?? $this->tidy($t['name']), 'account_code' => $account->code ?? ($map[$k]['account_code'] ?? '')];
        }

        if (! is_file($file) || count(array_diff_key($out, $map))) {
            $h = fopen($file, 'w');
            fputcsv($h, ['expcode', 'cost_center', 'account_code', 'uses', 'total']);
            foreach ($out as $k => $m) fputcsv($h, [$m['expcode'], $m['cost_center'], $m['account_code'], $totals[$k]['n'], round($totals[$k]['sum'], 2)]);
            fclose($h);
            $this->line('Wrote '.$file);
        }
        return $out;
    }

    /** supplier-map.csv: old supplier text -> supplier id. Exact matches are pre-filled, near matches suggested. */
    private function supplierMap($vouchers): array
    {
        if (! Schema::hasTable('suppliers')) return [];
        $col = collect(['name', 'supplier_name', 'sname', 'company_name'])->first(fn ($c) => Schema::hasColumn('suppliers', $c));
        if (! $col) return [];

        $file = $this->dir.'/supplier-map.csv';
        $saved = [];
        foreach ($this->readCsv($file) as $r) $saved[$this->key($r['legacy_name'])] = trim($r['supplier_id']);

        $suppliers = DB::table('suppliers')->get(['id', $col])->map(fn ($s) => ['id' => $s->id, 'name' => $s->$col, 'norm' => $this->normSupplier($s->$col)]);
        $uses = [];
        foreach ($vouchers as $o) {
            $n = trim((string) $o->supplier);
            if ($n === '') continue;
            $k = $this->key($n);
            $uses[$k] = $uses[$k] ?? ['name' => $n, 'n' => 0, 'sum' => 0];
            $uses[$k]['n']++;
            $uses[$k]['sum'] += (float) $o->amount;
        }

        $map = [];
        $rows = [];
        foreach ($uses as $k => $u) {
            $norm = $this->normSupplier($u['name']);
            $id = $saved[$k] ?? null;
            $suggest = '';
            if ($id === null || $id === '') {
                $hit = $suppliers->firstWhere('norm', $norm);
                if ($hit) $id = $hit['id'];
                else {
                    $best = $suppliers->sortBy(fn ($s) => levenshtein($norm, $s['norm']))->first();
                    if ($best && levenshtein($norm, $best['norm']) <= 3) $suggest = $best['id'].' = '.$best['name'];
                }
            }
            $map[$k] = ['id' => $id !== null && $id !== '' ? (int) $id : null];
            $rows[] = [$u['name'], $id, $suggest, $u['n'], round($u['sum'], 2)];
        }

        if (! is_file($file)) {
            $h = fopen($file, 'w');
            fputcsv($h, ['legacy_name', 'supplier_id', 'suggestion', 'uses', 'total']);
            foreach ($rows as $r) fputcsv($h, $r);
            fclose($h);
            $this->line('Wrote '.$file);
        }
        return $map;
    }

    // ---- reporting ---------------------------------------------------------

    private function report(array $plan, int $skipped, int $already, $unmapped, array $supplierMap): void
    {
        $this->newLine();
        $rows = collect($plan)->groupBy(fn ($p) => $p['stage'].' / '.$p['type'])->map(fn ($g, $k) => [$k, $g->count(), number_format($g->sum('amount'), 2)])->values()->all();
        $this->table(['Outcome / payment type', 'Vouchers', 'Amount'], $rows);
        $this->line(count($plan).' to import, '.$skipped.' skipped by --skip, '.$already.' already imported.');
        $this->line('Expense names without a valid account code: '.$unmapped->count().($unmapped->isNotEmpty() ? ' ('.$unmapped->pluck('expcode')->take(5)->implode(', ').'...)' : ''));
        $unlinked = collect($plan)->filter(fn ($p) => ! $p['supplier_id'] && str_contains((string) $p['purpose'], '| Supplier:'))->count();
        $this->line($supplierMap ? "Vouchers whose supplier is not matched (kept in the purpose text): {$unlinked}" : 'No suppliers table found: suppliers are kept in the purpose text.');
        $this->line('Payees to create or match: '.collect($plan)->pluck('payee')->map(fn ($n) => $this->key($n))->unique()->count());
    }

    private function note(string $pno, string $issue, string $detail): void
    {
        $this->exceptions[] = [$pno, $issue, $detail];
    }

    private function writeExceptions(): void
    {
        $h = fopen($this->dir.'/exceptions.csv', 'w');
        fputcsv($h, ['voucher', 'issue', 'detail']);
        foreach ($this->exceptions as $e) fputcsv($h, $e);
        fclose($h);
        $this->line(count($this->exceptions).' notes written to '.$this->dir.'/exceptions.csv');
    }

    // ---- helpers -----------------------------------------------------------

    private function cashbook(string $option, string $type): ?Cashbook
    {
        $id = $this->option($option);
        if ($id) return Cashbook::find($id);   // explicit id: use it as given
        return Cashbook::where('type', $type)->where(fn ($q) => $q->where('is_active', true)->orWhereNull('is_active'))->orderBy('id')->first();
    }

    /** Existing cost centre whose name or code matches the old expense name, ignoring case, spaces and punctuation. */
    private function findCentre(string $expcode): ?CostCenter
    {
        static $all = null;
        $all ??= CostCenter::all();
        $n = fn ($v) => preg_replace('/[^a-z0-9]+/', '', mb_strtolower((string) $v));
        $want = $n($expcode);
        if ($want === '') return null;
        return $all->first(fn ($c) => $n($c->name) === $want) ?? $all->first(fn ($c) => $n($c->code ?? '') === $want);
    }

    /** The GL account attached to a cost centre, whichever column your table uses for the link. */
    private function centreAccount(CostCenter $c): ?Account
    {
        foreach (['expense_account_id', 'account_id', 'gl_account_id', 'expense_account', 'ledger_account_id'] as $col) {
            $v = $c->getAttribute($col);
            if ($v && ($a = is_numeric($v) ? Account::find($v) : Account::where('code', $v)->first())) return $a;
        }
        return null;
    }

    private function newCentre(string $name, int $accountId): CostCenter
    {
        $c = CostCenter::create(['code' => 'TMP'.substr(uniqid(), -8), 'name' => $name, 'is_active' => true, 'expense_account_id' => $accountId]);
        $c->update(['code' => 'CC'.str_pad((string) $c->id, 3, '0', STR_PAD_LEFT)]);
        return $c;
    }

    private function key(?string $s): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $s)));
    }

    private function tidy(?string $s): string
    {
        $s = trim(preg_replace('/\s+/', ' ', (string) $s));
        return ($s !== '' && ($s === mb_strtoupper($s) || $s === mb_strtolower($s))) ? mb_convert_case($s, MB_CASE_TITLE) : $s;
    }

    private function normSupplier(?string $s): string
    {
        $s = mb_strtolower(str_replace('&', ' and ', (string) $s));
        $s = preg_replace('/[^a-z0-9 ]+/', ' ', $s);
        $s = preg_replace('/\b(ltd|limited|co|company)\b/', ' ', $s);
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    private function date(?string $s): ?string
    {
        $s = trim((string) $s);
        if ($s === '' || str_starts_with($s, '0000') || ! strtotime($s)) return null;
        return date('Y-m-d H:i:s', strtotime($s));
    }

    private function readCsv(string $file): array
    {
        if (! is_file($file)) return [];
        $h = fopen($file, 'r');
        $head = fgetcsv($h);
        $rows = [];
        while (($r = fgetcsv($h)) !== false) {
            if ($head && count($r) >= 1 && array_filter($r, fn ($v) => $v !== null && $v !== '')) {
                $rows[] = array_combine($head, array_pad(array_slice($r, 0, count($head)), count($head), ''));
            }
        }
        fclose($h);
        return $rows;
    }

    /** "Twenty-One Thousand Eight Hundred And Fifty" -> 21850. Null when the text is not recognised. */
    private function words(string $s): ?float
    {
        $units = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
        $tens = ['twenty' => 20, 'thirty' => 30, 'forty' => 40, 'fifty' => 50, 'sixty' => 60, 'seventy' => 70, 'eighty' => 80, 'ninety' => 90];
        $total = 0;
        $cur = 0;
        foreach (preg_split('/[\s\-]+/', mb_strtolower(trim($s))) as $t) {
            if ($t === '' || $t === 'and') continue;
            if (($i = array_search($t, $units, true)) !== false) $cur += $i;
            elseif (isset($tens[$t])) $cur += $tens[$t];
            elseif ($t === 'hundred') $cur *= 100;
            elseif ($t === 'thousand') { $total += $cur * 1000; $cur = 0; }
            elseif ($t === 'million') { $total += $cur * 1000000; $cur = 0; }
            else return null;
        }
        return (float) ($total + $cur);
    }
}
