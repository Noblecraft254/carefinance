<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use App\Models\PayrollRun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Monthly payroll schedule (ungrouped or grouped by department) and the statutory returns. */
class PayrollReportController extends Controller
{
    use RendersReports;

    /** Month and year come from two dropdowns (month 1-12, year); a ?period=YYYY-MM link still works. */
    private function period(Request $r): string
    {
        if ($r->filled('month') && $r->filled('year')) return sprintf('%04d-%02d', (int) $r->year, (int) $r->month);

        return $r->input('period', now()->format('Y-m'));
    }

    private function run(Request $r): ?PayrollRun
    {
        $period = $this->period($r);

        return PayrollRun::whereDate('period', $period.'-01')->where('status', '!=', 'reversed')->first();
    }

    private function wrap(Request $r, string $title, callable $build, array $form = [])
    {
        $report = null;
        if ($this->shouldRun($r)) {
            $run = $this->run($r);
            $sub = \Illuminate\Support\Carbon::parse($this->period($r).'-01')->format('F Y').($run ? ' | '.$run->run_no.' ('.($run->status === 'draft' ? 'month still open' : 'closed').')' : '');
            $rows = $run ? $build($run) : null;
            $report = ['title' => $title, 'subtitle' => $sub.(! $run ? ' | no payroll for this month' : ''), 'columns' => $rows['columns'] ?? ['No data'], 'numeric' => $rows['numeric'] ?? [], 'rows' => $rows['rows'] ?? []];
        }

        return $this->respond($r, $title, $report, 'reports.forms.payroll-period', $form + ['grouping' => false]);
    }

    private function slips(PayrollRun $run)
    {
        return DB::table('payslips as s')->leftJoin('departments as c', 'c.id', '=', 's.department_id')->where('s.run_id', $run->id)
            ->select('s.*', 'c.name as dept')->orderBy('c.name')->orderBy('s.staff_no')->get();
    }

    public function schedule(Request $r)
    {
        return $this->wrap($r, 'Monthly payroll schedule', function (PayrollRun $run) use ($r) {
            $slips = $this->slips($run);
            $names = DB::table('pay_items')->pluck('name', 'id');
            $lines = DB::table('payslip_lines as l')->join('payslips as s', 's.id', '=', 'l.payslip_id')->where('s.run_id', $run->id)->whereIn('l.kind', ['deduction', 'loan'])
                ->select('l.payslip_id', 'l.kind', 'l.pay_item_id', DB::raw('SUM(l.amount) as amount'))->groupBy('l.payslip_id', 'l.kind', 'l.pay_item_id')->get()
                ->map(function ($l) use ($names) { $l->label = $l->kind === 'loan' ? 'Staff loans and advances' : ($names[$l->pay_item_id] ?? 'Other deductions'); return $l; });
            $labels = $lines->pluck('label')->unique()->sort()->values();
            $by = $lines->groupBy('payslip_id');

            $columns = array_merge(['Staff no', 'Name', 'Basic', 'Other allowances', 'Gross', 'NSSF', 'SHIF', 'PAYE', 'Housing levy'], $labels->all(), ['Total deductions', 'Net pay']);
            $numeric = range(2, count($columns) - 1);
            $cellsFor = function ($s) use ($labels, $by) {
                $got = collect($by[$s->id] ?? [])->pluck('amount', 'label');
                $cells = [$s->staff_no, $s->name, (float) $s->basic, round((float) $s->taxable_earnings + (float) $s->nontaxable_earnings, 2), (float) $s->gross + (float) $s->nontaxable_earnings, (float) $s->nssf, (float) $s->shif, (float) $s->paye, (float) $s->housing];
                foreach ($labels as $l) $cells[] = (float) ($got[$l] ?? 0);
                $cells[] = round((float) $s->nssf + (float) $s->shif + (float) $s->paye + (float) $s->housing + (float) $s->other_deductions + (float) $s->loan_deductions, 2);
                $cells[] = (float) $s->net;

                return $cells;
            };
            $sum = function ($cellRows) use ($columns) {
                $t = array_fill(0, count($columns), 0.0);
                foreach ($cellRows as $c) foreach (range(2, count($columns) - 1) as $i) $t[$i] += $c[$i];

                return $t;
            };

            $rows = [];
            $all = [];
            if ($r->input('layout') === 'grouped') {
                foreach ($slips->groupBy(fn ($s) => $s->dept ?: 'No department') as $dept => $group) {
                    $rows[] = ['type' => 'section', 'label' => $dept];
                    $cells = $group->map($cellsFor)->all();
                    foreach ($cells as $c) $rows[] = ['cells' => $c];
                    $t = $sum($cells); $t[0] = ''; $t[1] = 'Total '.$dept;
                    $rows[] = ['type' => 'total', 'cells' => $t];
                    $all = array_merge($all, $cells);
                }
            } else {
                $all = $slips->map($cellsFor)->all();
                foreach ($all as $c) $rows[] = ['cells' => $c];
            }
            $g = $sum($all); $g[0] = ''; $g[1] = 'Grand total ('.count($all).' staff)';
            if ($all) $rows[] = ['type' => 'total', 'cells' => $g];

            return compact('columns', 'numeric', 'rows');
        }, ['grouping' => true]);
    }

