@extends('layouts.app')
@section('title','Invoices')
@section('content')
<div class="d-flex justify-content-between mb-3"><h4>Creditors' Invoices</h4><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#invoiceModal">+ Capture Invoice</button></div>
<form class="row g-2 mb-3">
  <div class="col-md-3"><select name="supplier_id" class="form-select"><option value="">All suppliers</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
  <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
  <div class="col-md-2"><select name="status" class="form-select"><option value="">Any status</option>@foreach(['open'=>'Open','paid'=>'Paid','reversed'=>'Reversed'] as $k=>$v)<option value="{{ $k }}" @selected(request('status')==$k)>{{ $v }}</option>@endforeach</select></div>
  <div class="col-md-2"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Invoice no."></div>
  <div class="col"><button class="btn btn-outline-secondary">Filter</button></div>
</form>
<div class="card"><table class="table table-sm table-hover mb-0">
  <thead><tr><th>Date</th><th>Invoice #</th><th>Supplier</th><th>Due</th><th class="num">Amount</th><th class="num">Paid/Credited</th><th class="num">Balance</th><th>Status</th><th></th></tr></thead>
  @forelse($invoices as $i)
  <tr class="{{ $i->reversed_at ? 'text-muted' : '' }}">
    <td>{{ $i->invoice_date->format('d M Y') }}</td>
    <td><a href="{{ route('invoices.show',$i) }}">{{ $i->invoice_no }}</a></td>
    <td>{{ $i->supplier->name }}</td>
    <td class="{{ !$i->reversed_at && $i->balance>0 && $i->due_date->isPast() ? 'text-danger fw-semibold' : '' }}">{{ $i->due_date->format('d M Y') }}</td>
    <td class="num {{ $i->reversed_at ? 'text-decoration-line-through' : '' }}">{{ number_format($i->amount,2) }}</td>
    <td class="num">{{ number_format($i->paid,2) }}</td>
    <td class="num">{{ number_format($i->balance,2) }}</td>
    <td>@if($i->reversed_at)<span class="badge bg-dark" title="{{ $i->reversal_reason }}">Reversed {{ $i->reversed_at->format('d M') }}</span>@elseif($i->balance<=0)<span class="badge bg-success">Paid</span>@elseif($i->paid>0)<span class="badge bg-info text-dark">Part paid</span>@else<span class="badge bg-warning text-dark">Open</span>@endif</td>
    <td class="text-end text-nowrap">
      @unless($i->reversed_at)
      <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#invoiceModal"
        data-edit="{{ json_encode(['url'=>route('invoices.update',$i),'values'=>['supplier_id'=>$i->supplier_id,'account_id'=>$i->account_id,'invoice_no'=>$i->invoice_no,'invoice_date'=>$i->invoice_date->format('Y-m-d'),'due_date'=>$i->due_date->format('Y-m-d'),'amount'=>$i->amount,'description'=>$i->description]]) }}">Edit</button>
      <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#reverseModal" data-url="{{ route('invoices.reverse',$i) }}" data-label="invoice {{ $i->invoice_no }}">Reverse</button>
      @endunless
    </td></tr>
  @empty<tr><td colspan="9" class="text-center text-muted py-3">No invoices.</td></tr>@endforelse
</table></div>
<div class="mt-3">{{ $invoices->links() }}</div>

<div class="modal fade" id="invoiceModal" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content" method="post" action="{{ route('invoices.store') }}" data-ajax>@csrf
  <input type="hidden" name="_method" value="PUT" disabled>
  <div class="modal-header"><h5 class="modal-title">Capture Creditor's Invoice</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="alert alert-danger py-2 form-errors d-none"></div>
    @include('invoices._fields', ['suppliers' => $suppliers])
  </div>
  <div class="modal-footer"><button class="btn btn-primary">Save</button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button></div>
</form></div></div>
@include('partials.reverse-modal')
@endsection
@push('scripts')
<script>
(() => {
  const m = document.getElementById('invoiceModal'), f = m.querySelector('form');
  m.addEventListener('show.bs.modal', e => {
    const b = e.relatedTarget, d = b && b.dataset.edit ? JSON.parse(b.dataset.edit) : null;
    f.reset(); f.querySelector('.form-errors').classList.add('d-none');
    f.action = d ? d.url : @json(route('invoices.store'));
    f.querySelector('[name=_method]').disabled = !d;
    m.querySelector('.modal-title').textContent = d ? 'Edit Invoice ' + d.values.invoice_no : "Capture Creditor's Invoice";
    if (d) Object.entries(d.values).forEach(([k, v]) => { if (f.elements[k]) f.elements[k].value = v ?? ''; });
  });
})();
</script>
@endpush
