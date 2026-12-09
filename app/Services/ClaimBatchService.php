<?php

namespace App\Services;

use App\Exceptions\ClaimRowsInvalid;
use App\Models\Claim;
use App\Models\ClaimBatch;
use App\Models\Insurance;
use App\Models\Patient;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Claims are posted in batches (master) with one detail row per claim.
 * Excel uploads are staged first (review, then post). Single entries are validated and posted in one step.
 *
 * Posting: one journal per invoice date in the batch: Dr insurance control per claim (tagged insurer and patient),
 * Cr claims revenue for the day's total. Journal date = invoice date, so period reports stay correct.
 * Row keys: row_no, claim_date, pno, pname, invoice_no, insurance_text (Excel only), service, account_no, amount.
 */
class ClaimBatchService
{
    public function __construct(private PostingService $posting, private ClaimService $claims) {}

    // ---- validation ---------------------------------------------------------

    /** Resolve the insurer and flag every problem row. A row with an error is never posted. */
    public function validateRows(array $rows, ?int $fixedInsuranceId = null): array
    {
        // A code shared by two companies (e.g. DB8396) is ambiguous: such rows must use the company name.
        $byCode = $byName = $ambiguous = [];
        if (! $fixedInsuranceId) {
            foreach (Insurance::where('status', 1)->get(['id', 'icode', 'iname']) as $i) {
                if ($i->icode) {
                    $c = mb_strtolower($i->icode);
                    if (isset($byCode[$c])) $ambiguous[$c] = true;
                    $byCode[$c] = $i->id;
                }
                if ($i->iname) $byName[mb_strtolower($i->iname)] = $i->id;
            }
        }

        $pnos = array_values(array_unique(array_filter(array_column($rows, 'pno'))));
        $knownPatients = Patient::whereIn('pno', $pnos)->pluck('pname', 'pno')->all();

        $existing = [];
        $invoices = array_values(array_unique(array_filter(array_column($rows, 'invoice_no'))));
        foreach (array_chunk($invoices, 1000) as $chunk) {
            foreach (Claim::where('status', 'posted')->whereIn('invoice_no', $chunk)->get(['insurance_id', 'invoice_no']) as $c) {
                $existing[$c->insurance_id.'|'.mb_strtolower($c->invoice_no)] = true;
            }
        }

        $seen = [];
        foreach ($rows as &$r) {
            $errors = [];
            $r['insurance_text'] = $r['insurance_text'] ?? null;
            if ($fixedInsuranceId) {
                $r['insurance_id'] = $fixedInsuranceId;
            } else {
                $key = mb_strtolower((string) $r['insurance_text']);
                $r['insurance_id'] = isset($ambiguous[$key]) ? ($byName[$key] ?? null) : ($byCode[$key] ?? $byName[$key] ?? null);
                if (! $r['insurance_text']) $errors[] = 'insurance company missing';
                elseif (isset($ambiguous[$key]) && ! $r['insurance_id']) $errors[] = 'insurance code is shared by more than one company, use the company name';
                elseif (! $r['insurance_id']) $errors[] = 'insurance company not found';
            }

            if (! $r['claim_date']) $errors[] = 'invoice date missing or not a valid date';
            if (! $r['pno']) $errors[] = 'patient number missing';
            elseif (! isset($knownPatients[$r['pno']]) && ! $r['pname']) $errors[] = 'new patient needs a name';
            if (! $r['invoice_no']) $errors[] = 'invoice_no missing';
            if ($r['amount'] === null || $r['amount'] <= 0) $errors[] = 'amount must be a number above zero';

            if ($r['insurance_id'] && $r['invoice_no']) {
                $dup = $r['insurance_id'].'|'.mb_strtolower($r['invoice_no']);
                if (isset($existing[$dup])) $errors[] = 'invoice already claimed for this insurer';
                elseif (isset($seen[$dup])) $errors[] = 'duplicate of row '.$seen[$dup].' in this entry';
                else $seen[$dup] = $r['row_no'];
            }

            $r['error'] = $errors ? implode('; ', $errors) : null;
        }
        unset($r);

        return $rows;
    }

    // ---- creating batches ---------------------------------------------------

    /** Excel upload: validate and keep every row (valid ones staged, problem rows rejected with the reason). Nothing is posted. */
    public function stage(string $source, array $rows, ?string $filename = null): ClaimBatch
    {
        return $this->createBatch($source, $this->validateRows($rows), $filename, null);
    }

