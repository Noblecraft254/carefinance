<?php

namespace App\Http\Controllers;

use App\Models\Cashbook;
use App\Models\Employee;
use App\Models\StaffLoan;
use App\Services\PayrollService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class StaffLoanController extends Controller
{
    public function index(Request $r)
    {
        $status = $r->input('status', 'active');
        $rows = StaffLoan::with('employee')->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($r->filled('employee_id'), fn ($q) => $q->where('employee_id', $r->employee_id))->orderByDesc('id')->paginate(30)->withQueryString();

        return view('payroll.loans.index', [
            'rows' => $rows, 'status' => $status, 'employees' => Employee::where('is_active', true)->orderBy('name')->get(),
            'cashbooks' => Cashbook::where('is_active', true)->orderBy('name')->get(), 'outstanding' => StaffLoan::where('status', 'active')->sum('balance'),
        ]);
    }

    public function store(Request $r, PayrollService $svc)
    {
        $d = $r->validate([
            'employee_id' => 'required|exists:employees,id', 'type' => 'required|in:loan,advance', 'issued_on' => 'required|date', 'amount' => 'required|numeric|min:0.01',
            'installment' => 'required|numeric|min:0.01', 'cashbook_id' => 'nullable|exists:cashbooks,id', 'notes' => 'nullable|string|max:255',
        ]);
        $d['opening'] = $r->boolean('opening');
        if (! $d['opening'] && empty($d['cashbook_id'])) return back()->withInput()->withErrors('Choose the cashbook the money was paid from, or tick "Existing balance".');
        try {
            $loan = $svc->issueLoan($d);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors($e->getMessage());
        }

        return back()->with('status', "{$loan->loan_no} recorded.");
    }

    public function reverse(Request $r, StaffLoan $loan, PayrollService $svc)
    {
        try {
            $svc->reverseLoan($loan, $r->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('status', "{$loan->loan_no} reversed.");
    }
}
