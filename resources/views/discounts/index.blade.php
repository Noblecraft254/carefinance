@extends('layouts.app')
@section('title', 'Discounts')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Insurance discounts</h1>
    <a class="btn btn-primary" href="{{ route('discounts.create') }}">New discount</a>
</div>
<form method="GET" class="card p-3 mb-3"><div class="row g-2 align-items-end">
    <div class="col-md-5"><label class="form-label" for="d-q">Invoice, discount no. or patient</label><input id="d-q" class="form-control" name="q" value="{{ request('q') }}"></div>
    <div class="col-md-3"><label class="form-label" for="d-s">Status</label><select id="d-s" class="form-select" name="status"><option value="">All</option>
        <option value="posted" @selected(request('status') === 'posted')>Posted</option><option value="reversed" @selected(request('status') === 'reversed')>Reversed</option></select></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Date</th><th>No.</th><th>Invoice</th><th>Insurance</th><th>Patient</th><th>Reason</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr class="{{ $r->status === 'reversed' ? 'text-muted' : '' }}">
            <td>{{ $r->discount_date->format('d M Y') }}</td><td>{{ $r->discount_no }}</td><td>{{ $r->invoice_no }}</td><td>{{ $r->iname }}</td>
            <td>{{ $r->pno }} {{ $r->pname }}</td><td>{{ $r->reason }}</td><td class="num">{{ number_format($r->amount, 2) }}</td><td>{{ ucfirst($r->status) }}</td>
            <td class="text-end">@if ($r->status === 'posted')
                <form method="POST" action="{{ route('discounts.reverse', $r) }}" onsubmit="return confirm('Reverse {{ $r->discount_no }}?')">@csrf <button class="btn btn-sm btn-outline-danger">Reverse</button></form>
            @endif</td>
        </tr>
    @empty
        <tr><td colspan="9" class="text-muted p-4">No discounts yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