    /** Net pay per bank per staff member, in the layout of the legacy bank paying report. */
    public function bank(Request $r)
    {
        return $this->wrap($r, 'Bank paying details', function (PayrollRun $run) {
            $banks = \App\Models\Bank::pluck('name', 'code')->all() + config('banks', []);
            $slips = DB::table('payslips as s')->join('employees as e', 'e.id', '=', 's.employee_id')->where('s.run_id', $run->id)->where('s.payment_method', 'bank')->where('s.net', '>', 0)
                ->selectRaw('s.name, s.net, COALESCE(s.bank_account, e.bank_account) as account, COALESCE(s.bank_code, e.bank_code) as bank_code, COALESCE(s.branch_code, e.branch_code) as branch_code, COALESCE(s.bank_name, e.bank_name) as bank_name')
                ->get()->sortBy(fn ($x) => ($x->bank_code ?: 'zz').'|'.$x->name)->values();

            $rows = []; $grand = 0.0;
            foreach ($slips->groupBy(fn ($x) => $x->bank_code ?: '-') as $code => $group) {
                $bankName = $banks[$code] ?? ($group->first()->bank_name ?: ($code === '-' ? 'No bank code' : 'Bank '.$code));
                $rows[] = ['type' => 'section', 'label' => $bankName.($code === '-' ? '' : ' (bank code '.$code.')')];
                foreach ($group as $x) {
                    $rows[] = ['cells' => ['EFT', $x->name, $x->account, (float) $x->net, 'KES', 'Salaries', 'Ben', $x->bank_code, $x->branch_code]];
                }
                $sub = round((float) $group->sum('net'), 2); $grand += $sub;
                $rows[] = ['type' => 'total', 'cells' => ['', ($code === '-' ? '' : $code.' ').'Sub total ('.$group->count().' staff)', '', $sub, '', '', '', '', '']];
            }
            if ($rows) $rows[] = ['type' => 'total', 'cells' => ['', 'Grand total ('.$slips->count().' staff)', '', round($grand, 2), '', '', '', '', '']];

            return ['columns' => ['Payment type', 'Beneficiary name', 'Beneficiary acc no', 'Amount', 'Currency', 'Payment details', 'Charge type', 'Bank code', 'Branch code'], 'numeric' => [3], 'rows' => $rows];
        }, ['note' => 'Bank transfers only. Staff paid by M-Pesa or cash are not listed.']);
    }

    /** One deduction (or all of them) per staff member for a month. */
    public function deductions(Request $r)
    {
        $items = DB::table('pay_items')->where('kind', 'deduction')->orderBy('name')->pluck('name', 'id');
        $options = ['all' => 'All deductions', 'paye' => 'PAYE', 'nssf' => 'NSSF', 'shif' => 'SHIF', 'housing' => 'Affordable Housing Levy', 'loans' => 'Staff loans and advances'];
        foreach ($items as $id => $n) $options['item:'.$id] = $n;
        $which = array_key_exists($r->input('deduction', 'all'), $options) ? $r->input('deduction', 'all') : 'all';

        return $this->wrap($r, 'Deductions report: '.$options[$which], function (PayrollRun $run) use ($which, $items) {
            $slips = $this->slips($run);
            $lines = DB::table('payslip_lines as l')->join('payslips as s', 's.id', '=', 'l.payslip_id')->where('s.run_id', $run->id)->whereIn('l.kind', ['deduction', 'loan'])
                ->select('l.payslip_id', 'l.kind', 'l.pay_item_id', DB::raw('SUM(l.amount) as amount'))->groupBy('l.payslip_id', 'l.kind', 'l.pay_item_id')->get();
            $by = $lines->groupBy('payslip_id');
            $amountOf = fn ($s, $kind, $itemId = null) => (float) collect($by[$s->id] ?? [])->filter(fn ($l) => $l->kind === $kind && ($itemId === null || (int) $l->pay_item_id === (int) $itemId))->sum('amount');
            $rows = [];

            if ($which === 'all') {
                $used = $lines->where('kind', 'deduction')->pluck('pay_item_id')->unique()->filter()->sort()->values();
                $columns = array_merge(['Staff no', 'Name', 'Department', 'NSSF', 'SHIF', 'Housing levy', 'PAYE'], $used->map(fn ($id) => $items[$id] ?? 'Other')->all(), ['Staff loans', 'Total deductions']);
                $t = array_fill(3, count($columns) - 3, 0.0);
                foreach ($slips as $s) {
                    $cells = [$s->staff_no, $s->name, $s->dept, (float) $s->nssf, (float) $s->shif, (float) $s->housing, (float) $s->paye];
                    foreach ($used as $id) $cells[] = $amountOf($s, 'deduction', $id);
                    $cells[] = $amountOf($s, 'loan');
                    $cells[] = round(array_sum(array_slice($cells, 3)), 2);
                    foreach ($t as $i => $_) $t[$i] += $cells[$i];
                    $rows[] = ['cells' => $cells];
                }
                if ($rows) $rows[] = ['type' => 'total', 'cells' => array_merge(['', 'Total ('.count($rows).' staff)', ''], $t)];

                return ['columns' => $columns, 'numeric' => range(3, count($columns) - 1), 'rows' => $rows];
            }

            $two = in_array($which, ['nssf', 'housing'], true);   // statutory items with an employer share
            $columns = $two ? ['Staff no', 'Name', 'Department', 'Employee', 'Employer', 'Total'] : ['Staff no', 'Name', 'Department', 'Amount'];
            $t = array_fill(3, count($columns) - 3, 0.0); $n = 0;
            foreach ($slips as $s) {
                $emp = match (true) {
                    $which === 'paye' => (float) $s->paye, $which === 'shif' => (float) $s->shif, $which === 'nssf' => (float) $s->nssf, $which === 'housing' => (float) $s->housing,
                    $which === 'loans' => $amountOf($s, 'loan'), default => $amountOf($s, 'deduction', (int) substr($which, 5)),
                };
                $er = $which === 'nssf' ? (float) $s->er_nssf : ($which === 'housing' ? (float) $s->er_housing : 0.0);
                if ($emp <= 0 && $er <= 0) continue;
                $cells = $two ? [$s->staff_no, $s->name, $s->dept, $emp, $er, round($emp + $er, 2)] : [$s->staff_no, $s->name, $s->dept, $emp];
                foreach ($t as $i => $_) $t[$i] += $cells[$i];
                $rows[] = ['cells' => $cells]; $n++;
            }
            if ($rows) $rows[] = ['type' => 'total', 'cells' => array_merge(['', "Total ({$n} staff)", ''], $t)];

            return ['columns' => $columns, 'numeric' => range(3, count($columns) - 1), 'rows' => $rows];
        }, ['deductionOptions' => $options, 'deductionSelected' => $which]);
    }

