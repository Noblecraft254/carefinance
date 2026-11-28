@extends('layouts.app')
@section('title','Invoice '.$invoice->invoice_no)
@section('content')
<h4>Invoice {{ $invoice->invoice_no }}</h4>
<div class="card card-body col-lg-8 mb-3">
  <dl class="row mb-0">
    <dt class="col-sm-3">Supplier</dt><dd class="col-sm-9">{{ $invoice->supplier->name }}</dd>
    <dt class="col-sm-3">Date / Due</dt><dd class="col-sm-9">{{ $invoice->invoice_date->format('d M Y') }} / {{ $invoice->due_date->format('d M Y') }}</dd>
    <dt class="col-sm-3">Account</dt><dd class="col-sm-9">{{ $invoice->account->code }} – {{ $invoice->account->name }}</dd>
    <dt class="col-sm-3">Description</dt><dd class="col-sm-9">{{ $invoice->description ?: '—' }}</dd>
    <dt class="col-sm-3">Amount</dt><dd class="col-sm-9">{{ number_format($invoice->amount,2) }}</dd>
    <dt class="col-sm-3">Paid / Balance</dt><dd class="col-sm-9">{{ number_format($invoice->paid,2) }} / <strong>{{ number_format($invoice->balance,2) }}</strong></dd>
  </dl>
</div>
<h6>Payments allocated</h6>
<table class="table table-sm col-lg-8 bg-white"><thead><tr><th>Receipt</th><th>Date</th><th class="num">Amount</th></tr></thead>
@forelse($invoice->allocations as $a)<tr><td><a href="{{ route('receipts.show',$a->receipt) }}">{{ $a->receipt->receipt_no }}</a></td><td>{{ $a->receipt->payment_date->format('d M Y') }}</td><td class="num">{{ number_format($a->amount,2) }}</td></tr>
@empty<tr><td colspan="3" class="text-muted">None yet.</td></tr>@endforelse</table>
<a href="{{ route('invoices.index') }}">&larr; Back</a>
@endsection
