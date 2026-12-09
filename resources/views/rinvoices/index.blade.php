@extends('layouts.app')
@section('title', 'Receivable invoices')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Receivable invoices</h1>
    <a class="btn btn-primary" href="{{ route('rinvoices.create') }}">New invoice</a>
</div>
<form method="GET" class="card p-3 mb-3"><div class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label" for="i-q">Invoice no. or debtor</label><input id="i-q" class="form-control" name="q" value="{{ request('q') }}"></div>
    <div class="col-md-3"><label class="form-label" for="i-d">Debtor</label><select id="i-d" class="form-select" name="debtor_id"><option value="">All</option>
        @foreach ($debtors as $d)<option value="{{ $d->id }}" @selected(request('debtor_id') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="i-s">Status</label><select id="i-s" class="form-select" name="status"><option value="">All</option>
        <option value="posted" @selected(request('status') === 'posted')>Posted</option><option value="reversed" @selected(request('status') === 'reversed')>Reversed</option></select></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Invoice</th><th>Date</th><th>Due</th><th>Debtor</th><th class="num">Total</th><th class="num">Credit notes</th><th class="num">Paid</th><th class="num">Outstanding</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr class="{{ $r->status === 'reversed' ? 'text-muted' : '' }}">
            <td>{{ $r->invoice_no }}</td><td>{{ $r->invoice_date->format('d M Y') }}</td><td>{{ optional($r->due_date)->format('d M Y') }}</td><td>{{ $r->debtor_name }}</td>
            <td class="num">{{ number_format($r->total, 2) }}</td><td class="num">{{ $r->credited > 0 ? number_format($r->credited, 2) : '' }}</td><td class="num">{{ number_format($r->paid, 2) }}</td>
            <td class="num">{{ $r->status === 'posted' ? number_format($r->total - $r->paid - $r->credited, 2) : '-' }}</td><td>{{ ucfirst($r->status) }}</td>
            <td class="text-end"><a href="{{ route('rinvoices.show', $r) }}">Open</a></td>
        </tr>
    @empty
        <tr><td colspan="10" class="text-muted p-4">No invoices yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
