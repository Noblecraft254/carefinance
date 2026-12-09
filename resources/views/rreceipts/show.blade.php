@extends('layouts.app')
@section('title', 'Receipt '.$receipt->reference)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Receipt {{ $receipt->reference }}</h1>
    @if ($receipt->status === 'posted')
        <form method="POST" action="{{ route('rreceipts.reverse', $receipt) }}" onsubmit="return confirm('Reverse this receipt? The invoices become outstanding again.')">@csrf <button class="btn btn-outline-danger">Reverse receipt</button></form>
    @else <span class="badge text-bg-secondary">Reversed</span> @endif
</div>
<div class="card p-3 mb-3"><div class="row">
    <div class="col-md-3"><div class="text-muted small">Debtor</div>{{ optional($receipt->debtor)->name }}</div>
    <div class="col-md-3"><div class="text-muted small">Date</div>{{ $receipt->receipt_date->format('d M Y') }}</div>
    <div class="col-md-3"><div class="text-muted small">Paid into</div>{{ optional($receipt->cashbook)->name }}</div>
    <div class="col-md-3"><div class="text-muted small">Amount</div>{{ number_format($receipt->amount, 2) }}</div>
</div></div>
<div class="card"><table class="table mb-0">
    <thead><tr><th>Invoice</th><th class="num">Allocated</th></tr></thead>
    <tbody>@foreach ($receipt->allocations as $a)<tr><td>{{ optional($a->invoice)->invoice_no }}</td><td class="num">{{ number_format($a->amount, 2) }}</td></tr>@endforeach</tbody>
    <tfoot><tr class="fw-semibold"><td>Total</td><td class="num">{{ number_format($receipt->allocations->sum('amount'), 2) }}</td></tr></tfoot>
</table></div>
@endsection
