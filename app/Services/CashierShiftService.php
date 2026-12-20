<?php

namespace App\Services;

use App\Models\Cashbook;
use App\Models\CashierShift;
use App\Models\Journal;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Level 1: the shift is captured (status open), no GL entry.
 * Level 2: the shift is verified. The net collected per payment method is posted on the shift date:
 *   Dr the cashbook mapped to each method (Cr if refunds exceeded receipts), Cr the cashier revenue account.
 */
class CashierShiftService
{
    public function __construct(private PostingService $posting) {}

    public function nets(CashierShift $s): array
    {
        return [
            'cash' => $s->cash_net, 'mpesa' => $s->mpesa_net, 'card' => round((float) $s->card_received, 2),
            'cheque' => round((float) $s->cheque_received, 2), 'eft' => round((float) $s->eft_received, 2),
        ];
    }

    public function verify(CashierShift $shift): CashierShift
    {
        return DB::transaction(function () use ($shift) {
            $s = CashierShift::lockForUpdate()->with('cashier')->findOrFail($shift->id);
            if ($s->status !== 'open') {
                throw new InvalidArgumentException('Only captured shifts can be verified.');
            }
            if (config('hospital.shift_separate_verifier') && $s->created_by && (int) $s->created_by === (int) auth()->id()) {
                throw new InvalidArgumentException('A different person must verify this shift report.');
            }

            $nets = array_filter($this->nets($s), fn ($v) => abs($v) > 0.004);
            $journalId = null;

            if ($nets) {
                $revenue = Setting::account_id('cashier_revenue');
                $map = DB::table('cashier_shift_cashbooks')->pluck('cashbook_id', 'method');
                $text = mb_substr("Cashier collections {$s->shift_no}: ".optional($s->cashier)->name." ({$s->shift} shift)", 0, 191);

                $lines = [];
                foreach ($nets as $method => $net) {
                    $cbId = $map[$method] ?? throw new InvalidArgumentException('Choose the cashbook that receives '.(CashierShift::METHODS[$method] ?? $method).' under Setup > Shift cashbooks.');
                    $cb = Cashbook::findOrFail($cbId);
                    $lines[] = ['account_id' => $cb->account_id, 'cashbook_id' => $cb->id, 'description' => $text] + ($net > 0 ? ['debit' => $net] : ['credit' => abs($net)]);
                }
                $total = round(array_sum($nets), 2);
                $lines[] = ['account_id' => $revenue, 'description' => $text] + ($total >= 0 ? ['credit' => $total] : ['debit' => abs($total)]);

                $journalId = $this->posting->post($s->shift_date->toDateString(), $lines, 'cashier_shift', $s->id, $s->shift_no, $text)->id;
            }

            $s->update(['status' => 'verified', 'verified_at' => now(), 'verified_by' => auth()->id(), 'journal_id' => $journalId]);

            return $s;
        });
    }

    public function reverse(CashierShift $shift, ?string $reason = null): void
    {
        DB::transaction(function () use ($shift, $reason) {
            $s = CashierShift::lockForUpdate()->findOrFail($shift->id);
            if ($s->status !== 'verified') {
                throw new InvalidArgumentException('Only verified shifts can be reversed.');
            }
            if ($s->journal_id) {
                $cleared = DB::table('bank_reconciliation_items as i')->join('journal_lines as jl', 'jl.id', '=', 'i.journal_line_id')->where('jl.journal_id', $s->journal_id)->exists();
                if ($cleared) {
                    throw new InvalidArgumentException('This shift has been bank-reconciled. Re-open that reconciliation first.');
                }
                $this->posting->reverse(Journal::findOrFail($s->journal_id), now()->toDateString(), $reason);
            }
            $s->update(['status' => 'reversed']);
        });
    }
}
