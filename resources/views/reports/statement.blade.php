@extends('layouts.app')
@section('title','Supplier Statement')
@section('content')
<h4>Supplier Statement</h4>
<form class="row g-2 mb-4 d-print-none">
  <div class="col-md-4"><select name="supplier_id" class="form-select" required><option value="">Select supplier…</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-2"><input type="date" name="from" class="form-control" value="{{ request('from',now()->startOfYear()->toDateString()) }}" required></div>
  <div class="col-md-2"><input type="date" name="to" class="form-control" value="{{ request('to',now()->toDateString()) }}" required></div>
  <div class="col"><button class="btn btn-primary">Run</button> @if($data)<button type="button" class="btn btn-outline-secondary" onclick="print()">Print</button>@endif</div>
</form>
@if($data)
<div class="card card-body mb-3"><strong>{{ $data['supplier']->name }}</strong> ({{ $data['supplier']->code }})<br>
  <small>{{ $data['supplier']->address }} {{ $data['supplier']->phone }}</small><br>
  <small class="text-muted">Statement from {{ \Carbon\Carbon::parse(request('from'))->format('d M Y') }} to {{ \Carbon\Carbon::parse(request('to'))->format('d M Y') }}</small></div>
<div class="card"><table class="table table-sm mb-0">
  <thead><tr><th>Date</th><th>Reference</th><th>Description</th><th class="num">Payments (Dr)</th><th class="num">Invoices (Cr)</th><th class="num">Balance</th></tr></thead>
  <tr class="table-light"><td colspan="5"><em>Balance brought forward</em></td><td class="num">{{ number_format($data['bf'],2) }}</td></tr>
  @foreach($data['rows'] as $x)
  <tr><td>{{ $x['date']->format('d M Y') }}</td><td>{{ $x['ref'] }}</td><td>{{ $x['desc'] }}</td>
    <td class="num">{{ $x['debit'] ? number_format($x['debit'],2) : '' }}</td><td class="num">{{ $x['credit'] ? number_format($x['credit'],2) : '' }}</td><td class="num">{{ number_format($x['balance'],2) }}</td></tr>
  @endforeach
  <tr class="table-dark"><td colspan="3">Closing balance (amount owed)</td><td class="num">{{ number_format($data['rows']->sum('debit'),2) }}</td><td class="num">{{ number_format($data['rows']->sum('credit'),2) }}</td><td class="num">{{ number_format($data['closing'],2) }}</td></tr>
</table></div>
@endif
@endsection