    /** Single entry: one insurance company, several rows. Every row must be valid or nothing is saved. */
    public function captureManual(int $insuranceId, array $rows): ClaimBatch
    {
        $clean = [];
        foreach (array_values($rows) as $i => $r) {
            $blank = collect(['pno', 'pname', 'invoice_no', 'service', 'account_no', 'amount'])->every(fn ($k) => trim((string) ($r[$k] ?? '')) === '');
            if ($blank) continue;
            $date = trim((string) ($r['claim_date'] ?? ''));
            $amount = str_replace([',', ' '], '', (string) ($r['amount'] ?? ''));
            $clean[] = [
                'row_no' => $i + 1,
                'claim_date' => $date !== '' && strtotime($date) ? date('Y-m-d', strtotime($date)) : null,
                'pno' => trim((string) ($r['pno'] ?? '')) ?: null, 'pname' => trim((string) ($r['pname'] ?? '')) ?: null,
                'invoice_no' => trim((string) ($r['invoice_no'] ?? '')) ?: null,
                'insurance_text' => null, 'service' => trim((string) ($r['service'] ?? '')) ?: null,
                'account_no' => trim((string) ($r['account_no'] ?? '')) ?: null,
                'amount' => is_numeric($amount) ? round((float) $amount, 2) : null,
            ];
        }
        if (! $clean) {
            throw new InvalidArgumentException('Add at least one claim row.');
        }

        $validated = $this->validateRows($clean, $insuranceId);
        $problems = array_values(array_map(fn ($r) => "Row {$r['row_no']}: {$r['error']}", array_filter($validated, fn ($r) => $r['error'] !== null)));
        if ($problems) {
            throw new ClaimRowsInvalid($problems);
        }

        return DB::transaction(function () use ($validated, $insuranceId) {
            $batch = $this->createBatch('manual', $validated, null, $insuranceId);

            return $this->post($batch);
        });
    }

    private function createBatch(string $source, array $rows, ?string $filename, ?int $insuranceId): ClaimBatch
    {
        return DB::transaction(function () use ($source, $rows, $filename, $insuranceId) {
            $valid = array_filter($rows, fn ($r) => $r['error'] === null);
            $batch = ClaimBatch::create([
                'batch_no' => 'TMP-'.uniqid(), 'source' => $source, 'filename' => $filename, 'insurance_id' => $insuranceId,
                'claim_count' => count($valid), 'total_amount' => round(array_sum(array_column($valid, 'amount')), 2),
                'status' => 'pending', 'created_by' => auth()->id(),
            ]);
            $batch->update(['batch_no' => 'CB-'.str_pad((string) $batch->id, 6, '0', STR_PAD_LEFT)]);

            $now = now();
            foreach (array_chunk($rows, 500) as $chunk) {
                Claim::insert(array_map(fn ($r) => [
                    'batch_id' => $batch->id, 'row_no' => $r['row_no'], 'claim_date' => $r['claim_date'], 'insurance_id' => $r['insurance_id'],
                    'pno' => $r['pno'], 'pname' => $r['pname'], 'invoice_no' => $r['invoice_no'], 'service' => $r['service'],
                    'account_no' => $r['account_no'], 'amount' => $r['amount'], 'status' => $r['error'] === null ? 'staged' : 'rejected',
                    'error' => $r['error'], 'created_by' => auth()->id(), 'created_at' => $now, 'updated_at' => $now,
                ], $chunk));
            }

            return $batch;
        });
    }

    // ---- posting ------------------------------------------------------------

    /** Post every staged claim in the batch. All or nothing. */
    public function post(ClaimBatch $batch): ClaimBatch
    {
        return DB::transaction(function () use ($batch) {
            $b = ClaimBatch::lockForUpdate()->findOrFail($batch->id);
            if ($b->status !== 'pending') {
                throw new InvalidArgumentException('This batch has already been processed.');
            }
            $claims = Claim::where('batch_id', $b->id)->where('status', 'staged')->orderBy('row_no')->orderBy('id')->get();
            if ($claims->isEmpty()) {
                throw new InvalidArgumentException('There are no valid rows to post.');
            }

            $control = Setting::account_id('insurance_control');
            $revenue = Setting::account_id('claims_revenue');

            // Someone may have claimed the same invoice since the upload was checked.
            $taken = [];
            foreach ($claims->pluck('invoice_no')->unique()->chunk(1000) as $chunk) {
                foreach (Claim::where('status', 'posted')->whereIn('invoice_no', $chunk->all())->get(['insurance_id', 'invoice_no']) as $c) {
                    $taken[$c->insurance_id.'|'.mb_strtolower($c->invoice_no)] = true;
                }
            }
            foreach ($claims as $c) {
                if (isset($taken[$c->insurance_id.'|'.mb_strtolower($c->invoice_no)])) {
                    throw new InvalidArgumentException("Invoice {$c->invoice_no} has already been claimed for this insurance company since the upload was checked.");
                }
            }

            $patients = Patient::whereIn('pno', $claims->pluck('pno')->unique()->all())->get()->keyBy('pno');
            foreach ($claims as $c) {
                if (! $patients->has($c->pno)) {
                    $patients[$c->pno] = Patient::create(['pno' => $c->pno, 'pname' => $c->pname]);
                }
            }

            foreach ($claims->groupBy(fn ($c) => $c->claim_date->format('Y-m-d')) as $date => $group) {
                $lines = [];
                $sum = 0.0;
                foreach ($group as $c) {
                    $p = $patients[$c->pno];
                    $lines[] = ['account_id' => $control, 'debit' => (float) $c->amount, 'insurance_company_id' => $c->insurance_id, 'patient_id' => $p->id,
                                'description' => mb_substr('Claim '.$c->invoice_no.' - '.($c->pname ?: $p->pname), 0, 191)];
                    $sum += (float) $c->amount;
                }
                $lines[] = ['account_id' => $revenue, 'credit' => round($sum, 2), 'description' => 'Claims batch '.$b->batch_no];
                $journal = $this->posting->post($date, $lines, 'claim', $b->id, $b->batch_no, 'Claims batch '.$b->batch_no);

                foreach ($group as $c) {
                    Claim::whereKey($c->id)->update(['status' => 'posted', 'patient_id' => $patients[$c->pno]->id,
                        'pname' => $c->pname ?: $patients[$c->pno]->pname, 'journal_id' => $journal->id]);
                }
            }

            $b->update(['status' => 'posted', 'control_account_id' => $control, 'revenue_account_id' => $revenue,
                        'claim_count' => $claims->count(), 'total_amount' => round((float) $claims->sum('amount'), 2)]);

            return $b;
        });
    }

