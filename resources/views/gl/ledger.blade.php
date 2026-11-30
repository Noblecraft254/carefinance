@extends('layouts.app')
@section('title','General Ledger')
@section('content')
<h4>General Ledger (account transactions)</h4>
<form class="row g-2 mb-3 d-print-none">
  <div class="col-md-3"><select name="account_id" class="form-select" required><option value="">Select account…</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(request('account_id')==$a->id)>{{ $a->code }} – {{ $a->name }}</option>@endforeach</select></div>
  <div class="col-md-3"><select name="supplier_id" class="form-select"><option value="">All suppliers</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-2"><input type="date" name="from" value="{{ $from }}" class="form-control" required></div>
  <div class="col-md-2"><input type="date" name="to" value="{{ $to }}" class="form-control" required></div>
  <div class="col"><button class="btn btn-primary">Run</button> @if($data)<button type="button" class="btn btn-outline-secondary" onclick="print()">Print</button>@endif</div>
</form>
@if($data)
<div class="card card-body mb-3"><strong>{{ $data['account']->code }} – {{ $data['account']->name }}</strong> ({{ ucfirst($data['account']->type) }})<br><small class="text-muted">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} to {{ \Carbon\Carbon::parse($to)->format('d M Y') }}@if(request('supplier_id')) &middot; supplier filter applied (only lines tagged to that supplier)@endif</small></div>
@php $bal = fn($v) => number_format(abs($v),2).($v < 0 ? ' Cr' : ($v > 0 ? ' Dr' : '')); @endphp
<div class="card"><table class="table table-sm mb-0">
  <thead><tr><th>Date</th><th>Journal</th><th>Source</th><th>Description</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance</th></tr></thead>
  <tr class="table-light"><td colspan="6"><em>Balance brought forward</em></td><td class="num">{{ $bal($data['bf']) }}</td></tr>
  @foreach($data['lines'] as $x)
  <tr><td>{{ \Carbon\Carbon::parse($x->journal_date)->format('d M Y') }}</td><td>{{ $x->journal_no }}</td><td>{{ str_replace('_',' ',$x->source_type) }}</td><td>{{ $x->ldesc ?: $x->jdesc }}</td>
    <td class="num">{{ $x->debit > 0 ? number_format($x->debit,2) : '' }}</td><td class="num">{{ $x->credit > 0 ? number_format($x->credit,2) : '' }}</td><td class="num">{{ $bal($x->balance) }}</td></tr>
  @endforeach
  <tr class="table-dark"><td colspan="4">Closing balance</td><td class="num">{{ number_format($data['lines']->sum('debit'),2) }}</td><td class="num">{{ number_format($data['lines']->sum('credit'),2) }}</td><td class="num">{{ $bal($data['closing']) }}</td></tr>
</table></div>
@endif
@endsection
