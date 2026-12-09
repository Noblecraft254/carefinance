@extends('layouts.app')
@section('title', 'Transfers')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Cashbook transfers</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#trfModal">New transfer</button>
</div>

<form method="GET" class="mb-3" style="max-width:420px">
    <label class="form-label" for="t-cb">Cashbook</label>
    <div class="input-group">
        <select id="t-cb" class="form-select" name="cashbook_id"><option value="">All</option>
            @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(request('cashbook_id') == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
        <button class="btn btn-outline-secondary">Filter</button>
    </div>
</form>

<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>No.</th><th>Date</th><th>From</th><th>To</th><th>Reference</th><th>Description</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $t)
        <tr class="{{ $t->status === 'reversed' ? 'text-muted' : '' }}">
            <td>{{ $t->transfer_no }}</td><td>{{ $t->transfer_date->format('d M Y') }}</td>
            <td>{{ optional($t->from)->name }}</td><td>{{ optional($t->to)->name }}</td>
            <td>{{ $t->reference }}</td><td>{{ $t->description }}</td>
            <td class="num">{{ number_format($t->amount, 2) }}</td><td>{{ ucfirst($t->status) }}</td>
            <td class="text-end">@if ($t->status === 'posted')
                <form method="POST" action="{{ route('banking.reverse', $t) }}" onsubmit="return confirm('Reverse {{ $t->transfer_no }}?')">@csrf <button class="btn btn-sm btn-outline-danger">Reverse</button></form>
            @endif</td>
        </tr>
    @empty
        <tr><td colspan="9" class="text-muted p-4">No transfers yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>

<div class="modal fade" id="trfModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('banking.store') }}" class="modal-content">
    @csrf
    <div class="modal-header"><h2 class="modal-title h5">New transfer</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="n-date">Date</label><input id="n-date" type="date" class="form-control" name="transfer_date" value="{{ old('transfer_date', now()->toDateString()) }}" required></div>
        <div class="mb-3"><label class="form-label" for="n-from">From cashbook</label>
            <select id="n-from" class="form-select" name="from_cashbook_id" required><option value="">Choose</option>
                @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(old('from_cashbook_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div class="mb-3"><label class="form-label" for="n-to">To cashbook</label>
            <select id="n-to" class="form-select" name="to_cashbook_id" required><option value="">Choose</option>
                @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(old('to_cashbook_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div class="mb-3"><label class="form-label" for="n-amt">Amount</label><input id="n-amt" type="number" step="0.01" min="0.01" class="form-control" name="amount" value="{{ old('amount') }}" required></div>
        <div class="mb-3"><label class="form-label" for="n-ref">Reference (cheque, slip or M-Pesa code)</label><input id="n-ref" class="form-control" name="reference" value="{{ old('reference') }}"></div>
        <div class="mb-1"><label class="form-label" for="n-desc">Description</label><input id="n-desc" class="form-control" name="description" value="{{ old('description') }}"></div>
    </div>
    <div class="modal-footer"><button class="btn btn-primary">Post transfer</button></div>
</form></div></div>

@if ($errors->any() && old('transfer_date') !== null)
@push('scripts')<script>new bootstrap.Modal(document.getElementById('trfModal')).show();</script>@endpush
@endif
@endsection
