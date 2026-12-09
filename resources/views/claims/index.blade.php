@extends('layouts.app')
@section('title', 'Insurance claims')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Insurance claims</h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('claims.batches.index') }}">Claim batches</a>
        <a class="btn btn-outline-secondary" href="{{ route('claims.import.create') }}">Upload Excel</a>
        <a class="btn btn-primary" href="{{ route('claims.create') }}">Capture claims</a>
    </div>
</div>

<form method="GET" class="card p-3 mb-3">
    @if (request('batch_id'))<input type="hidden" name="batch_id" value="{{ request('batch_id') }}"><div class="mb-2 small text-muted">Showing one batch. <a href="{{ route('claims.index') }}">Show all claims</a></div>@endif
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label" for="f-q">Invoice, patient or account no.</label><input id="f-q" class="form-control" name="q" value="{{ request('q') }}"></div>
        <div class="col-md-3"><label class="form-label" for="f-ins">Insurance company</label>
            <select id="f-ins" class="form-select" name="insurance_id"><option value="">All</option>
                @foreach ($insurances as $i)<option value="{{ $i->id }}" @selected(request('insurance_id') == $i->id)>{{ $i->iname }}</option>@endforeach
            </select></div>
        <div class="col-md-2"><label class="form-label" for="f-from">From</label><input id="f-from" type="date" class="form-control" name="from" value="{{ request('from') }}"></div>
        <div class="col-md-2"><label class="form-label" for="f-to">To</label><input id="f-to" type="date" class="form-control" name="to" value="{{ request('to') }}"></div>
        <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
    </div>
</form>

<div class="card"><div class="table-responsive">
<table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Invoice date</th><th>Batch</th><th>Invoice</th><th>Insurance</th><th>Patient</th><th>Scheme / service</th><th>Account no.</th>
        <th class="num">Claimed</th><th class="num">Discount</th><th class="num">Paid</th><th class="num">Outstanding</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($claims as $c)
        <tr class="{{ $c->status === 'reversed' ? 'text-muted' : '' }}">
            <td>{{ $c->claim_date->format('d M Y') }}</td>
            <td><a href="{{ route('claims.batches.show', $c->batch_id) }}">{{ $c->batch_no }}</a></td>
            <td>{{ $c->invoice_no }}</td>
            <td>{{ $c->iname }}</td>
            <td>{{ $c->pno }} {{ $c->pname }}</td>
            <td>{{ $c->service }}</td>
            <td>{{ $c->account_no }}</td>
            <td class="num">{{ number_format($c->amount, 2) }}</td>
            <td class="num">{{ $c->discount > 0 ? number_format($c->discount, 2) : '' }}</td>
            <td class="num">{{ number_format($c->paid, 2) }}</td>
            <td class="num">{{ $c->status === 'posted' ? number_format($c->amount - $c->paid - $c->discount, 2) : '-' }}</td>
            <td>{{ ucfirst($c->status) }}</td>
            <td class="text-end">
                @if ($c->status === 'posted' && $c->paid == 0 && $c->discount == 0)
                <form method="POST" action="{{ route('claims.reverse', $c) }}" onsubmit="return confirm('Reverse claim {{ $c->invoice_no }}?')">
                    @csrf <button class="btn btn-sm btn-outline-danger">Reverse</button>
                </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="13" class="text-muted p-4">No claims match. Capture claims or upload an Excel sheet.</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $claims->links() }}</div>
@endsection
