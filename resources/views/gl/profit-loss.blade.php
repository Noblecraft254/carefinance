@extends('layouts.app')
@section('title','Profit & Loss')
@section('content')
<h4>Profit &amp; Loss Statement</h4>
<form class="row g-2 mb-3 d-print-none">
  <div class="col-md-2"><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
  <div class="col-md-2"><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
  <div class="col"><button class="btn btn-primary">Run</button> <button type="button" class="btn btn-outline-secondary" onclick="print()">Print</button></div>
</form>
<div class="card"><table class="table table-sm mb-0">
  <tr class="table-light"><th colspan="3">Income</th></tr>
  @forelse($income as $a)<tr><td>{{ $a->code }}</td><td>{{ $a->name }}</td><td class="num">{{ number_format($a->amt,2) }}</td></tr>@empty<tr><td colspan="3" class="text-muted">No income posted.</td></tr>@endforelse
  <tr class="fw-semibold"><td colspan="2">Total income</td><td class="num">{{ number_format($income->sum('amt'),2) }}</td></tr>
  <tr class="table-light"><th colspan="3">Expenses</th></tr>
  @forelse($expenses as $a)<tr><td>{{ $a->code }}</td><td>{{ $a->name }}</td><td class="num">{{ number_format($a->amt,2) }}</td></tr>@empty<tr><td colspan="3" class="text-muted">No expenses posted.</td></tr>@endforelse
  <tr class="fw-semibold"><td colspan="2">Total expenses</td><td class="num">{{ number_format($expenses->sum('amt'),2) }}</td></tr>
  @php $np = $income->sum('amt') - $expenses->sum('amt'); @endphp
  <tr class="table-dark"><td colspan="2">Net {{ $np >= 0 ? 'profit' : 'loss' }}</td><td class="num">{{ number_format($np,2) }}</td></tr>
</table></div>
@endsection
