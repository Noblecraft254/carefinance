<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Cashbook;
use App\Models\CostCenter;
use App\Models\Journal;
use App\Models\Payee;
use App\Models\PettyCashVoucher;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Petty cash lifecycle:
 *   requested (cash issued, no GL entry)
 *   -> receipts_submitted (receipts and cost centres captured, awaiting verification)
 *   -> verified (ticked; this is when the entry posts to the GL)
 */
class PettyCashService
{
    public function __construct(private PostingService $posting) {}

    private function checkCashbook(array $d): void
    {
        $cashbook = Cashbook::findOrFail($d['cashbook_id']);
        $expected = $d['payment_type'] === 'mpesa' ? 'mpesa' : 'petty_cash';
        if ($cashbook->type !== $expected) {
            throw new InvalidArgumentException($d['payment_type'] === 'mpesa'
                ? 'M-Pesa payments must come from an M-Pesa cashbook.'
                : 'Cash payments must come from a petty cash cashbook.');
        }
    }

    public function requisition(array $d): PettyCashVoucher
    {
        $this->checkCashbook($d);

        return DB::transaction(function () use ($d) {
            $v = PettyCashVoucher::create([
                'pcv_no' => 'TMP-'.uniqid(), 'pcv_date' => $d['pcv_date'], 'payment_type' => $d['payment_type'],
                'cashbook_id' => $d['cashbook_id'], 'payee_id' => $d['payee_id'], 'supplier_id' => $d['supplier_id'] ?? null,
                'amount' => $d['amount'], 'lpo_no' => $d['lpo_no'] ?? null, 'purpose' => $d['purpose'] ?? null,
                'created_by' => auth()->id(),
            ]);
            $v->update(['pcv_no' => 'PCV-'.str_pad($v->id, 6, '0', STR_PAD_LEFT)]);

            return $v;
        });
    }

    public function updateRequisition(PettyCashVoucher $v, array $d): void
    {
        if ($v->status !== 'requested') {
            throw new InvalidArgumentException('Only vouchers still awaiting receipts can be edited.');
        }
        $this->checkCashbook($d);
        $v->update(array_intersect_key($d, array_flip(['pcv_date', 'payment_type', 'cashbook_id', 'payee_id', 'supplier_id', 'amount', 'lpo_no', 'purpose'])));
    }

    /** Capture the receipts and the cost centre split. Moves the voucher to the checking stage. */
    public function submitReceipts(PettyCashVoucher $voucher, array $receipts, array $allocations, bool $reimbursePaid): void
    {
        DB::transaction(function () use ($voucher, $receipts, $allocations, $reimbursePaid) {
            $v = PettyCashVoucher::lockForUpdate()->findOrFail($voucher->id);
            if (! $v->isEditable()) {
                throw new InvalidArgumentException('This voucher can no longer be changed.');
            }

            $receipts = array_values(array_filter($receipts, fn ($r) => filled($r['receipt_ref'] ?? null) || (float) ($r['amount'] ?? 0) > 0));
            if (! $receipts) {
                throw new InvalidArgumentException('Add at least one receipt. If nothing was spent, cancel the voucher instead.');
            }
            foreach ($receipts as $r) {
                if (! filled($r['receipt_ref'] ?? null)) throw new InvalidArgumentException('Every receipt needs a reference number.');
                if ((float) ($r['amount'] ?? 0) <= 0) throw new InvalidArgumentException('Receipt '.$r['receipt_ref'].' needs an amount above zero.');
            }
            $total = round(array_sum(array_map(fn ($r) => (float) $r['amount'], $receipts)), 2);

            $allocations = array_values(array_filter($allocations, fn ($a) => (float) ($a['amount'] ?? 0) > 0));
            if (! $allocations) {
                throw new InvalidArgumentException('Allocate the receipts to at least one cost centre.');
            }
            $centres = CostCenter::whereIn('id', array_column($allocations, 'cost_center_id'))->get()->keyBy('id');
            foreach ($allocations as &$a) {
                $centre = $centres->get((int) ($a['cost_center_id'] ?? 0)) ?? throw new InvalidArgumentException('Choose a cost centre on every allocation line.');
                $a['account_id'] = ($a['account_id'] ?? null) ?: $centre->expense_account_id;
                if (! $a['account_id'] || ! Account::whereKey($a['account_id'])->exists()) {
                    throw new InvalidArgumentException("Choose an expense account for cost centre {$centre->name}.");
                }
            }
            unset($a);

            $allocated = round(array_sum(array_map(fn ($a) => (float) $a['amount'], $allocations)), 2);
            if (abs($allocated - $total) > 0.004) {
                throw new InvalidArgumentException(sprintf('Cost centre allocation %s must equal the receipts total %s.', number_format($allocated, 2), number_format($total, 2)));
            }

            $v->receipts()->delete();
            $v->allocations()->delete();
            foreach ($receipts as $r) {
                $v->receipts()->create([
                    'receipt_ref' => $r['receipt_ref'], 'receipt_date' => ($r['receipt_date'] ?? null) ?: null,
                    'description' => $r['description'] ?? null, 'amount' => round((float) $r['amount'], 2),
                    'etr_receipt' => ! empty($r['etr_receipt']), 'etims_scanned' => ! empty($r['etims_scanned']),
                ]);
            }
            foreach ($allocations as $a) {
                $v->allocations()->create([
                    'cost_center_id' => (int) $a['cost_center_id'], 'account_id' => $a['account_id'],
                    'amount' => round((float) $a['amount'], 2), 'description' => $a['description'] ?? null,
                ]);
            }

            $issued = (float) $v->amount;
            $v->update([
                'status' => 'receipts_submitted', 'receipts_total' => $total,
                'refund_amount' => max(round($issued - $total, 2), 0),
                'reimbursement_amount' => max(round($total - $issued, 2), 0),
                'reimbursement_paid' => $reimbursePaid,
                'receipts_submitted_at' => now(),
            ]);
        });
    }

