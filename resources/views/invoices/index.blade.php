@extends('layouts.app')
@section('title','Invoices')
@section('content')
<div class="d-flex justify-content-between mb-3"><h4>Creditors' Invoices</h4><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#invoiceModal">+ Capture Invoice</button></div>
<form class="row g-2 mb-3">
  <div class="col-md-3"><select name="supplier_id" class="form-select"><option value="">All suppliers</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
  <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
  <div class="col-md-2"><select name="status" class="form-select"><option value="">Any status</option><option value="open" @selected(request('status')=='open')>Open</option><option value="paid" @selected(request('status')=='paid')>Paid</option></select></div>
  <div class="col-md-2"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Invoice no."></div>
  <div class="col"><button class="btn btn-outline-secondary">Filter</button></div>
</form>
<div class="card"><table class="table table-sm table-hover mb-0">
  <thead><tr><th>Date</th><th>Invoice #</th><th>Supplier</th><th>Due</th><th class="num">Amount</th><th class="num">Paid</th><th class="num">Balance</th><th></th></tr></thead>
  @forelse($invoices as $i)
  <tr><td>{{ $i->invoice_date->format('d M Y') }}</td><td><a href="{{ route('invoices.show',$i) }}">{{ $i->invoice_no }}</a></td><td>{{ $i->supplier->name }}</td>
    <td class="{{ $i->balance>0 && $i->due_date->isPast() ? 'text-danger fw-semibold' : '' }}">{{ $i->due_date->format('d M Y') }}</td>
    <td class="num">{{ number_format($i->amount,2) }}</td><td class="num">{{ number_format($i->paid,2) }}</td><td class="num">{{ number_format($i->balance,2) }}</td>
    <td class="text-end"><form method="post" action="{{ route('invoices.destroy',$i) }}" onsubmit="return confirm('Delete invoice?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  @empty<tr><td colspan="8" class="text-center text-muted py-3">No invoices.</td></tr>@endforelse
</table></div>
<div class="mt-3">{{ $invoices->links() }}</div>

<div class="modal fade" id="invoiceModal" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content" method="post" action="{{ route('invoices.store') }}" data-ajax>@csrf
  <div class="modal-header"><h5 class="modal-title">Capture Creditor's Invoice</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="alert alert-danger py-2 form-errors d-none"></div>
@include('invoices._fields', ['suppliers' => $suppliers->where('is_active', true)])
  </div>
  <div class="modal-footer"><button class="btn btn-primary">Save</button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button></div>
</form></div></div>
@endsection
