@extends('layouts.app')
@section('title', 'Bank reconciliation')
@section('content')
<h1 class="h4 mb-1">Bank reconciliation</h1>
<p class="text-muted">Match the cashbook against the bank statement. Record interest and charges under Bank entries first, then tick what appears on the statement.</p>

<form method="POST" action="{{ route('banking.recon.store') }}" class="card p-3 mb-4"><div class="row g-2 align-items-end">
    @csrf
    <div class="col-md-4"><label class="form-label" for="r-cb">Bank account</label><select id="r-cb" class="form-select" name="cashbook_id" required><option value="">Choose</option>
        @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(old('cashbook_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label" for="r-date">Statement date</label><input id="r-date" type="date" class="form-control" name="statement_date" value="{{ old('statement_date', now()->toDateString()) }}" required></div>
    <div class="col-md-3"><label class="form-label" for="r-bal">Closing balance on the statement</label><input id="r-bal" type="number" step="0.01" class="form-control" name="statement_balance" value="{{ old('statement_balance') }}" required></div>
    <div class="col-md-3"><button class="btn btn-primary w-100">Start reconciliation</button></div>
</div></form>

<form method="GET" class="mb-3" style="max-width:420px"><div class="input-group">
    <select class="form-select" name="cashbook_id" aria-label="Filter by account"><option value="">All accounts</option>
        @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(request('cashbook_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <button class="btn btn-outline-secondary">Filter</button></div></form>

<div class="card"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Bank account</th><th>Statement date</th><th class="num">Statement balance</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr><td>{{ $r->cashbook_name }}</td><td>{{ $r->statement_date->format('d M Y') }}</td><td class="num">{{ number_format($r->statement_balance, 2) }}</td>
            <td>@if ($r->status === 'completed')<span class="badge text-bg-success">Completed</span>@else<span class="badge text-bg-warning">In progress</span>@endif</td>
            <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('banking.recon.show', $r) }}">{{ $r->status === 'completed' ? 'Open' : 'Continue' }}</a></td></tr>
    @empty
        <tr><td colspan="5" class="text-muted p-4">No reconciliations yet.</td></tr>
    @endforelse
    </tbody></table></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