    /**
     * The final tick. Posts: Dr expense per cost centre (receipts total), Cr the cashbook account.
     * If the payee spent their own money and it is not paid now, that part is credited to the reimbursement payable instead.
     */
    public function verify(PettyCashVoucher $voucher): void
    {
        DB::transaction(function () use ($voucher) {
            $v = PettyCashVoucher::lockForUpdate()->with(['allocations', 'cashbook'])->findOrFail($voucher->id);
            if ($v->status !== 'receipts_submitted') {
                throw new InvalidArgumentException("{$v->pcv_no} is not awaiting verification.");
            }

            $payee = Payee::find($v->payee_id);
            $text = mb_substr("{$v->pcv_no} - ".($payee->name ?? 'payee').($v->purpose ? ': '.$v->purpose : ''), 0, 191);

            $lines = [];
            foreach ($v->allocations as $a) {
                $lines[] = ['account_id' => $a->account_id, 'debit' => $a->amount, 'cost_center_id' => $a->cost_center_id,
                            'payee_id' => $v->payee_id, 'description' => mb_substr($a->description ?: $text, 0, 191)];
            }

            $owed = (! $v->reimbursement_paid) ? (float) $v->reimbursement_amount : 0.0;
            $lines[] = ['account_id' => $v->cashbook->account_id, 'credit' => round((float) $v->receipts_total - $owed, 2),
                        'cashbook_id' => $v->cashbook_id, 'payee_id' => $v->payee_id, 'description' => $text];
            if ($owed > 0) {
                $lines[] = ['account_id' => Setting::account_id('payee_reimbursement'), 'credit' => $owed,
                            'payee_id' => $v->payee_id, 'description' => $text.' (reimbursement due)'];
            }

            $journal = $this->posting->post($v->pcv_date->toDateString(), $lines, 'petty_cash', $v->id, $v->pcv_no, $text);
            $v->update(['status' => 'verified', 'verified_at' => now(), 'verified_by' => auth()->id(), 'journal_id' => $journal->id]);
        });
    }

    public function cancel(PettyCashVoucher $voucher): void
    {
        if (! $voucher->isEditable()) {
            throw new InvalidArgumentException('Only vouchers that are not yet verified can be cancelled.');
        }
        $voucher->update(['status' => 'cancelled']);
    }

    public function reverse(PettyCashVoucher $voucher, ?string $reason = null): void
    {
        DB::transaction(function () use ($voucher, $reason) {
            $v = PettyCashVoucher::lockForUpdate()->findOrFail($voucher->id);
            if ($v->status !== 'verified') {
                throw new InvalidArgumentException('Only verified vouchers can be reversed.');
            }
            $this->posting->reverse(Journal::findOrFail($v->journal_id), now()->toDateString(), $reason);
            $v->update(['status' => 'reversed']);
        });
    }
}
