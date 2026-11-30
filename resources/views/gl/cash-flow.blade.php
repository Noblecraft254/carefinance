@extends('layouts.app')
@section('title','Cash Flow')
@section('content')
<h4>Cash Flow Statement <small class="text-muted fs-6">(direct method)</small></h4>
<form class="row g-2 mb-3 d-print-none">
  <div class="col-md-2"><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
  <div class="col-md-2"><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
  <div class="col"><button class="btn btn-primary">Run</button> <button type="button" class="btn btn-outline-secondary" onclick="print()">Print</button></div>
</form>
<div class="card"><table class="table table-sm mb-0">
  <tr class="table-light"><td colspan="2"><strong>Opening cash &amp; bank</strong></td><td class="num fw-semibold">{{ number_format($cashBefore,2) }}</td></tr>
  @foreach(['Operating activities','Investing activities','Financing activities'] as $title)
    @if(isset($sections[$title]))
    <tr class="table-light"><th colspan="3">{{ $title }}</th></tr>
    @foreach($sections[$title] as $m)<tr><td>{{ $m->code }}</td><td>{{ $m->effect >= 0 ? 'Received: ' : 'Paid: ' }}{{ $m->name }}</td><td class="num">{{ number_format($m->effect,2) }}</td></tr>@endforeach
    <tr class="fw-semibold"><td colspan="2">Net cash from {{ strtolower($title) }}</td><td class="num">{{ number_format($sections[$title]->sum('effect'),2) }}</td></tr>
    @endif
  @endforeach
  <tr class="fw-semibold"><td colspan="2">Net increase / (decrease) in cash</td><td class="num">{{ number_format($net,2) }}</td></tr>
  <tr class="table-dark"><td colspan="2">Closing cash &amp; bank</td><td class="num">{{ number_format($cashBefore + $net,2) }}</td></tr>
</table></div>
@php $diff = round($cashBefore + $net - $cashTo, 2); @endphp
<div class="alert {{ $diff==0 ? 'alert-success' : 'alert-warning' }} mt-3 py-2">{{ $diff==0 ? 'Agrees to the cash/bank ledger balances.' : 'Differs from the ledger by '.number_format(abs($diff),2).' (cash moved between two cash accounts is not shown, check the General Ledger).' }}</div>
<p class="small text-muted">Cash accounts are those marked "cash / bank" in the chart of accounts. Operating = supplier payments, income and expenses; investing = other assets; financing = equity and other liabilities.</p>
@endsection
