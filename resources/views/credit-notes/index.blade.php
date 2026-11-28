@extends('layouts.app')
@section('title','Credit Notes')
@section('content')
<div class="d-flex justify-content-between mb-3"><h4>Supplier Credit Notes</h4><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#cnModal">+ New Credit Note</button></div>
<form class="row g-2 mb-3">
  <div class="col-md-3"><select name="supplier_id" class="form-select"><option value="">All suppliers</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
  <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
  <div class="col-md-2"><select name="status" class="form-select"><option value="">Any status</option><option value="active" @selected(request('status')=='active')>Active</option><option value="reversed" @selected(request('status')=='reversed')>Reversed</option></select></div>
  <div class="col-md-2"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="CN no. / reason"></div>
  <div class="col"><button class="btn btn-outline-secondary">Filter</button></div>
</form>
<div class="card"><table class="table table-sm table-hover mb-0">
  <thead><tr><th>Date</th><th>Credit note #</th><th>Supplier</th><th>Applied to invoice</th><th>Reason</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
  @forelse($creditNotes as $c)
  <tr class="{{ $c->reversed_at ? 'text-muted' : '' }}">
    <td>{{ $c->note_date->format('d M Y') }}</td><td>{{ $c->credit_note_no }}</td><td>{{ $c->supplier->name }}</td>
    <td>{{ $c->invoice ? $c->invoice->invoice_no : 'On account' }}</td><td>{{ $c->reason }}</td>
    <td class="num {{ $c->reversed_at ? 'text-decoration-line-through' : '' }}">{{ number_format($c->amount,2) }}</td>
    <td>@if($c->reversed_at)<span class="badge bg-dark" title="{{ $c->reversal_reason }}">Reversed {{ $c->reversed_at->format('d M') }}</span>@else<span class="badge bg-success">Active</span>@endif</td>
    <td class="text-end text-nowrap">
      @unless($c->reversed_at)
      <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#cnModal"
        data-edit="{{ json_encode(['id'=>$c->id,'url'=>route('credit-notes.update',$c),'invoice_id'=>$c->invoice_id,'values'=>['supplier_id'=>$c->supplier_id,'account_id'=>$c->account_id,'note_date'=>$c->note_date->format('Y-m-d'),'amount'=>$c->amount,'reason'=>$c->reason]]) }}">Edit</button>
      <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#reverseModal" data-url="{{ route('credit-notes.reverse',$c) }}" data-label="credit note {{ $c->credit_note_no }}">Reverse</button>
      @endunless
    </td></tr>
  @empty<tr><td colspan="8" class="text-center text-muted py-3">No credit notes.</td></tr>@endforelse
</table></div>
<div class="mt-3">{{ $creditNotes->links() }}</div>

<div class="modal fade" id="cnModal" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content" method="post" action="{{ route('credit-notes.store') }}" data-ajax>@csrf
  <input type="hidden" name="_method" value="PUT" disabled>
  <div class="modal-header"><h5 class="modal-title">New Credit Note</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="alert alert-danger py-2 form-errors d-none"></div>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Supplier</label><select name="supplier_id" class="form-select" required><option value="">Select…</option>@foreach($suppliers->where('is_active', true) as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
      <div class="col-md-6"><label class="form-label">Apply to invoice <small class="text-muted">(optional)</small></label><select name="invoice_id" class="form-select"><option value="">— On account (not linked to an invoice) —</option></select></div>
      <div class="col-md-4"><label class="form-label">Credit note date</label><input type="date" name="note_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
      <div class="col-md-4"><label class="form-label">Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label">Expense / asset account (credited)</label><select name="account_id" class="form-select" required><option value="">Select…</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->code }} – {{ $a->name }}</option>@endforeach</select></div>
      <div class="col-12"><label class="form-label">Reason</label><input name="reason" class="form-control" maxlength="255" placeholder="e.g. returned goods, price adjustment"></div>
    </div>
  </div>
  <div class="modal-footer"><button class="btn btn-primary">Save</button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button></div>
</form></div></div>
@include('partials.reverse-modal')
@endsection
@push('scripts')
<script>
(() => {
  const m = document.getElementById('cnModal'), f = m.querySelector('form'), sup = f.elements.supplier_id, inv = f.elements.invoice_id;
  const fmt = n => Number(n).toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
  let cnId = null;
  async function load(selected){
    inv.length = 1; // keep the "On account" option
    if (!sup.value) return;
    const rows = await (await fetch(`/suppliers/${sup.value}/open-invoices` + (cnId ? `?credit_note=${cnId}` : ''))).json();
    rows.forEach(r => inv.add(new Option(`${r.invoice_no} · ${r.invoice_date} · available ${fmt(r.balance)}`, r.id)));
    if (selected) inv.value = selected;
  }
  sup.addEventListener('change', () => load());
  m.addEventListener('show.bs.modal', async e => {
    const b = e.relatedTarget, d = b && b.dataset.edit ? JSON.parse(b.dataset.edit) : null;
    f.reset(); f.querySelector('.form-errors').classList.add('d-none'); inv.length = 1;
    cnId = d ? d.id : null;
    f.action = d ? d.url : @json(route('credit-notes.store'));
    f.querySelector('[name=_method]').disabled = !d;
    m.querySelector('.modal-title').textContent = d ? 'Edit Credit Note' : 'New Credit Note';
    if (d) {
      Object.entries(d.values).forEach(([k, v]) => { if (f.elements[k]) f.elements[k].value = v ?? ''; });
      await load(d.invoice_id);
    }
  });
})();
</script>
@endpush
