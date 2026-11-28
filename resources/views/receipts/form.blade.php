@extends('layouts.app')
@section('title','Capture Receipt')
@section('content')
<h4>Capture Creditor's Receipt (Payment)</h4>
<form method="post" action="{{ route('receipts.store') }}" class="card card-body">@csrf
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label">Supplier</label><select id="supplier" name="supplier_id" class="form-select" required><option value="">Select…</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Payment date</label><input type="date" name="payment_date" class="form-control" value="{{ old('payment_date',now()->toDateString()) }}" required></div>
    <div class="col-md-2"><label class="form-label">Amount</label><input type="number" step="0.01" min="0.01" id="amount" name="amount" class="form-control" value="{{ old('amount') }}" required></div>
    <div class="col-md-4"><label class="form-label">Paid from (cash/bank account)</label><select name="account_id" class="form-select" required>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(old('account_id')==$a->id)>{{ $a->code }} – {{ $a->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label">Method</label><select name="method" class="form-select">@foreach(['Bank','Cash','Cheque','Mobile Money','Other'] as $m)<option @selected(old('method')==$m)>{{ $m }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label">Reference</label><input name="reference" class="form-control" value="{{ old('reference') }}"></div>
    <div class="col-md-5"><label class="form-label">Notes</label><input name="notes" class="form-control" value="{{ old('notes') }}"></div>
  </div>
  <hr>
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0">Allocate to outstanding invoices</h6>
    <button type="button" id="auto" class="btn btn-sm btn-outline-secondary">Auto-allocate (oldest first)</button>
  </div>
  <table class="table table-sm bg-white" id="tbl"><thead><tr><th>Invoice #</th><th>Date</th><th>Due</th><th class="num">Balance</th><th style="width:160px">Allocate</th></tr></thead><tbody><tr><td colspan="5" class="text-muted">Select a supplier.</td></tr></tbody></table>
  <div class="text-end small">Allocated: <strong id="alloc">0.00</strong> &nbsp; Unallocated (on account): <strong id="unalloc">0.00</strong></div>
  <div class="mt-3"><button class="btn btn-primary">Save receipt</button> <a class="btn btn-link" href="{{ route('receipts.index') }}">Cancel</a></div>
</form>
@endsection
@push('scripts')
<script>
const sup = document.getElementById('supplier'), amt = document.getElementById('amount'), body = document.querySelector('#tbl tbody');
const fmt = n => Number(n).toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
const inputs = () => [...body.querySelectorAll('input[data-bal]')];
function totals(){
  const a = inputs().reduce((s,i)=>s+(parseFloat(i.value)||0),0);
  document.getElementById('alloc').textContent = fmt(a);
  document.getElementById('unalloc').textContent = fmt((parseFloat(amt.value)||0)-a);
}
sup.addEventListener('change', async () => {
  body.innerHTML = '';
  if(!sup.value){ body.innerHTML='<tr><td colspan="5" class="text-muted">Select a supplier.</td></tr>'; return; }
  const rows = await (await fetch(`/suppliers/${sup.value}/open-invoices`)).json();
  if(!rows.length) body.innerHTML = '<tr><td colspan="5" class="text-muted">No outstanding invoices; receipt will be held on account.</td></tr>';
  rows.forEach(r => body.insertAdjacentHTML('beforeend',
    `<tr><td>${r.invoice_no}</td><td>${r.invoice_date}</td><td>${r.due_date}</td><td class="num">${fmt(r.balance)}</td>
     <td><input type="number" step="0.01" min="0" max="${r.balance}" data-bal="${r.balance}" name="alloc[${r.id}]" class="form-control form-control-sm"></td></tr>`));
  body.querySelectorAll('input').forEach(i => i.addEventListener('input', totals)); totals();
});
amt.addEventListener('input', totals);
document.getElementById('auto').addEventListener('click', () => {
  let left = parseFloat(amt.value)||0;
  inputs().forEach(i => { const v = Math.min(left, parseFloat(i.dataset.bal)); i.value = v>0 ? v.toFixed(2) : ''; left -= v>0?v:0; });
  totals();
});
if(sup.value) sup.dispatchEvent(new Event('change'));
</script>
@endpush
