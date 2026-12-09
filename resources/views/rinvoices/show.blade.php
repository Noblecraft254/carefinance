@extends('layouts.app')
@section('title', 'Invoice '.$invoice->invoice_no)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Invoice {{ $invoice->invoice_no }}</h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('rinvoices.index') }}">Back</a>
        @if ($invoice->status === 'posted' && $paid == 0 && $credited == 0)
            <form method="POST" action="{{ route('rinvoices.reverse', $invoice) }}" onsubmit="return confirm('Reverse this invoice?')">@csrf <button class="btn btn-outline-danger">Reverse invoice</button></form>
        @elseif ($invoice->status === 'reversed') <span class="badge text-bg-secondary align-self-center">Reversed</span> @endif
    </div>
</div>
<div class="card p-3 mb-3"><div class="row g-3">
    <div class="col-md-3"><div class="text-muted small">Debtor</div>{{ optional($invoice->debtor)->name }}</div>
    <div class="col-md-2"><div class="text-muted small">Date</div>{{ $invoice->invoice_date->format('d M Y') }}</div>
    <div class="col-md-2"><div class="text-muted small">Due</div>{{ optional($invoice->due_date)->format('d M Y') }}</div>
    <div class="col-md-2"><div class="text-muted small">Paid</div>{{ number_format($paid, 2) }}</div>
    <div class="col-md-3"><div class="text-muted small">Outstanding</div><strong>{{ $invoice->status === 'posted' ? number_format($invoice->total - $paid - $credited, 2) : '-' }}</strong></div>
    @if ($invoice->description)<div class="col-12"><div class="text-muted small">Description</div>{{ $invoice->description }}</div>@endif
</div></div>
<div class="card"><table class="table mb-0">
    <thead><tr><th>Revenue account</th><th>Description</th><th class="num">Amount</th></tr></thead>
    <tbody>@foreach ($invoice->lines as $l)<tr><td>{{ optional($l->account)->code }} {{ optional($l->account)->name }}</td><td>{{ $l->description }}</td><td class="num">{{ number_format($l->amount, 2) }}</td></tr>@endforeach</tbody>
    <tfoot><tr class="fw-semibold"><td colspan="2">Total</td><td class="num">{{ number_format($invoice->total, 2) }}</td></tr></tfoot>
</table></div>
@endsection
