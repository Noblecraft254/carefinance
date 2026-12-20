<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\Department;
use App\Models\Employee;
use App\Models\PayItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function index(Request $r)
    {
        $status = $r->input('status', 'active');
        $q = Employee::query()
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($r->filled('department_id'), fn ($q) => $q->where('department_id', $r->department_id))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$r->q.'%')->orWhere('staff_no', 'like', '%'.$r->q.'%')->orWhere('id_number', 'like', '%'.$r->q.'%')));

        return view('payroll.employees.index', [
            'rows' => $q->orderBy('staff_no')->paginate(50)->withQueryString(), 'status' => $status,
            'departments' => Department::orderBy('name')->get()->keyBy('id'), 'counts' => Employee::selectRaw('is_active, COUNT(*) n, SUM(basic_salary) b')->groupBy('is_active')->get()->keyBy('is_active'),
        ]);
    }

    public function create()
    {
        return view('payroll.employees.form', ['e' => null, 'banks' => $this->banks(), 'departments' => Department::where('is_active', true)->orderBy('name')->get(), 'items' => collect(), 'allItems' => collect()]);
    }

    private function banks()
    {
        return Bank::with(['branches' => fn ($q) => $q->where('is_active', true)])->where('is_active', true)->orderBy('name')->get();
    }

    private function clean(Request $r, ?Employee $e = null): array
    {
        $d = $r->validate([
            'staff_no' => 'required|string|max:20|unique:employees,staff_no'.($e ? ','.$e->id : ''), 'name' => 'required|string|max:255',
            'id_number' => 'nullable|string|max:30', 'kra_pin' => 'nullable|string|max:20', 'nssf_no' => 'nullable|string|max:30', 'sha_no' => 'nullable|string|max:30',
            'gender' => 'nullable|string|max:10', 'dob' => 'nullable|date', 'phone' => 'nullable|string|max:30', 'email' => 'nullable|email', 'address' => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255', 'department_id' => 'nullable|exists:departments,id', 'date_joined' => 'nullable|date', 'date_left' => 'nullable|date',
            'payment_method' => 'required|in:bank,mpesa,cash', 'bank_code' => 'nullable|string|max:20', 'branch_code' => 'nullable|string|max:10', 'bank_account' => 'nullable|string|max:40',
            'mpesa_phone' => 'nullable|string|max:20', 'basic_salary' => 'required|numeric|min:0', 'payetype' => 'required|in:0,1', 'fixed_paye_rate' => 'nullable|numeric|min:0|max:100', 'notes' => 'nullable|string',
        ]);
        foreach (['is_active', 'exempt_relief', 'shif_relief', 'pays_paye', 'pays_nssf', 'pays_shif', 'pays_housing'] as $f) $d[$f] = $r->boolean($f);
        $d['fixed_paye_rate'] = (float) ($d['fixed_paye_rate'] ?? 0);
        // the bank name is copied from the bank list, so it always matches the code
        $d['bank_name'] = ! empty($d['bank_code']) ? (Bank::where('code', $d['bank_code'])->value('name') ?: ($e && $e->bank_code === $d['bank_code'] ? $e->bank_name : null)) : null;
        if (empty($d['bank_code'])) $d['branch_code'] = null;
        if ($d['payetype'] == 1 && $d['fixed_paye_rate'] <= 0 && $d['pays_paye']) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(back()->withInput()->withErrors('One rate mode needs a PAYE rate above 0.'));
        }

        return $d;
    }

    public function store(Request $r)
    {
        $e = Employee::create($this->clean($r));

        return redirect()->route('payroll.employees.edit', $e)->with('status', 'Employee saved. Add recurring allowances and deductions below if needed.');
    }

    public function edit(Employee $employee)
    {
        $items = DB::table('employee_pay_items as ep')->join('pay_items as i', 'i.id', '=', 'ep.pay_item_id')->where('ep.employee_id', $employee->id)
            ->select('ep.id', 'ep.amount', 'ep.is_active', 'i.name', 'i.kind')->orderBy('i.kind')->orderBy('i.name')->get();

        return view('payroll.employees.form', ['e' => $employee, 'banks' => $this->banks(), 'departments' => Department::where('is_active', true)->orderBy('name')->get(), 'items' => $items,
            'allItems' => PayItem::where('is_active', true)->orderBy('kind')->orderBy('name')->get()]);
    }

    public function update(Request $r, Employee $employee)
    {
        $employee->update($this->clean($r, $employee));

        return back()->with('status', 'Saved. Open payroll months pick this up when recalculated.');
    }

    public function itemStore(Request $r, Employee $employee)
    {
        $d = $r->validate(['pay_item_id' => 'required|exists:pay_items,id', 'amount' => 'required|numeric|min:0.01']);
        DB::table('employee_pay_items')->updateOrInsert(['employee_id' => $employee->id, 'pay_item_id' => $d['pay_item_id']], ['amount' => $d['amount'], 'is_active' => 1]);

        return back()->with('status', 'Saved.');
    }

    public function itemDestroy(Employee $employee, int $row)
    {
        DB::table('employee_pay_items')->where('employee_id', $employee->id)->where('id', $row)->delete();

        return back()->with('status', 'Removed.');
    }
}
