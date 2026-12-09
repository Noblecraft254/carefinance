@extends('layouts.app')
@section('title', 'New discount')
@section('content')
<h1 class="h4 mb-1">New discount</h1>
<p class="text-muted">A discount is a credit note on one invoice. It reduces what the insurance company still owes on that claim.</p>

<div class="card p-3 mb-3" style="max-width:760px">
    <label class="form-label" for="inv">Invoice number</label>
    <div class="input-group">
        <input id="inv" class="form-control" placeholder="Type the invoice number" autocomplete="off">
        <button type="button" class="btn btn-outline-secondary" id="find">Find invoice</button>
    </div>
    <div id="matches" class="mt-3"></div>
</div>

<form method="POST" action="{{ route('discounts.store') }}" class="card p-3" style="max-width:760px" id="dform">
    @csrf
    <input type="hidden" name="claim_id" id="claim_id" value="{{ old('claim_id') }}">
    <div id="picked" class="alert alert-secondary py-2" style="display:none"></div>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label" for="d-date">Discount date</label><input id="d-date" type="date" class="form-control" name="discount_date" value="{{ old('discount_date', now()->toDateString()) }}" required></div>
        <div class="col-md-4"><label class="form-label" for="d-amt">Discount amount</label><input id="d-amt" type="number" step="0.01" min="0.01" class="form-control" name="amount" value="{{ old('amount') }}" required></div>
        <div class="col-md-4"><label class="form-label" for="d-reason">Reason</label><input id="d-reason" class="form-control" name="reason" value="{{ old('reason') }}"></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary" id="save" disabled>Post discount</button></div>
</form>

@push('scripts')
<script>
    const matches = document.getElementById('matches'), picked = document.getElementById('picked'), claimId = document.getElementById('claim_id'), save = document.getElementById('save');
    const fmt = n => Number(n).toLocaleString('en-KE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));

    function pick(c) {
        claimId.value = c.id; save.disabled = false; picked.style.display = '';
        picked.innerHTML = '<strong>' + esc(c.invoice_no) + '</strong> | ' + esc(c.insurer) + ' | ' + esc(c.patient) + ' | claimed ' + fmt(c.amount) + ' | outstanding <strong>' + fmt(c.outstanding) + '</strong>';
        const amt = document.getElementById('d-amt'); amt.max = c.outstanding;
    }
    async function find() {
        const v = document.getElementById('inv').value.trim(); if (!v) return;
        matches.textContent = 'Searching...';
        const r = await fetch(@json(route('discounts.lookup')) + '?invoice_no=' + encodeURIComponent(v)); const list = await r.json();
        if (!list.length) { matches.textContent = 'No open invoice found with that number.'; return; }
        matches.innerHTML = '';
        list.forEach(c => {
            const b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-outline-secondary w-100 text-start mb-2';
            b.textContent = c.invoice_no + ' | ' + c.date + ' | ' + c.insurer + ' | ' + c.patient + ' | outstanding ' + fmt(c.outstanding);
            b.addEventListener('click', () => { pick(c); matches.innerHTML = ''; }); matches.append(b);
        });
        if (list.length === 1) { pick(list[0]); matches.innerHTML = ''; }
    }
    document.getElementById('find').addEventListener('click', find);
    document.getElementById('inv').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); find(); } });
</script>
@endpush
@endsection