    public function paye(Request $r)
    {
        return $this->wrap($r, 'PAYE schedule', function (PayrollRun $run) {
            $rows = []; $t = array_fill(3, 8, 0.0);
            foreach ($this->slips($run) as $s) {
                $c = [$s->staff_no, $s->name, $s->kra_pin, (float) $s->gross, (float) $s->nssf, (float) $s->housing, (float) $s->shif, (float) $s->taxable_pay, (float) $s->tax_charged, (float) $s->personal_relief, (float) $s->paye];
                foreach (range(3, 10) as $i) $t[$i] += $c[$i];
                $rows[] = ['cells' => $c];
            }
            $rows[] = ['type' => 'total', 'cells' => array_merge(['', 'Total', ''], $t)];

            return ['columns' => ['Staff no', 'Name', 'KRA PIN', 'Gross pay', 'NSSF', 'Housing levy', 'SHIF', 'Taxable pay', 'Tax charged', 'Relief', 'PAYE'], 'numeric' => range(3, 10), 'rows' => $rows];
        });
    }

    private function simple(Request $r, string $title, array $head, array $numericFrom, callable $cells)
    {
        return $this->wrap($r, $title, function (PayrollRun $run) use ($head, $numericFrom, $cells) {
            $rows = []; $t = array_fill($numericFrom[0], count($head) - $numericFrom[0], 0.0);
            foreach ($this->slips($run) as $s) {
                $c = $cells($s);
                foreach ($t as $i => $_) $t[$i] += $c[$i];
                $rows[] = ['cells' => $c];
            }
            $lead = array_fill(0, $numericFrom[0], '');
            $lead[1] = 'Total';
            $rows[] = ['type' => 'total', 'cells' => array_merge($lead, $t)];

            return ['columns' => $head, 'numeric' => range($numericFrom[0], count($head) - 1), 'rows' => $rows];
        });
    }

    public function nssf(Request $r)
    {
        return $this->simple($r, 'NSSF schedule', ['Staff no', 'Name', 'ID number', 'NSSF no', 'Pensionable pay', 'Employee', 'Employer', 'Total'], [4],
            fn ($s) => [$s->staff_no, $s->name, $s->id_number, $s->nssf_no, (float) $s->gross, (float) $s->nssf, (float) $s->er_nssf, round((float) $s->nssf + (float) $s->er_nssf, 2)]);
    }

    public function shif(Request $r)
    {
        return $this->simple($r, 'SHIF schedule', ['Staff no', 'Name', 'ID number', 'SHA no', 'Gross pay', 'SHIF'], [4],
            fn ($s) => [$s->staff_no, $s->name, $s->id_number, $s->sha_no, (float) $s->gross, (float) $s->shif]);
    }

    public function housing(Request $r)
    {
        return $this->simple($r, 'Affordable Housing Levy schedule', ['Staff no', 'Name', 'ID number', 'KRA PIN', 'Gross pay', 'Employee', 'Employer', 'Total'], [4],
            fn ($s) => [$s->staff_no, $s->name, $s->id_number, $s->kra_pin, (float) $s->gross, (float) $s->housing, (float) $s->er_housing, round((float) $s->housing + (float) $s->er_housing, 2)]);
    }
}
