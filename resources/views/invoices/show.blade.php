@extends('layouts.app')
@section('title','Invoice '.$invoice->invoice_no)
@section('content')
<h4>Invoice {{ $invoice->invoice_no }} @if($invoice->reversed_at)<span class="badge bg-dark">Reversed</span>@endif</h4>
@if($invoice->reversed_at)<div class="alert alert-secondary py-2">Reversed on {{ $invoice->reversed_at->format('d M Y') }}: {{ $invoice->reversal_reason }}</div>@endif
<div class="card card-body col-lg-9 mb-3">
  <dl class="row mb-0">
    <dt class="col-sm-3">Supplier</dt><dd class="col-sm-9">{{ $invoice->supplier->name }}</dd>
    <dt class="col-sm-3">Date / Due</dt><dd class="col-sm-9">{{ $invoice->invoice_date->format('d M Y') }} / {{ $invoice->due_date->format('d M Y') }}</dd>
    <dt class="col-sm-3">Narration</dt><dd class="col-sm-9">{{ $invoice->description ?: '—' }}</dd>
    <dt class="col-sm-3">Paid+credited / Balance</dt><dd class="col-sm-9">{{ number_format($invoice->paid,2) }} / <strong>{{ number_format($invoice->balance,2) }}</strong></dd>
  </dl>
</div>
<h6>Items</h6>
<table class="table table-sm col-lg-9 bg-white"><thead><tr><th>Account</th><th>Description</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Total</th></tr></thead>
@foreach($invoice->items as $x)<tr><td>{{ $x->account->code }} – {{ $x->account->name }}</td><td>{{ $x->description }}</td><td class="num">{{ rtrim(rtrim(number_format($x->quantity,3),'0'),'.') }}</td><td class="num">{{ number_format($x->unit_price,2) }}</td><td class="num">{{ number_format($x->line_total,2) }}</td></tr>@endforeach
<tr class="table-light fw-semibold"><td colspan="4" class="text-end">Total</td><td class="num">{{ number_format($invoice->amount,2) }}</td></tr></table>
<h6>Payments allocated</h6>
<table class="table table-sm col-lg-9 bg-white"><thead><tr><th>Receipt</th><th>Date</th><th class="num">Amount</th><th></th></tr></thead>
@forelse($invoice->allocations as $a)<tr class="{{ $a->receipt->reversed_at ? 'text-muted text-decoration-line-through' : '' }}"><td><a href="{{ route('receipts.show',$a->receipt) }}">{{ $a->receipt->receipt_no }}</a></td><td>{{ $a->receipt->payment_date->format('d M Y') }}</td><td class="num">{{ number_format($a->amount,2) }}</td><td>{{ $a->receipt->reversed_at ? 'reversed' : '' }}</td></tr>
@empty<tr><td colspan="4" class="text-muted">None.</td></tr>@endforelse</table>
<h6>Credit notes</h6>
<table class="table table-sm col-lg-9 bg-white"><thead><tr><th>Credit note</th><th>Date</th><th class="num">Amount</th><th></th></tr></thead>
@forelse($invoice->creditNotes as $c)<tr class="{{ $c->reversed_at ? 'text-muted text-decoration-line-through' : '' }}"><td>{{ $c->credit_note_no }}</td><td>{{ $c->note_date->format('d M Y') }}</td><td class="num">{{ number_format($c->amount,2) }}</td><td>{{ $c->reversed_at ? 'reversed' : '' }}</td></tr>
@empty<tr><td colspan="4" class="text-muted">None.</td></tr>@endforelse</table>
<a href="{{ route('invoices.index') }}">&larr; Back</a>
@endsection
