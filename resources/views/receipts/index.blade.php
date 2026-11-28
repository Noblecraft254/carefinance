@extends('layouts.app')
@section('title','Receipts')
@section('content')
<div class="d-flex justify-content-between mb-3"><h4>Creditors' Receipts (Payments)</h4><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#receiptModal">+ Capture Receipt</button></div>
<form class="row g-2 mb-3">
  <div class="col-md-3"><select name="supplier_id" class="form-select"><option value="">All suppliers</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
  <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
  <div class="col-md-2"><select name="status" class="form-select"><option value="">Any status</option><option value="active" @selected(request('status')=='active')>Active</option><option value="reversed" @selected(request('status')=='reversed')>Reversed</option></select></div>
  <div class="col-md-2"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Receipt no. / reference"></div>
  <div class="col"><button class="btn btn-outline-secondary">Filter</button></div>
</form>
<div class="card"><table class="table table-sm table-hover mb-0">
  <thead><tr><th>Date</th><th>Receipt #</th><th>Supplier</th><th>Method</th><th>Reference</th><th class="num">Amount</th><th class="num">On account</th><th>Status</th><th></th></tr></thead>
  @forelse($receipts as $p)
  <tr class="{{ $p->reversed_at ? 'text-muted' : '' }}">
    <td>{{ $p->payment_date->format('d M Y') }}</td><td><a href="{{ route('receipts.show',$p) }}">{{ $p->receipt_no }}</a></td><td>{{ $p->supplier->name }}</td><td>{{ $p->method }}</td><td>{{ $p->reference }}</td>
    <td class="num {{ $p->reversed_at ? 'text-decoration-line-through' : '' }}">{{ number_format($p->amount,2) }}</td>
    <td class="num">{{ $p->reversed_at ? '—' : number_format($p->amount - ($p->allocations_sum_amount ?? 0),2) }}</td>
    <td>@if($p->reversed_at)<span class="badge bg-dark" title="{{ $p->reversal_reason }}">Reversed {{ $p->reversed_at->format('d M') }}</span>@else<span class="badge bg-success">Active</span>@endif</td>
    <td class="text-end text-nowrap">
      @unless($p->reversed_at)
      <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#receiptModal"
        data-edit="{{ json_encode(['id'=>$p->id,'url'=>route('receipts.update',$p),'values'=>['supplier_id'=>$p->supplier_id,'payment_date'=>$p->payment_date->format('Y-m-d'),'amount'=>$p->amount,'account_id'=>$p->account_id,'method'=>$p->method,'reference'=>$p->reference,'notes'=>$p->notes]]) }}">Edit</button>
      <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#reverseModal" data-url="{{ route('receipts.reverse',$p) }}" data-label="receipt {{ $p->receipt_no }}">Reverse</button>
      @endunless
    </td></tr>
  @empty<tr><td colspan="9" class="text-center text-muted py-3">No receipts.</td></tr>@endforelse
</table></div>
<div class="mt-3">{{ $receipts->links() }}</div>

<div class="modal fade" id="receiptModal" tabindex="-1"><div class="modal-dialog modal-xl"><form class="modal-content" method="post" action="{{ route('receipts.store') }}" data-ajax>@csrf
  <input type="hidden" name="_method" value="PUT" disabled>
  <div class="modal-header"><h5 class="modal-title">Capture Creditor's Receipt (Payment)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="alert alert-danger py-2 form-errors d-none"></div>
    @include('receipts._fields', ['suppliers' => $suppliers])
  </div>
  <div class="modal-footer"><button class="btn btn-primary">Save</button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button></div>
</form></div></div>
@include('partials.reverse-modal')
@endsection
@push('scripts')
<script>
(() => {
  const modal = document.getElementById('receiptModal'), f = modal.querySelector('form'),
        sup = document.getElementById('rcpSupplier'), amt = document.getElementById('rcpAmount'),
        body = document.querySelector('#rcpTbl tbody');
  let rid = null; // receipt being edited
  const fmt = n => Number(n).toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const inputs = () => [...body.querySelectorAll('input[data-bal]')];
  const placeholder = t => body.innerHTML = `<tr><td colspan="5" class="text-muted">${t}</td></tr>`;
  function totals(){
    const a = inputs().reduce((s,i)=>s+(parseFloat(i.value)||0),0);
    document.getElementById('rcpAlloc').textContent = fmt(a);
    document.getElementById('rcpUnalloc').textContent = fmt((parseFloat(amt.value)||0)-a);
  }
  async function load(){
    if(!sup.value){ placeholder('Select a supplier.'); totals(); return; }
    const rows = await (await fetch(`/suppliers/${sup.value}/open-invoices` + (rid ? `?receipt=${rid}` : ''))).json();
    body.innerHTML = '';
    if(!rows.length) placeholder('No outstanding invoices; receipt will be held on account.');
    rows.forEach(r => body.insertAdjacentHTML('beforeend',
      `<tr><td>${esc(r.invoice_no)}</td><td>${r.invoice_date}</td><td>${r.due_date}</td><td class="num">${fmt(r.balance)}</td>
       <td><input type="number" step="0.01" min="0" max="${r.balance}" data-bal="${r.balance}" name="alloc[${r.id}]" value="${r.current > 0 ? r.current : ''}" class="form-control form-control-sm"></td></tr>`));
    body.querySelectorAll('input').forEach(i => i.addEventListener('input', totals)); totals();
  }
  sup.addEventListener('change', load);
  amt.addEventListener('input', totals);
  document.getElementById('rcpAuto').addEventListener('click', () => {
    let left = parseFloat(amt.value)||0;
    inputs().forEach(i => { const v = Math.min(left, parseFloat(i.dataset.bal)); i.value = v>0 ? v.toFixed(2) : ''; left -= v>0?v:0; });
    totals();
  });
  modal.addEventListener('show.bs.modal', async e => {
    const b = e.relatedTarget, d = b && b.dataset.edit ? JSON.parse(b.dataset.edit) : null;
    f.reset(); f.querySelector('.form-errors').classList.add('d-none');
    rid = d ? d.id : null;
    f.action = d ? d.url : @json(route('receipts.store'));
    f.querySelector('[name=_method]').disabled = !d;
    modal.querySelector('.modal-title').textContent = d ? 'Edit Receipt' : "Capture Creditor's Receipt (Payment)";
    placeholder('Select a supplier.'); totals();
    if (d) {
      Object.entries(d.values).forEach(([k, v]) => { if (f.elements[k]) f.elements[k].value = v ?? ''; });
      await load();
    }
  });
})();
</script>
@endpush