    public function discard(ClaimBatch $batch): void
    {
        if ($batch->status !== 'pending') {
            throw new InvalidArgumentException('Only a batch that has not been posted can be discarded.');
        }
        $batch->update(['status' => 'discarded']);
    }

    // ---- reversing ----------------------------------------------------------

    /** Mirror entry for the given claims, dated today: Dr revenue, Cr insurance control per claim (insurer and patient). */
    private function postReversal(ClaimBatch $b, Collection $claims, ?string $reason): void
    {
        $control = $b->control_account_id ?: Setting::account_id('insurance_control');
        $revenue = $b->revenue_account_id ?: Setting::account_id('claims_revenue');

        $lines = [];
        $sum = 0.0;
        foreach ($claims as $c) {
            $lines[] = ['account_id' => $control, 'credit' => (float) $c->amount, 'insurance_company_id' => $c->insurance_id, 'patient_id' => $c->patient_id,
                        'description' => mb_substr('Reversal of claim '.$c->invoice_no.' - '.$c->pname, 0, 191)];
            $sum += (float) $c->amount;
        }
        $lines[] = ['account_id' => $revenue, 'debit' => round($sum, 2), 'description' => 'Reversal of claims batch '.$b->batch_no];

        $text = mb_substr('Reversal of claims batch '.$b->batch_no.($claims->count() === 1 ? ' (invoice '.$claims->first()->invoice_no.')' : '').($reason ? ': '.$reason : ''), 0, 191);
        $journal = $this->posting->post(now()->toDateString(), $lines, 'claim', $b->id, $b->batch_no, $text);
        $journal->update(['is_reversal' => true, 'reversal_of' => $claims->first()->journal_id]);
    }

    /** Reverse one claim of a posted batch. Blocked while a remittance or discount is applied to it. */
    public function reverseClaim(Claim $claim, ?string $reason = null): void
    {
        DB::transaction(function () use ($claim, $reason) {
            $c = Claim::lockForUpdate()->findOrFail($claim->id);
            if ($c->status !== 'posted') {
                throw new InvalidArgumentException('This claim is not posted, so it cannot be reversed.');
            }
            if ($this->claims->paid($c->id) > 0) {
                throw new InvalidArgumentException('This claim has remittances allocated to it. Reverse those remittances first.');
            }
            if ($this->claims->discounted($c->id) > 0) {
                throw new InvalidArgumentException('This claim has a discount against it. Reverse the discount first.');
            }

            $b = ClaimBatch::lockForUpdate()->findOrFail($c->batch_id);
            $this->postReversal($b, collect([$c]), $reason);
            $c->update(['status' => 'reversed']);
            if (! Claim::where('batch_id', $b->id)->where('status', 'posted')->exists()) {
                $b->update(['status' => 'reversed']);
            }
        });
    }

    /** Reverse every claim still posted in the batch. All or nothing. */
    public function reverseBatch(ClaimBatch $batch, ?string $reason = null): void
    {
        DB::transaction(function () use ($batch, $reason) {
            $b = ClaimBatch::lockForUpdate()->findOrFail($batch->id);
            if ($b->status !== 'posted') {
                throw new InvalidArgumentException('Only a posted batch can be reversed.');
            }

            $blocked = Claim::where('batch_id', $b->id)->where('status', 'posted')->whereRaw(Claim::SETTLED_SQL.' > 0')->orderBy('id')->first();
            if ($blocked) {
                throw new InvalidArgumentException("Invoice {$blocked->invoice_no} has a remittance or discount against it. Reverse that first, or reverse the other claims one by one.");
            }

            $claims = Claim::where('batch_id', $b->id)->where('status', 'posted')->orderBy('id')->get();
            if ($claims->isEmpty()) {
                throw new InvalidArgumentException('There are no posted claims left in this batch.');
            }
            $this->postReversal($b, $claims, $reason);
            Claim::where('batch_id', $b->id)->where('status', 'posted')->update(['status' => 'reversed']);
            $b->update(['status' => 'reversed']);
        });
    }
}
