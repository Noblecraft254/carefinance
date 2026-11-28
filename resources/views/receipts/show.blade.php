@extends('layouts.app')
@section('title','Receipt '.$receipt->receipt_no)
@section('content')
<h4>Receipt {{ $receipt->receipt_no }} @if($receipt->reversed_at)<span class="badge bg-dark">Reversed</span>@endif</h4>
@if($receipt->reversed_at)<div class="alert alert-secondary py-2">Reversed on {{ $receipt->reversed_at->format('d M Y') }}: {{ $receipt->reversal_reason }}</div>@endif
<div class="card card-body col-lg-8 mb-3"><dl class="row mb-0">
  <dt class="col-sm-3">Supplier</dt><dd class="col-sm-9">{{ $receipt->supplier->name }}</dd>
  <dt class="col-sm-3">Date</dt><dd class="col-sm-9">{{ $receipt->payment_date->format('d M Y') }}</dd>
  <dt class="col-sm-3">Paid from</dt><dd class="col-sm-9">{{ $receipt->account->code }} – {{ $receipt->account->name }} ({{ $receipt->method }})</dd>
  <dt class="col-sm-3">Reference</dt><dd class="col-sm-9">{{ $receipt->reference ?: '—' }}</dd>
  <dt class="col-sm-3">Amount</dt><dd class="col-sm-9"><strong>{{ number_format($receipt->amount,2) }}</strong></dd>
</dl></div>
<h6>Allocations</h6>
<table class="table table-sm col-lg-8 bg-white"><thead><tr><th>Invoice</th><th class="num">Amount</th></tr></thead>
@forelse($receipt->allocations as $a)<tr><td><a href="{{ route('invoices.show',$a->invoice) }}">{{ $a->invoice->invoice_no }}</a></td><td class="num">{{ number_format($a->amount,2) }}</td></tr>
@empty<tr><td colspan="2" class="text-muted">Held on account.</td></tr>@endforelse</table>
<a href="{{ route('receipts.index') }}">&larr; Back</a>
@endsection
