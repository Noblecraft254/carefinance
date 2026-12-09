@extends('layouts.app')
@section('title', 'Remittances')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Insurance remittances</h1>
    <a class="btn btn-primary" href="{{ route('remittances.create') }}">Capture remittance</a>
</div>

<form method="GET" class="mb-3" style="max-width:420px">
    <label class="form-label" for="r-ins">Insurance company</label>
    <div class="input-group">
        <select id="r-ins" class="form-select" name="insurance_id"><option value="">All</option>
            @foreach ($insurances as $i)<option value="{{ $i->id }}" @selected(request('insurance_id') == $i->id)>{{ $i->iname }}</option>@endforeach
        </select>
        <button class="btn btn-outline-secondary">Filter</button>
    </div>
</form>

<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Date</th><th>Reference</th><th>Insurance</th><th>Paid into</th><th class="num">Amount</th><th class="num">Invoices</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr class="{{ $r->status === 'reversed' ? 'text-muted' : '' }}">
            <td>{{ $r->remit_date->format('d M Y') }}</td><td>{{ $r->reference }}</td><td>{{ optional($r->insurance)->iname }}</td>
            <td>{{ optional($r->cashbook)->name }}</td><td class="num">{{ number_format($r->amount, 2) }}</td>
            <td class="num">{{ $r->allocations_count }}</td><td>{{ ucfirst($r->status) }}</td>
            <td class="text-end"><a href="{{ route('remittances.show', $r) }}">View</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-muted p-4">No remittances yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
