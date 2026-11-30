@extends('layouts.app')
@section('title','Balance Sheet')
@section('content')
<h4>Balance Sheet</h4>
<form class="row g-2 mb-3 d-print-none align-items-center">
  <div class="col-auto"><label class="col-form-label">As at</label></div>
  <div class="col-md-2"><input type="date" name="as_at" value="{{ $asAt }}" class="form-control"></div>
  <div class="col"><button class="btn btn-primary">Run</button> <button type="button" class="btn btn-outline-secondary" onclick="print()">Print</button></div>
</form>
<div class="card"><table class="table table-sm mb-0">
  <tr class="table-light"><th colspan="3">Assets</th></tr>
  @forelse($assets as $a)<tr><td>{{ $a->code }}</td><td>{{ $a->name }}</td><td class="num">{{ number_format($a->amt,2) }}</td></tr>@empty<tr><td colspan="3" class="text-muted">None.</td></tr>@endforelse
  <tr class="fw-semibold"><td colspan="2">Total assets</td><td class="num">{{ number_format($totalAssets,2) }}</td></tr>
  <tr class="table-light"><th colspan="3">Liabilities</th></tr>
  @forelse($liabilities as $a)<tr><td>{{ $a->code }}</td><td>{{ $a->name }}</td><td class="num">{{ number_format($a->amt,2) }}</td></tr>@empty<tr><td colspan="3" class="text-muted">None.</td></tr>@endforelse
  <tr class="fw-semibold"><td colspan="2">Total liabilities</td><td class="num">{{ number_format($totalLiab,2) }}</td></tr>
  <tr class="table-light"><th colspan="3">Equity</th></tr>
  @foreach($equity as $a)<tr><td>{{ $a->code }}</td><td>{{ $a->name }}</td><td class="num">{{ number_format($a->amt,2) }}</td></tr>@endforeach
  <tr><td></td><td>Profit / (loss) to date</td><td class="num">{{ number_format($profit,2) }}</td></tr>
  <tr class="fw-semibold"><td colspan="2">Total equity</td><td class="num">{{ number_format($totalEquity,2) }}</td></tr>
  <tr class="table-dark"><td colspan="2">Total liabilities + equity</td><td class="num">{{ number_format($totalLiab + $totalEquity,2) }}</td></tr>
</table></div>
@php $diff = round($totalAssets - $totalLiab - $totalEquity, 2); @endphp
<div class="alert {{ $diff==0 ? 'alert-success' : 'alert-danger' }} mt-3 py-2">{{ $diff==0 ? 'Assets = Liabilities + Equity.' : 'OUT OF BALANCE by '.number_format(abs($diff),2) }}</div>
@endsection
