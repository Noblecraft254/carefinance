@extends('layouts.app')
@section('title', 'Remittance '.$remittance->reference)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Remittance {{ $remittance->reference }}</h1>
    @if ($remittance->status === 'posted')
    <form method="POST" action="{{ route('remittances.reverse', $remittance) }}" onsubmit="return confirm('Reverse this remittance? The invoices become outstanding again.')">
        @csrf <button class="btn btn-outline-danger">Reverse remittance</button>
    </form>
    @else <span class="badge text-bg-secondary">Reversed</span> @endif
</div>

<div class="card p-3 mb-3"><div class="row">
    <div class="col-md-3"><div class="text-muted small">Insurance company</div>{{ optional($remittance->insurance)->iname }}</div>
    <div class="col-md-3"><div class="text-muted small">Date</div>{{ $remittance->remit_date->format('d M Y') }}</div>
    <div class="col-md-3"><div class="text-muted small">Paid into</div>{{ optional($remittance->cashbook)->name }}</div>
    <div class="col-md-3"><div class="text-muted small">Amount</div>{{ number_format($remittance->amount, 2) }}</div>
</div></div>

<div class="card"><table class="table mb-0">
    <thead><tr><th>Invoice</th><th>Patient</th><th class="num">Allocated</th></tr></thead>
    <tbody>
    @foreach ($remittance->allocations as $a)
        <tr><td>{{ optional($a->claim)->invoice_no }}</td><td>{{ optional(optional($a->claim)->patient)->pno }} {{ optional(optional($a->claim)->patient)->pname }}</td><td class="num">{{ number_format($a->amount, 2) }}</td></tr>
    @endforeach
    </tbody>
    <tfoot><tr class="fw-semibold"><td colspan="2">Total</td><td class="num">{{ number_format($remittance->allocations->sum('amount'), 2) }}</td></tr></tfoot>
</table></div>
@endsection
