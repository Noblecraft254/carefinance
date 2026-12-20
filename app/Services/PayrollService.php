<?php

namespace App\Services;

use App\Models\Cashbook;
use App\Models\Employee;
use App\Models\Journal;
use App\Models\PayItem;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\Setting;
use App\Models\StaffLoan;
use App\Support\PayrollRates;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Payroll life cycle (a run is a payroll month):
 *   generate  -> draft run with a payslip for every employee in service that month (editable: adjustments, recalculate)
 *   close     -> (approve) posts ONE journal and opens the next month as a new draft: Dr salary and allowance expense and employer costs,
 *                Cr net salaries payable, PAYE, NSSF, SHIF, housing levy, other deductions, staff loans
 *   pay       -> Dr net salaries payable, Cr cashbook (bank / M-Pesa / cash), marks payslips paid
 *   remit     -> Dr statutory payable, Cr cashbook, when PAYE, NSSF, SHIF, levies are paid over
 */
class PayrollService
{
    public function __construct(private PostingService $posting, private PayrollCalculator $calc) {}

    /* ------------------------------------------------------------------ runs */

    public function generate(string $period): PayrollRun
    {
        $p = Carbon::parse($period)->startOfMonth();
        if (PayrollRun::whereDate('period', $p)->where('status', '!=', 'reversed')->exists()) {
            throw new InvalidArgumentException('A payroll run already exists for '.$p->format('F Y').'. Reverse or cancel it first.');
        }

        return DB::transaction(function () use ($p) {
            $run = PayrollRun::create(['run_no' => 'TMP-'.uniqid(), 'period' => $p->toDateString(), 'prepared_by' => auth()->id()]);
            $run->update(['run_no' => 'PR-'.str_pad((string) $run->id, 5, '0', STR_PAD_LEFT)]);
            $this->build($run);

            return $run->refresh();
        });
    }

