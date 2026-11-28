@extends('layouts.app')
@section('title','Receipts')
@section('content')
<div class="d-flex justify-content-between mb-3"><h4>Creditors' Receipts (Payments)</h4><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#receiptModal">+ Capture Receipt</button></div>
<form class="row g-2 mb-3">
  <div class="col-md-3"><select name="supplier_id" class="form-select"><option value="">All suppliers</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
  <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
  <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Receipt no. / reference"></div>
  <div class="col"><button class="btn btn-outline-secondary">Filter</button></div>
</form>
<div class="card"><table class="table table-sm table-hover mb-0">
  <thead><tr><th>Date</th><th>Receipt #</th><th>Supplier</th><th>Method</th><th>Reference</th><th class="num">Amount</th><th class="num">On account</th><th></th></tr></thead>
  @forelse($receipts as $p)
  <tr><td>{{ $p->payment_date->format('d M Y') }}</td><td><a href="{{ route('receipts.show',$p) }}">{{ $p->receipt_no }}</a></td><td>{{ $p->supplier->name }}</td><td>{{ $p->method }}</td><td>{{ $p->reference }}</td>
    <td class="num">{{ number_format($p->amount,2) }}</td><td class="num">{{ number_format($p->amount - ($p->allocations_sum_amount ?? 0),2) }}</td>
    <td class="text-end"><form method="post" action="{{ route('receipts.destroy',$p) }}" onsubmit="return confirm('Delete receipt?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  @empty<tr><td colspan="8" class="text-center text-muted py-3">No receipts.</td></tr>@endforelse
</table></div>
<div class="mt-3">{{ $receipts->links() }}</div>

<div class="modal fade" id="receiptModal" tabindex="-1"><div class="modal-dialog modal-xl"><form class="modal-content" method="post" action="{{ route('receipts.store') }}" data-ajax>@csrf
  <div class="modal-header"><h5 class="modal-title">Capture Creditor's Receipt (Payment)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="alert alert-danger py-2 form-errors d-none"></div>
@include('receipts._fields', ['suppliers' => $suppliers->where('is_active', true)])
  </div>
  <div class="modal-footer"><button class="btn btn-primary">Save</button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button></div>
</form></div></div>
@endsection

@push('scripts')
<script>
(() => {
  const modal = document.getElementById('receiptModal'), sup = document.getElementById('rcpSupplier'), amt = document.getElementById('rcpAmount'),
        body = document.querySelector('#rcpTbl tbody');
  const fmt = n => Number(n).toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
  const inputs = () => [...body.querySelectorAll('input[data-bal]')];
  const placeholder = t => body.innerHTML = `<tr><td colspan="5" class="text-muted">${t}</td></tr>`;
  function totals(){
    const a = inputs().reduce((s,i)=>s+(parseFloat(i.value)||0),0);
    document.getElementById('rcpAlloc').textContent = fmt(a);
    document.getElementById('rcpUnalloc').textContent = fmt((parseFloat(amt.value)||0)-a);
  }
  sup.addEventListener('change', async () => {
    if(!sup.value){ placeholder('Select a supplier.'); totals(); return; }
    const rows = await (await fetch(`/suppliers/${sup.value}/open-invoices`)).json();
    body.innerHTML = '';
    if(!rows.length) placeholder('No outstanding invoices; receipt will be held on account.');
    rows.forEach(r => body.insertAdjacentHTML('beforeend',
      `<tr><td>${r.invoice_no}</td><td>${r.invoice_date}</td><td>${r.due_date}</td><td class="num">${fmt(r.balance)}</td>
       <td><input type="number" step="0.01" min="0" max="${r.balance}" data-bal="${r.balance}" name="alloc[${r.id}]" class="form-control form-control-sm"></td></tr>`));
    body.querySelectorAll('input').forEach(i => i.addEventListener('input', totals)); totals();
  });
  amt.addEventListener('input', totals);
  document.getElementById('rcpAuto').addEventListener('click', () => {
    let left = parseFloat(amt.value)||0;
    inputs().forEach(i => { const v = Math.min(left, parseFloat(i.dataset.bal)); i.value = v>0 ? v.toFixed(2) : ''; left -= v>0?v:0; });
    totals();
  });
  modal.addEventListener('hidden.bs.modal', () => { modal.querySelector('form').reset(); placeholder('Select a supplier.'); totals(); });
})();
</script>
@endpush
