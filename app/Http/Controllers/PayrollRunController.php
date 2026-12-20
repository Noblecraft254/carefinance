<?php

namespace App\Http\Controllers;

use App\Models\Cashbook;
use App\Models\Employee;
use App\Models\PayItem;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Services\PayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/** A run is one payroll month. It stays open (draft) until the month is closed, which posts it to the GL and opens the next month. */
class PayrollRunController extends Controller
{
    private function guard(callable $f, string $ok)
    {
        try {
            $f();
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('status', $ok);
    }

    public function index()
    {
        $runs = PayrollRun::orderByDesc('period')->orderByDesc('id')->paginate(24);
        $last = PayrollRun::where('status', '!=', 'reversed')->orderByDesc('period')->first();

        return view('payroll.runs.index', ['runs' => $runs, 'suggest' => ($last ? $last->period->copy()->addMonth() : now())->format('Y-m')]);
    }

    public function store(Request $r, PayrollService $svc)
    {
        $d = $r->validate(['period' => 'required|date_format:Y-m']);
        try {
            $run = $svc->generate($d['period'].'-01');
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        return redirect()->route('payroll.runs.show', $run)->with('status', 'Payroll month opened with '.$run->employees.' staff.');
    }

    public function show(PayrollRun $run)
    {
        $slips = Payslip::where('run_id', $run->id)->orderBy('staff_no')->get();
        $payments = $slips->whereNotNull('payment_journal_id')->groupBy('payment_journal_id')->map(fn ($g) => ['n' => $g->count(), 'amount' => $g->sum('net'), 'at' => $g->first()->paid_at]);
        $journalNos = DB::table('journals')->whereIn('id', array_filter(array_merge([$run->journal_id], $payments->keys()->all())))->pluck('journal_no', 'id');

        return view('payroll.runs.show', [
            'run' => $run, 'slips' => $slips, 'payments' => $payments, 'journalNos' => $journalNos,
            'unpaid' => $slips->whereNull('paid_at')->where('net', '>', 0),
            'adjustments' => DB::table('payroll_adjustments as a')->join('pay_items as i', 'i.id', '=', 'a.pay_item_id')->join('employees as e', 'e.id', '=', 'a.employee_id')
                ->where('a.run_id', $run->id)->select('a.id', 'a.amount', 'a.note', 'i.name as item', 'i.kind', 'e.staff_no', 'e.name')->orderBy('e.staff_no')->get(),
            'employees' => Employee::where('is_active', true)->orderBy('staff_no')->get(), 'items' => PayItem::where('is_active', true)->orderBy('kind')->orderBy('name')->get(),
            'cashbooks' => Cashbook::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function recalc(PayrollRun $run, PayrollService $svc)
    {
        return $this->guard(fn () => $svc->build($run), 'Recalculated from the latest staff records, items, rates and loans.');
    }

    public function adjust(Request $r, PayrollRun $run, PayrollService $svc)
    {
        $d = $r->validate(['employee_id' => 'required|exists:employees,id', 'pay_item_id' => 'required|exists:pay_items,id', 'amount' => 'required|numeric|min:0.01', 'note' => 'nullable|string|max:120']);

        return $this->guard(fn () => $svc->addAdjustment($run, (int) $d['employee_id'], (int) $d['pay_item_id'], (float) $d['amount'], $d['note'] ?? null), 'Added for this month only.');
    }

    public function adjustRemove(PayrollRun $run, int $adjustment, PayrollService $svc)
    {
        return $this->guard(fn () => $svc->removeAdjustment($run, $adjustment), 'Removed.');
    }

    /** Close the month: posts to the GL and opens the next month. */
    public function verify(PayrollRun $run, PayrollService $svc)
    {
        try {
            $j = $svc->approve($run);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('status', "{$run->run_no} closed and posted to the GL ({$j->journal_no}). The next payroll month is open.");
    }

    public function reverse(Request $r, PayrollRun $run, PayrollService $svc)
    {
        return $this->guard(fn () => $svc->reverse($run, $r->input('reason')), "{$run->run_no} reversed. Open the month again from the payroll list.");
    }

    public function cancel(PayrollRun $run, PayrollService $svc)
    {
        try {
            $svc->discard($run);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        return redirect()->route('payroll.runs.index')->with('status', 'Draft month removed.');
    }

    public function pay(Request $r, PayrollRun $run, PayrollService $svc)
    {
        $d = $r->validate(['cashbook_id' => 'required|exists:cashbooks,id', 'pay_date' => 'required|date', 'slips' => 'nullable|array', 'slips.*' => 'integer']);
        try {
            $j = $svc->pay($run, (int) $d['cashbook_id'], $d['pay_date'], ! empty($d['slips']) ? array_map('intval', $d['slips']) : null);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('status', "Salaries paid ({$j->journal_no}).");
    }

    public function paymentReverse(Request $r, int $journal, PayrollService $svc)
    {
        try {
            $n = $svc->reversePayment($journal, $r->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('status', "Payment reversed for {$n} staff.");
    }

    public function payslip(PayrollRun $run, Payslip $slip)
    {
        abort_unless($slip->run_id === $run->id, 404);

        return view('payroll.payslips', ['run' => $run, 'slips' => collect([$slip])]);
    }

    public function payslips(PayrollRun $run)
    {
        return view('payroll.payslips', ['run' => $run, 'slips' => Payslip::where('run_id', $run->id)->orderBy('staff_no')->get()]);
    }

    /** CSV for the bank / M-Pesa upload (bank file follows the bank paying report layout): staff not yet paid on the chosen method. */
    public function bankfile(Request $r, PayrollRun $run)
    {
        $method = in_array($r->input('method'), ['bank', 'mpesa', 'cash'], true) ? $r->input('method') : 'bank';
        $slips = Payslip::where('run_id', $run->id)->where('payment_method', $method)->where('net', '>', 0)->orderBy('bank_code')->orderBy('staff_no')->get();
        $emp = Employee::whereIn('id', $slips->pluck('employee_id'))->get()->keyBy('id');
        $name = 'salaries-'.$run->period->format('Y-m').'-'.$method.'.csv';

        return response()->streamDownload(function () use ($slips, $emp, $method) {
            $o = fopen('php://output', 'w');
            fputcsv($o, $method === 'mpesa' ? ['Staff no', 'Name', 'M-Pesa number', 'Amount'] : ['Payment type', 'Beneficiary name', 'Beneficiary acc no', 'Amount', 'Currency', 'Payment details', 'Charge type', 'Bank code', 'Branch code']);
            foreach ($slips as $s) {
                $e = $emp[$s->employee_id] ?? null;
                $amt = number_format((float) $s->net, 2, '.', '');
                fputcsv($o, $method === 'mpesa' ? [$s->staff_no, $s->name, $e?->mpesa_phone, $amt]
                    : ['EFT', $s->name, $s->bank_account ?: $e?->bank_account, $amt, 'KES', 'Salaries', 'Ben', $s->bank_code ?: $e?->bank_code, $s->branch_code ?: $e?->branch_code]);
            }
            fclose($o);
        }, $name, ['Content-Type' => 'text/csv']);
    }
}