    /** (Re)builds every payslip of a draft run from the employee records, recurring items, adjustments and loans. */
    public function build(PayrollRun $run): void
    {
        if ($run->status !== 'draft') throw new InvalidArgumentException('Only a draft run can be recalculated.');

        DB::transaction(function () use ($run) {
            $start = Carbon::parse($run->period)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $days = $start->daysInMonth;
            $rates = new PayrollRates($end->toDateString());

            $ids = DB::table('payslips')->where('run_id', $run->id)->pluck('id');
            DB::table('payslip_lines')->whereIn('payslip_id', $ids)->delete();
            DB::table('payslips')->where('run_id', $run->id)->delete();

            $employees = Employee::where('is_active', true)
                ->where(fn ($q) => $q->whereNull('date_joined')->orWhereDate('date_joined', '<=', $end))
                ->where(fn ($q) => $q->whereNull('date_left')->orWhereDate('date_left', '>=', $start))
                ->orderBy('staff_no')->get();

            foreach ($employees as $e) {
                $from = $e->date_joined && $e->date_joined->gt($start) ? $e->date_joined->copy() : $start->copy();
                $to = $e->date_left && $e->date_left->lt($end) ? $e->date_left->copy() : $end->copy();
                $worked = (int) round($from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay())) + 1;
                $note = null;
                $basic = (float) $e->basic_salary;
                if ($worked < $days) {
                    $basic = round($basic * $worked / $days, 2);
                    $note = "Pro-rated: {$worked} of {$days} days";
                }

                $lines = [['kind' => 'earning', 'pay_item_id' => null, 'loan_id' => null, 'label' => 'Basic salary', 'amount' => $basic, 'taxable' => 1, 'account_id' => null]];

                $items = DB::table('employee_pay_items as ep')->join('pay_items as i', 'i.id', '=', 'ep.pay_item_id')
                    ->where('ep.employee_id', $e->id)->where('ep.is_active', 1)->where('i.is_active', 1)
                    ->select('i.id', 'i.name', 'i.kind', 'i.taxable', 'i.account_id', 'ep.amount')->orderBy('i.kind')->orderBy('i.name')->get();
                foreach ($items as $i) {
                    $lines[] = ['kind' => $i->kind, 'pay_item_id' => $i->id, 'loan_id' => null, 'label' => $i->name, 'amount' => (float) $i->amount, 'taxable' => $i->kind === 'earning' ? (int) $i->taxable : 0, 'account_id' => $i->account_id];
                }
                $adj = DB::table('payroll_adjustments as a')->join('pay_items as i', 'i.id', '=', 'a.pay_item_id')
                    ->where('a.run_id', $run->id)->where('a.employee_id', $e->id)
                    ->select('i.id', 'i.name', 'i.kind', 'i.taxable', 'i.account_id', 'a.amount', 'a.note')->get();
                foreach ($adj as $i) {
                    $lines[] = ['kind' => $i->kind, 'pay_item_id' => $i->id, 'loan_id' => null, 'label' => $i->name.($i->note ? ' ('.$i->note.')' : ' (this month)'), 'amount' => (float) $i->amount, 'taxable' => $i->kind === 'earning' ? (int) $i->taxable : 0, 'account_id' => $i->account_id];
                }
                $loans = StaffLoan::where('employee_id', $e->id)->where('status', 'active')->where('balance', '>', 0)->whereDate('issued_on', '<=', $end)->get();
                foreach ($loans as $l) {
                    $lines[] = ['kind' => 'loan', 'pay_item_id' => null, 'loan_id' => $l->id, 'label' => ucfirst($l->type).' recovery '.$l->loan_no, 'amount' => min((float) $l->installment, (float) $l->balance), 'taxable' => 0, 'account_id' => null];
                }

                $sum = fn (callable $f) => round(array_sum(array_map(fn ($l) => $f($l) ? $l['amount'] : 0, $lines)), 2);
                $taxableExtra = $sum(fn ($l) => $l['kind'] === 'earning' && $l['taxable'] && $l['label'] !== 'Basic salary');
                $nontaxable = $sum(fn ($l) => $l['kind'] === 'earning' && ! $l['taxable']);
                $other = $sum(fn ($l) => $l['kind'] === 'deduction');
                $loanDed = $sum(fn ($l) => $l['kind'] === 'loan');

                $c = $this->calc->compute([
                    'basic' => $basic, 'taxable_extra' => $taxableExtra, 'nontaxable' => $nontaxable, 'other_deductions' => $other, 'loan_deductions' => $loanDed,
                    'payetype' => (int) $e->payetype, 'fixed_rate' => (float) $e->fixed_paye_rate, 'exempt_relief' => $e->exempt_relief, 'shif_relief' => $e->shif_relief,
                    'pays_paye' => $e->pays_paye, 'pays_nssf' => $e->pays_nssf, 'pays_shif' => $e->pays_shif, 'pays_housing' => $e->pays_housing,
                ], $rates);

                if ($c['gross'] <= 0 && $nontaxable <= 0) continue;

                $slipId = DB::table('payslips')->insertGetId([
                    'run_id' => $run->id, 'employee_id' => $e->id, 'staff_no' => $e->staff_no, 'name' => $e->name, 'id_number' => $e->id_number, 'kra_pin' => $e->kra_pin,
                    'nssf_no' => $e->nssf_no, 'sha_no' => $e->sha_no, 'job_title' => $e->job_title, 'department_id' => $e->department_id,
                    'payment_method' => $e->payment_method, 'pay_to' => $e->payTo(), 'note' => $note,
                    'bank_name' => $e->bank_name, 'bank_code' => $e->bank_code, 'branch_code' => $e->branch_code, 'bank_account' => $e->bank_account,
                    'basic' => $basic, 'taxable_earnings' => $taxableExtra, 'nontaxable_earnings' => $nontaxable, 'other_deductions' => $other, 'loan_deductions' => $loanDed,
                ] + $c);
                DB::table('payslip_lines')->insert(array_map(fn ($l) => $l + ['payslip_id' => $slipId], $lines));
            }

            $this->totals($run);
        });
    }

    private function totals(PayrollRun $run): void
    {
        $t = DB::table('payslips')->where('run_id', $run->id)->selectRaw(
            'COUNT(*) n, COALESCE(SUM(gross),0) gross, COALESCE(SUM(nontaxable_earnings),0) nontaxable, COALESCE(SUM(nssf),0) nssf_ee, COALESCE(SUM(er_nssf),0) nssf_er,
             COALESCE(SUM(shif),0) shif, COALESCE(SUM(housing),0) housing_ee, COALESCE(SUM(er_housing),0) housing_er, COALESCE(SUM(paye),0) paye,
             COALESCE(SUM(other_deductions),0) other_deductions, COALESCE(SUM(loan_deductions),0) loan_deductions, COALESCE(SUM(net),0) net')->first();
        $run->update(['employees' => $t->n, 'gross' => $t->gross, 'nontaxable' => $t->nontaxable, 'nssf_ee' => $t->nssf_ee, 'nssf_er' => $t->nssf_er, 'shif' => $t->shif,
            'housing_ee' => $t->housing_ee, 'housing_er' => $t->housing_er, 'paye' => $t->paye, 'other_deductions' => $t->other_deductions,
            'loan_deductions' => $t->loan_deductions, 'net' => $t->net]);
    }

    public function addAdjustment(PayrollRun $run, int $employeeId, int $itemId, float $amount, ?string $note): void
    {
        if ($run->status !== 'draft') throw new InvalidArgumentException('Adjustments can only be added to a draft run.');
        if ($amount <= 0) throw new InvalidArgumentException('Enter a positive amount.');
        $item = PayItem::findOrFail($itemId);
        DB::table('payroll_adjustments')->insert(['run_id' => $run->id, 'employee_id' => $employeeId, 'pay_item_id' => $item->id, 'amount' => $amount, 'note' => $note, 'created_at' => now(), 'updated_at' => now()]);
        $this->build($run);
    }

    public function removeAdjustment(PayrollRun $run, int $adjustmentId): void
    {
        if ($run->status !== 'draft') throw new InvalidArgumentException('Adjustments can only be changed on a draft run.');
        DB::table('payroll_adjustments')->where('run_id', $run->id)->where('id', $adjustmentId)->delete();
        $this->build($run);
    }

    public function discard(PayrollRun $run): void
    {
        if ($run->status !== 'draft') throw new InvalidArgumentException('Only a draft run can be cancelled. Approved runs are reversed instead.');
        DB::transaction(function () use ($run) {
            $ids = DB::table('payslips')->where('run_id', $run->id)->pluck('id');
            DB::table('payslip_lines')->whereIn('payslip_id', $ids)->delete();
            DB::table('payslips')->where('run_id', $run->id)->delete();
            DB::table('payroll_adjustments')->where('run_id', $run->id)->delete();
            $run->delete();
        });
    }

    /* ------------------------------------------------------------ approval */

    public function approve(PayrollRun $run): Journal
    {
        return DB::transaction(function () use ($run) {
            $run = PayrollRun::lockForUpdate()->findOrFail($run->id);
            if ($run->status !== 'draft') throw new InvalidArgumentException('This month is already closed.');
            if (config('hospital.payroll_separate_approver') && (int) $run->prepared_by === (int) auth()->id()) {
                throw new InvalidArgumentException('The person who prepared the month cannot close it.');
            }
            $slips = Payslip::where('run_id', $run->id)->get();
            if ($slips->isEmpty()) throw new InvalidArgumentException('The run has no payslips.');
            $negative = $slips->filter(fn ($s) => (float) $s->net < 0);
            if ($negative->isNotEmpty()) {
                throw new InvalidArgumentException('Net pay is negative for: '.$negative->map(fn ($s) => $s->staff_no.' '.$s->name)->implode(', ').'. Reduce their deductions or loan instalment, then recalculate.');
            }

            $salaries = Setting::account_id('payroll_salaries_expense');
            $employer = Setting::account_id('payroll_employer_expense');
            $debits = [];
            $add = function (int $acct, $cc, float $amt) use (&$debits) {
                if ($amt <= 0) return;
                $k = $acct.'|'.($cc ?: 0);
                $debits[$k] = ($debits[$k] ?? 0) + $amt;
            };
            $deductionCredits = [];
            $loanTotal = 0.0;
            foreach ($slips as $s) {
                foreach ($s->lines() as $l) {
                    if ($l->kind === 'earning') {
                        $add($l->account_id ?: $salaries, null, (float) $l->amount);
                    } elseif ($l->kind === 'deduction') {
                        if (! $l->account_id) throw new InvalidArgumentException("The deduction '{$l->label}' has no payable account. Set one under Payroll > Allowances and deductions.");
                        $deductionCredits[$l->account_id] = ($deductionCredits[$l->account_id] ?? 0) + (float) $l->amount;
                    } else {
                        $loanTotal += (float) $l->amount;
                    }
                }
                $add($employer, null, round((float) $s->er_nssf + (float) $s->er_housing, 2));
            }

            $text = 'Payroll '.$run->run_no.' '.Carbon::parse($run->period)->format('F Y');
            $lines = [];
            foreach ($debits as $k => $amt) {
                [$acct, $cc] = explode('|', $k);
                $lines[] = ['account_id' => (int) $acct, 'debit' => round($amt, 2), 'description' => $text];
            }
            $credit = function (string $key, float $amt, string $what) use (&$lines, $text) {
                if (round($amt, 2) > 0) $lines[] = ['account_id' => Setting::account_id($key), 'credit' => round($amt, 2), 'description' => $text.': '.$what];
            };
            $credit('payroll_net_payable', (float) $slips->sum('net'), 'net salaries');
            $credit('payroll_paye_payable', (float) $slips->sum('paye'), 'PAYE');
            $credit('payroll_nssf_payable', (float) $slips->sum('nssf') + (float) $slips->sum('er_nssf'), 'NSSF');
            $credit('payroll_shif_payable', (float) $slips->sum('shif'), 'SHIF');
            $credit('payroll_housing_payable', (float) $slips->sum('housing') + (float) $slips->sum('er_housing'), 'housing levy');
            $credit('staff_loans', $loanTotal, 'staff loan recoveries');
            foreach ($deductionCredits as $acct => $amt) {
                $lines[] = ['account_id' => (int) $acct, 'credit' => round($amt, 2), 'description' => $text.': other deductions'];
            }

            $date = Carbon::parse($run->period)->endOfMonth()->toDateString();
            $journal = $this->posting->post($date, $lines, 'payroll', $run->id, $run->run_no, $text);

            foreach ($slips as $s) {
                foreach ($s->lines() as $l) {
                    if ($l->kind !== 'loan') continue;
                    $loan = StaffLoan::lockForUpdate()->find($l->loan_id);
                    if (! $loan) continue;
                    $bal = round((float) $loan->balance - (float) $l->amount, 2);
                    $loan->update(['balance' => max(0, $bal), 'status' => $bal <= 0.004 ? 'cleared' : 'active']);
                }
            }
            $this->totals($run);
            $run->update(['status' => 'approved', 'journal_id' => $journal->id, 'approved_by' => auth()->id(), 'approved_at' => now()]);

            // Closing the month opens the next payroll month (a new draft with every employee in service).
            $next = Carbon::parse($run->period)->startOfMonth()->addMonth();
            if (! PayrollRun::whereDate('period', $next)->where('status', '!=', 'reversed')->exists()) {
                $nextRun = PayrollRun::create(['run_no' => 'TMP-'.uniqid(), 'period' => $next->toDateString(), 'prepared_by' => auth()->id()]);
                $nextRun->update(['run_no' => 'PR-'.str_pad((string) $nextRun->id, 5, '0', STR_PAD_LEFT)]);
                $this->build($nextRun);
            }

            return $journal;
        });
    }

    public function reverse(PayrollRun $run, ?string $reason = null): void
    {
        DB::transaction(function () use ($run, $reason) {
            $run = PayrollRun::lockForUpdate()->findOrFail($run->id);
            if ($run->status !== 'approved') throw new InvalidArgumentException('Only a closed month can be reversed.');
            if (PayrollRun::where('status', 'approved')->whereDate('period', '>', $run->period)->exists()) {
                throw new InvalidArgumentException('A later month has already been closed. Reverse the later months first.');
            }
            if (Payslip::where('run_id', $run->id)->whereNotNull('paid_at')->exists()) {
                throw new InvalidArgumentException('Salaries of this run have been paid. Reverse the payment first.');
            }
            $this->posting->reverse(Journal::findOrFail($run->journal_id), now()->toDateString(), $reason);
            foreach (DB::table('payslip_lines as l')->join('payslips as s', 's.id', '=', 'l.payslip_id')->where('s.run_id', $run->id)->where('l.kind', 'loan')->select('l.loan_id', 'l.amount')->get() as $l) {
                $loan = StaffLoan::lockForUpdate()->find($l->loan_id);
                if ($loan && $loan->status !== 'reversed') $loan->update(['balance' => round((float) $loan->balance + (float) $l->amount, 2), 'status' => 'active']);
            }
            $run->update(['status' => 'reversed']);
        });
    }

    /* -------------------------------------------------------------- payment */

    public function pay(PayrollRun $run, int $cashbookId, string $date, ?array $slipIds = null): Journal
    {
        return DB::transaction(function () use ($run, $cashbookId, $date, $slipIds) {
            $run = PayrollRun::lockForUpdate()->findOrFail($run->id);
            if ($run->status !== 'approved') throw new InvalidArgumentException('The month must be closed before salaries are paid.');
            $slips = Payslip::where('run_id', $run->id)->whereNull('paid_at')->where('net', '>', 0)
                ->when($slipIds, fn ($q) => $q->whereIn('id', $slipIds))->lockForUpdate()->get();
            if ($slips->isEmpty()) throw new InvalidArgumentException('There is nothing left to pay.');
            $cashbook = Cashbook::findOrFail($cashbookId);
            $total = round((float) $slips->sum('net'), 2);
            $text = 'Salaries '.$run->run_no.' '.Carbon::parse($run->period)->format('F Y').' ('.$slips->count().' staff) from '.$cashbook->name;

            $journal = $this->posting->post($date, [
                ['account_id' => Setting::account_id('payroll_net_payable'), 'debit' => $total, 'description' => $text],
                ['account_id' => $cashbook->account_id, 'cashbook_id' => $cashbook->id, 'credit' => $total, 'description' => $text],
            ], 'payroll_pay', $run->id, $run->run_no, $text);
            Payslip::whereIn('id', $slips->pluck('id'))->update(['paid_at' => now(), 'payment_journal_id' => $journal->id]);

            return $journal;
        });
    }

    public function reversePayment(int $journalId, ?string $reason = null): int
    {
        return DB::transaction(function () use ($journalId, $reason) {
            $slips = Payslip::where('payment_journal_id', $journalId)->lockForUpdate()->get();
            if ($slips->isEmpty()) throw new InvalidArgumentException('No payslips were paid by that journal.');
            if ($this->reconciled($journalId)) throw new InvalidArgumentException('This payment has been bank-reconciled. Re-open that reconciliation first.');
            $this->posting->reverse(Journal::findOrFail($journalId), now()->toDateString(), $reason);
            Payslip::whereIn('id', $slips->pluck('id'))->update(['paid_at' => null, 'payment_journal_id' => null]);

            return $slips->count();
        });
    }

    private function reconciled(int $journalId): bool
    {
        return DB::table('bank_reconciliation_items as i')->join('journal_lines as jl', 'jl.id', '=', 'i.journal_line_id')->where('jl.journal_id', $journalId)->exists();
    }

    /* ---------------------------------------------------- statutory remittance */

    /** liability key => [label, account_id or null] */
    public function liabilities(): array
    {
        $acct = fn (string $k) => Setting::where('key', $k)->value('account_id');
        $out = [
            'paye' => ['PAYE (KRA)', $acct('payroll_paye_payable')], 'nssf' => ['NSSF', $acct('payroll_nssf_payable')], 'shif' => ['SHIF (SHA)', $acct('payroll_shif_payable')],
            'housing' => ['Affordable Housing Levy', $acct('payroll_housing_payable')]
        ];
        foreach (PayItem::where('kind', 'deduction')->whereNotNull('account_id')->orderBy('name')->get() as $i) {
            $out['item:'.$i->id] = [$i->name.' (deduction)', $i->account_id];
        }

        return $out;
    }

    public function outstanding(?int $accountId): float
    {
        if (! $accountId) return 0.0;

        return round((float) DB::table('journal_lines')->where('account_id', $accountId)->selectRaw('COALESCE(SUM(credit - debit),0) b')->value('b'), 2);
    }

    public function remit(array $d): int
    {
        $options = $this->liabilities();
        $opt = $options[$d['liability']] ?? throw new InvalidArgumentException('Unknown liability.');
        if (! $opt[1]) throw new InvalidArgumentException("Map the payable account for {$opt[0]} under Setup > Control accounts first.");
        $cashbook = Cashbook::findOrFail($d['cashbook_id']);

        return DB::transaction(function () use ($d, $opt, $cashbook) {
            $id = DB::table('payroll_remittances')->insertGetId([
                'remit_no' => 'TMP-'.uniqid(), 'remit_date' => $d['remit_date'], 'liability' => $d['liability'], 'label' => $opt[0], 'amount' => $d['amount'],
                'cashbook_id' => $cashbook->id, 'account_id' => $opt[1], 'reference' => $d['reference'] ?? null, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $no = 'RM-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
            $text = 'Remittance of '.$opt[0].' from '.$cashbook->name.(($d['reference'] ?? null) ? ' ref '.$d['reference'] : '');
            $journal = $this->posting->post($d['remit_date'], [
                ['account_id' => $opt[1], 'debit' => $d['amount'], 'description' => $text],
                ['account_id' => $cashbook->account_id, 'cashbook_id' => $cashbook->id, 'credit' => $d['amount'], 'description' => $text],
            ], 'payroll_remit', $id, $d['reference'] ?? $no, $text);
            DB::table('payroll_remittances')->where('id', $id)->update(['remit_no' => $no, 'journal_id' => $journal->id]);

            return $id;
        });
    }

    public function reverseRemit(int $id, ?string $reason = null): void
    {
        DB::transaction(function () use ($id, $reason) {
            $r = DB::table('payroll_remittances')->lockForUpdate()->find($id);
            if (! $r || $r->status !== 'posted') throw new InvalidArgumentException('This remittance is already reversed.');
            if ($this->reconciled($r->journal_id)) throw new InvalidArgumentException('This payment has been bank-reconciled. Re-open that reconciliation first.');
            $this->posting->reverse(Journal::findOrFail($r->journal_id), now()->toDateString(), $reason);
            DB::table('payroll_remittances')->where('id', $id)->update(['status' => 'reversed', 'updated_at' => now()]);
        });
    }

    /* ------------------------------------------------------- loans / advances */

    /** $d['opening'] = true records a loan that already exists (its balance is in the GL via Opening balances): nothing is posted. */
    public function issueLoan(array $d): StaffLoan
    {
        $employee = Employee::findOrFail($d['employee_id']);
        if ($d['installment'] > $d['amount']) throw new InvalidArgumentException('The monthly instalment cannot exceed the amount.');
        if (! empty($d['opening'])) {
            return DB::transaction(function () use ($d, $employee) {
                $loan = StaffLoan::create([
                    'loan_no' => 'TMP-'.uniqid(), 'employee_id' => $employee->id, 'type' => $d['type'], 'issued_on' => $d['issued_on'], 'principal' => $d['amount'],
                    'installment' => $d['installment'], 'balance' => $d['amount'], 'notes' => trim('Opening balance. '.($d['notes'] ?? '')), 'created_by' => auth()->id(),
                ]);
                $loan->update(['loan_no' => 'LN-'.str_pad((string) $loan->id, 6, '0', STR_PAD_LEFT)]);

                return $loan;
            });
        }
        $cashbook = Cashbook::findOrFail($d['cashbook_id']);

        return DB::transaction(function () use ($d, $cashbook, $employee) {
            $loan = StaffLoan::create([
                'loan_no' => 'TMP-'.uniqid(), 'employee_id' => $employee->id, 'type' => $d['type'], 'issued_on' => $d['issued_on'], 'principal' => $d['amount'],
                'installment' => $d['installment'], 'balance' => $d['amount'], 'cashbook_id' => $cashbook->id, 'notes' => $d['notes'] ?? null, 'created_by' => auth()->id(),
            ]);
            $loan->update(['loan_no' => 'LN-'.str_pad((string) $loan->id, 6, '0', STR_PAD_LEFT)]);
            $text = ucfirst($d['type']).' to '.$employee->name.' ('.$employee->staff_no.') from '.$cashbook->name;
            $journal = $this->posting->post($d['issued_on'], [
                ['account_id' => Setting::account_id('staff_loans'), 'debit' => $d['amount'], 'description' => $text],
                ['account_id' => $cashbook->account_id, 'cashbook_id' => $cashbook->id, 'credit' => $d['amount'], 'description' => $text],
            ], 'staff_loan', $loan->id, $loan->loan_no, $text);
            $loan->update(['journal_id' => $journal->id]);

            return $loan;
        });
    }

    public function reverseLoan(StaffLoan $loan, ?string $reason = null): void
    {
        DB::transaction(function () use ($loan, $reason) {
            $l = StaffLoan::lockForUpdate()->findOrFail($loan->id);
            if ($l->status === 'reversed') throw new InvalidArgumentException('Already reversed.');
            if (round((float) $l->balance, 2) !== round((float) $l->principal, 2)) throw new InvalidArgumentException('Repayments have been deducted from this loan, so it cannot be reversed.');
            if ($l->journal_id) {
                if ($this->reconciled($l->journal_id)) throw new InvalidArgumentException('This payment has been bank-reconciled. Re-open that reconciliation first.');
                $this->posting->reverse(Journal::findOrFail($l->journal_id), now()->toDateString(), $reason);
            }
            $l->update(['status' => 'reversed']);
        });
    }
}
