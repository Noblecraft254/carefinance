@extends('layouts.app')
@section('title', 'Payroll '.$run->period->format('F Y'))
@section('content')
@php $draft = $run->status === 'draft'; $closed = $run->status === 'approved'; $f = fn ($n) => number_format((float) $n, 2); @endphp
<div class="mb-2"><a href="{{ route('payroll.runs.index') }}">Payroll months</a> / {{ $run->run_no }}</div>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div><h1 class="h4 mb-0">{{ $run->period->format('F Y') }}
        <span class="badge fs-6 {{ $draft ? 'text-bg-warning' : ($closed ? 'text-bg-success' : 'text-bg-secondary') }}">{{ $draft ? 'Open' : ($closed ? 'Closed and posted' : 'Reversed') }}</span></h1>
        @if ($run->journal_id)<div class="text-muted small">GL journal {{ $journalNos[$run->journal_id] ?? '' }}, closed {{ $run->approved_at?->format('d M Y H:i') }}</div>@endif</div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="{{ route('payroll.reports.schedule', ['period' => $run->period->format('Y-m'), 'layout' => 'grouped', 'run' => 1]) }}" data-dialog="{{ route('payroll.reports.schedule', ['period' => $run->period->format('Y-m'), 'layout' => 'grouped', 'print' => 1]) }}" data-dialog-title="Payroll schedule {{ $run->period->format('F Y') }}">Schedule</a>
        <a class="btn btn-outline-secondary" href="{{ route('payroll.runs.payslips', $run) }}" data-dialog="{{ route('payroll.runs.payslips', $run) }}" data-dialog-title="Payslips {{ $run->period->format('F Y') }}">All payslips</a>
        @if ($draft)
            <form method="POST" action="{{ route('payroll.runs.recalc', $run) }}">@csrf<button class="btn btn-outline-primary">Recalculate</button></form>
            <form method="POST" action="{{ route('payroll.runs.verify', $run) }}" onsubmit="return confirm('Close {{ $run->period->format('F Y') }}? It will be posted to the GL and the next month will open.')">@csrf<button class="btn btn-primary">Close month and post to GL</button></form>
            <form method="POST" action="{{ route('payroll.runs.cancel', $run) }}" onsubmit="return confirm('Remove this open month?')">@csrf<button class="btn btn-outline-danger">Remove</button></form>
        @elseif ($closed)
            <form method="POST" action="{{ route('payroll.runs.reverse', $run) }}" onsubmit="return confirm('Reverse the posting for {{ $run->period->format('F Y') }}?')">@csrf<button class="btn btn-outline-danger">Reverse month</button></form>
        @endif
    </div>
</div>

<div class="row g-2 mb-3">
    @foreach ([['Staff', $run->employees, false], ['Gross pay', $run->gross + $run->nontaxable, true], ['PAYE', $run->paye, true], ['NSSF (staff + employer)', $run->nssf_ee + $run->nssf_er, true], ['SHIF', $run->shif, true], ['Housing levy (staff + employer)', $run->housing_ee + $run->housing_er, true], ['Other deductions and loans', $run->other_deductions + $run->loan_deductions, true], ['Net pay', $run->net, true]] as [$l, $v, $money])
        <div class="col-6 col-md-3 col-xl"><div class="card p-2"><div class="text-muted small">{{ $l }}</div><div class="fw-semibold">{{ $money ? $f($v) : $v }}</div></div></div>
    @endforeach
</div>
@if ($draft) <div class="alert alert-info py-2">This month is open. Changes to staff records, recurring items, loans or rates are picked up when you press Recalculate. Closing needs every net pay at zero or more and the payroll accounts mapped under Payroll settings.</div> @endif

<div class="card mb-3"><div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0">
    <thead><tr><th>Staff no.</th><th>Name</th><th class="num">Basic</th><th class="num">Allowances</th><th class="num">Gross</th><th class="num">NSSF</th><th class="num">SHIF</th><th class="num">Housing</th><th class="num">PAYE</th><th class="num">Other ded.</th><th class="num">Loans</th><th class="num">Net pay</th><th>Paid</th><th></th></tr></thead>
    <tbody>
    @foreach ($slips as $s)
        <tr class="{{ $s->net < 0 ? 'table-danger' : '' }}"><td>{{ $s->staff_no }}</td><td>{{ $s->name }}@if ($s->note)<div class="small text-muted">{{ $s->note }}</div>@endif</td>
            <td class="num">{{ $f($s->basic) }}</td><td class="num">{{ $f($s->taxable_earnings + $s->nontaxable_earnings) }}</td><td class="num">{{ $f($s->gross + $s->nontaxable_earnings) }}</td>
            <td class="num">{{ $f($s->nssf) }}</td><td class="num">{{ $f($s->shif) }}</td><td class="num">{{ $f($s->housing) }}</td><td class="num">{{ $f($s->paye) }}</td>
            <td class="num">{{ $f($s->other_deductions) }}</td><td class="num">{{ $f($s->loan_deductions) }}</td><td class="num fw-semibold">{{ $f($s->net) }}</td>
            <td>{{ $s->paid_at ? $s->paid_at->format('d M') : '' }}</td>
            <td class="text-end"><a href="{{ route('payroll.runs.payslip', [$run, $s]) }}" data-dialog="{{ route('payroll.runs.payslip', [$run, $s]) }}" data-dialog-title="Payslip {{ $s->staff_no }} {{ $run->period->format('F Y') }}">Payslip</a></td></tr>
    @endforeach
    </tbody></table></div></div>

