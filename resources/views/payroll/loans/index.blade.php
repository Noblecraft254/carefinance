@extends('layouts.app')
@section('title', 'Staff loans and advances')
@section('content')
<h1 class="h4 mb-1">Staff loans and advances</h1>
<p class="text-muted">Instalments are deducted automatically in each payroll month until the balance is cleared. Outstanding: <strong>{{ number_format($outstanding, 2) }}</strong></p>
<form method="POST" action="{{ route('payroll.loans.store') }}" class="card p-3 mb-3">@csrf
    <div class="fw-semibold mb-2">Record a loan or advance</div>
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label" for="e">Employee</label><select id="e" name="employee_id" class="form-select" required>@foreach ($employees as $e)<option value="{{ $e->id }}" @selected(old('employee_id') == $e->id)>{{ $e->staff_no }} {{ $e->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label" for="t">Type</label><select id="t" name="type" class="form-select"><option value="advance">Salary advance</option><option value="loan">Loan</option></select></div>
        <div class="col-md-2"><label class="form-label" for="d">Date</label><input id="d" type="date" name="issued_on" value="{{ old('issued_on', now()->toDateString()) }}" class="form-control" required></div>
        <div class="col-md-2"><label class="form-label" for="a">Amount</label><input id="a" type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label" for="i">Monthly instalment</label><input id="i" type="number" step="0.01" min="0.01" name="installment" value="{{ old('installment') }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label" for="c">Paid from</label><select id="c" name="cashbook_id" class="form-select"><option value="">Choose cashbook</option>@foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(old('cashbook_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label" for="n">Notes</label><input id="n" name="notes" class="form-control" maxlength="255" value="{{ old('notes') }}"></div>
        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="opening" value="1" id="o"><label class="form-check-label" for="o">Existing balance (already in the GL opening balances, no cash posting)</label></div><button class="btn btn-primary mt-2">Save</button></div>
    </div>
</form>
<ul class="nav nav-pills mb-2">@foreach (['active' => 'Active', 'cleared' => 'Cleared', 'reversed' => 'Reversed', 'all' => 'All'] as $k => $l)<li class="nav-item"><a class="nav-link {{ $status === $k ? 'active' : '' }}" href="{{ route('payroll.loans.index', ['status' => $k]) }}">{{ $l }}</a></li>@endforeach</ul>
<div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>No.</th><th>Date</th><th>Employee</th><th>Type</th><th class="num">Amount</th><th class="num">Instalment</th><th class="num">Balance</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse ($rows as $l)
        <tr class="{{ $l->status === 'reversed' ? 'text-muted' : '' }}"><td>{{ $l->loan_no }}</td><td>{{ $l->issued_on->format('d M Y') }}</td><td>{{ $l->employee->staff_no ?? '' }} {{ $l->employee->name ?? '' }}</td><td>{{ ucfirst($l->type) }}</td>
            <td class="num">{{ number_format($l->principal, 2) }}</td><td class="num">{{ number_format($l->installment, 2) }}</td><td class="num">{{ number_format($l->balance, 2) }}</td><td>{{ ucfirst($l->status) }}</td>
            <td class="text-end">@if ($l->status !== 'reversed')<form method="POST" action="{{ route('payroll.loans.reverse', $l) }}" onsubmit="return confirm('Reverse {{ $l->loan_no }}?')">@csrf<button class="btn btn-sm btn-outline-danger">Reverse</button></form>@endif</td></tr>
    @empty <tr><td colspan="9" class="text-center text-muted py-3">Nothing here.</td></tr> @endforelse
</tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
