@extends('layouts.app')
@section('title','Trial Balance')
@section('content')
<h4>Trial Balance</h4>
<form class="row g-2 mb-3 d-print-none align-items-center">
  <div class="col-auto"><label class="col-form-label">As at</label></div>
  <div class="col-md-2"><input type="date" name="as_at" value="{{ $asAt }}" class="form-control"></div>
  <div class="col-auto form-check ms-2"><input class="form-check-input" type="checkbox" name="all" value="1" id="all" @checked(request('all'))><label for="all" class="form-check-label">Include zero accounts</label></div>
  <div class="col"><button class="btn btn-primary">Run</button> <button type="button" class="btn btn-outline-secondary" onclick="print()">Print</button></div>
</form>
@php $dr = $rows->sum('dr'); $cr = $rows->sum('cr'); $diff = round($dr - $cr, 2); $sub = round($control - $subledger, 2); @endphp
<div class="card"><table class="table table-sm mb-0">
  <thead><tr><th>Code</th><th>Account</th><th>Type</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead>
  @foreach($rows as $a)
  <tr><td>{{ $a->code }}</td><td><a href="{{ route('gl.ledger',['account_id'=>$a->id,'from'=>now()->startOfYear()->toDateString(),'to'=>$asAt]) }}">{{ $a->name }}</a></td><td>{{ ucfirst($a->type) }}</td>
    <td class="num">{{ $a->dr ? number_format($a->dr,2) : '' }}</td><td class="num">{{ $a->cr ? number_format($a->cr,2) : '' }}</td></tr>
  @endforeach
  <tr class="table-dark"><td colspan="3">Total</td><td class="num">{{ number_format($dr,2) }}</td><td class="num">{{ number_format($cr,2) }}</td></tr>
</table></div>
<div class="alert {{ $diff==0 ? 'alert-success' : 'alert-danger' }} mt-3 py-2">{{ $diff==0 ? 'Trial balance is in balance.' : 'OUT OF BALANCE by '.number_format(abs($diff),2) }}</div>
<div class="alert {{ $sub==0 ? 'alert-success' : 'alert-warning' }} py-2">Accounts Payable control: {{ number_format($control,2) }} &middot; Sum of supplier balances: {{ number_format($subledger,2) }} &middot; {{ $sub==0 ? 'Reconciled.' : 'Difference '.number_format($sub,2).' (run php artisan ledger:rebuild if you have older data).' }}</div>
@endsection