@if ($draft)
<div class="card p-3 mb-3" style="max-width:900px"><div class="fw-semibold mb-2">One-off allowance or deduction for this month only</div>
    <form method="POST" action="{{ route('payroll.runs.adjust', $run) }}" class="row g-2">@csrf
        <div class="col-md-4"><select name="employee_id" class="form-select" aria-label="Employee">@foreach ($employees as $e)<option value="{{ $e->id }}">{{ $e->staff_no }} {{ $e->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><select name="pay_item_id" class="form-select" aria-label="Item">@foreach ($items as $i)<option value="{{ $i->id }}">{{ $i->name }} ({{ $i->kind === 'earning' ? 'allowance' : 'deduction' }})</option>@endforeach</select></div>
        <div class="col-md-2"><input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="Amount" required aria-label="Amount"></div>
        <div class="col-md-2"><input name="note" class="form-control" placeholder="Note" maxlength="120" aria-label="Note"></div>
        <div class="col-md-1"><button class="btn btn-outline-primary w-100">Add</button></div>
    </form>
    @if ($adjustments->isNotEmpty())
        <table class="table table-sm mt-3 mb-0"><tbody>@foreach ($adjustments as $a)
            <tr><td>{{ $a->staff_no }} {{ $a->name }}</td><td>{{ $a->item }} @if ($a->note)<span class="text-muted">({{ $a->note }})</span>@endif</td><td class="num">{{ $f($a->amount) }}</td>
                <td class="text-end"><form method="POST" action="{{ route('payroll.runs.adjust.remove', [$run, $a->id]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr>
        @endforeach</tbody></table>
    @endif
</div>
@endif

@if ($closed)
<div class="row g-3">
    <div class="col-lg-6"><div class="card p-3 h-100"><div class="fw-semibold mb-2">Pay salaries</div>
        @if ($unpaid->isEmpty())
            <div class="text-muted">All salaries for this month have been paid.</div>
        @else
            <form method="POST" action="{{ route('payroll.runs.pay', $run) }}">@csrf
                <div class="row g-2"><div class="col-md-7"><label class="form-label" for="cb">Pay from</label><select id="cb" name="cashbook_id" class="form-select" required>@foreach ($cashbooks as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <div class="col-md-5"><label class="form-label" for="pd">Date</label><input id="pd" type="date" name="pay_date" value="{{ now()->toDateString() }}" class="form-control" required></div></div>
                <div class="form-text my-2">{{ $unpaid->count() }} staff unpaid, {{ $f($unpaid->sum('net')) }}. Tick staff to pay only some of them; leave all unticked to pay everyone unpaid.</div>
                <div style="max-height:180px;overflow:auto" class="border rounded p-2 mb-2">@foreach ($unpaid as $s)<div class="form-check"><input class="form-check-input" type="checkbox" name="slips[]" value="{{ $s->id }}" id="u{{ $s->id }}"><label class="form-check-label" for="u{{ $s->id }}">{{ $s->staff_no }} {{ $s->name }} <span class="text-muted">({{ $f($s->net) }}, {{ $s->payment_method }})</span></label></div>@endforeach</div>
                <button class="btn btn-primary">Post payment</button>
                <span class="ms-2 small">Bank files: @foreach (['bank' => 'Bank', 'mpesa' => 'M-Pesa'] as $m => $l)<a href="{{ route('payroll.runs.bankfile', [$run, 'method' => $m]) }}">{{ $l }} CSV</a>@if (! $loop->last) | @endif @endforeach</span>
            </form>
        @endif
    </div></div>
    <div class="col-lg-6"><div class="card p-3 h-100"><div class="fw-semibold mb-2">Payments made</div>
        @forelse ($payments as $jid => $p)
            <div class="d-flex justify-content-between align-items-center border-bottom py-1"><div>{{ $journalNos[$jid] ?? 'Journal' }} <span class="text-muted small">{{ $p['n'] }} staff, {{ \Illuminate\Support\Carbon::parse($p['at'])->format('d M Y') }}</span></div>
                <div class="d-flex gap-2 align-items-center"><strong>{{ $f($p['amount']) }}</strong>
                <form method="POST" action="{{ route('payroll.payments.reverse', $jid) }}" onsubmit="return confirm('Reverse this payment?')">@csrf<button class="btn btn-sm btn-outline-danger">Reverse</button></form></div></div>
        @empty <div class="text-muted">No payments yet.</div> @endforelse
        <div class="mt-3 small text-muted">PAYE, NSSF, SHIF and housing levy are paid over under Payroll &gt; Statutory remittances.</div>
    </div></div>
</div>
@endif
@endsection
