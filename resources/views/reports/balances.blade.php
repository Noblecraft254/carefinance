@extends('layouts.app')
@section('title','Supplier Balances')
@section('content')
<h4>Supplier Balances</h4>
<form class="row g-2 mb-4 d-print-none align-items-center">
  <div class="col-auto"><label class="col-form-label">As at</label></div>
  <div class="col-md-2"><input type="date" name="as_at" value="{{ $asAt }}" class="form-control"></div>
  <div class="col-auto form-check ms-2"><input class="form-check-input" type="checkbox" name="all" value="1" id="all" @checked(request('all'))><label for="all" class="form-check-label">Include zero balances</label></div>
  <div class="col"><button class="btn btn-primary">Run</button> <button type="button" class="btn btn-outline-secondary" onclick="print()">Print</button></div>
</form>
<div class="card"><table class="table table-sm mb-0">
  <thead><tr><th>Code</th><th>Supplier</th><th class="num">Opening</th><th class="num">Invoiced</th><th class="num">Credit notes</th><th class="num">Paid</th><th class="num">Balance</th><th class="num">% Paid</th></tr></thead>
  @foreach($rows as $s)
  @php $due = $s->opening_balance + $s->invoiced - $s->credits; @endphp
  <tr><td>{{ $s->code }}</td><td>{{ $s->name }}</td><td class="num">{{ number_format($s->opening_balance,2) }}</td><td class="num">{{ number_format($s->invoiced,2) }}</td><td class="num">{{ number_format($s->credits,2) }}</td><td class="num">{{ number_format($s->paid,2) }}</td>
    <td class="num fw-semibold">{{ number_format($s->balance,2) }}</td><td class="num">{{ $due>0 ? number_format($s->paid/$due*100,1).'%' : '—' }}</td></tr>
  @endforeach
  <tr class="table-dark"><td colspan="2">Total</td><td class="num">{{ number_format($rows->sum('opening_balance'),2) }}</td><td class="num">{{ number_format($rows->sum('invoiced'),2) }}</td><td class="num">{{ number_format($rows->sum('credits'),2) }}</td><td class="num">{{ number_format($rows->sum('paid'),2) }}</td><td class="num">{{ number_format($rows->sum('balance'),2) }}</td><td></td></tr>
</table></div>
@endsection
