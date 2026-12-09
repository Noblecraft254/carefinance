@extends('layouts.app')
@section('title', 'Capture claims')
@section('content')
<h1 class="h4 mb-1">Capture claims</h1>
<p class="text-muted">One insurance company per entry. Add a row for each patient and service. The whole entry is posted as one claim batch.</p>

@php
    $row = function ($i, $r = []) {
        $v = fn ($k, $d = '') => e($r[$k] ?? $d);
        return '<tr class="crow">'
            .'<td><input type="date" class="form-control form-control-sm" name="rows['.$i.'][claim_date]" value="'.$v('claim_date', now()->toDateString()).'" aria-label="Invoice date"></td>'
            .'<td><input class="form-control form-control-sm pno" name="rows['.$i.'][pno]" value="'.$v('pno').'" aria-label="Patient number"></td>'
            .'<td><input class="form-control form-control-sm pname" name="rows['.$i.'][pname]" value="'.$v('pname').'" aria-label="Patient name"></td>'
            .'<td><input class="form-control form-control-sm" name="rows['.$i.'][invoice_no]" value="'.$v('invoice_no').'" aria-label="Invoice number"></td>'
            .'<td><input class="form-control form-control-sm" name="rows['.$i.'][service]" value="'.$v('service').'" aria-label="Scheme or service"></td>'
            .'<td><input class="form-control form-control-sm" name="rows['.$i.'][account_no]" value="'.$v('account_no').'" aria-label="Scheme account number"></td>'
            .'<td><input type="number" step="0.01" min="0" class="form-control form-control-sm num amt" name="rows['.$i.'][amount]" value="'.$v('amount').'" aria-label="Amount"></td>'
            .'<td><button type="button" class="btn btn-sm btn-outline-secondary rm" aria-label="Remove row">Remove</button></td></tr>';
    };
    $rows = old('rows', [[], [], []]);
@endphp

<form method="POST" action="{{ route('claims.store') }}" id="cform">
    @csrf
    <div class="card p-3 mb-3" style="max-width:520px">
        <label class="form-label" for="c-ins">Insurance company</label>
        <select id="c-ins" class="form-select" name="insurance_id" required><option value="">Choose insurance company</option>
            @foreach ($insurances as $i)<option value="{{ $i->id }}" @selected(old('insurance_id') == $i->id)>{{ $i->iname }}</option>@endforeach
        </select>
    </div>

    <div class="card p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h6 mb-0">Claims</h2>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="add">Add row</button>
        </div>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0" style="min-width:980px">
            <thead><tr><th style="width:140px">Invoice date</th><th style="width:130px">Patient no.</th><th>Patient name</th><th style="width:140px">Invoice no.</th><th>Scheme / service</th><th style="width:130px">Account no.</th><th style="width:130px" class="num">Amount</th><th></th></tr></thead>
            <tbody id="cbody">@foreach ($rows as $i => $r){!! $row($i, $r) !!}@endforeach</tbody>
            <tfoot><tr class="fw-semibold"><td colspan="6">Total <span class="text-muted fw-normal" id="ccount"></span></td><td class="num" id="ctotal">0.00</td><td></td></tr></tfoot>
        </table></div>
        <div class="form-text">Empty rows are ignored. A patient number that is new needs a name, and it is added to the patient list.</div>
    </div>
    <button class="btn btn-primary">Post claims</button>
</form>

<template id="ctpl"><table><tbody>{!! $row('__i__') !!}</tbody></table></template>

@push('scripts')
<script>
    let idx = document.querySelectorAll('.crow').length;
    const fmt = n => n.toLocaleString('en-KE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const form = document.getElementById('cform');

    function totals() {
        let t = 0, n = 0;
        document.querySelectorAll('.crow').forEach(r => { const a = parseFloat(r.querySelector('.amt').value) || 0; if (a > 0) { t += a; n++; } });
        document.getElementById('ctotal').textContent = fmt(t);
        document.getElementById('ccount').textContent = n ? '(' + n + ' claim' + (n > 1 ? 's' : '') + ')' : '';
    }
    document.getElementById('add').addEventListener('click', () => {
        const rows = document.querySelectorAll('.crow'), last = rows[rows.length - 1];
        const html = document.getElementById('ctpl').innerHTML.replaceAll('__i__', idx++).replace(/^\s*<table>\s*<tbody>/, '').replace(/<\/tbody>\s*<\/table>\s*$/, '');
        const tmp = document.createElement('tbody'); tmp.innerHTML = html;
        const fresh = tmp.children[0];
        if (last) fresh.querySelector('input[type=date]').value = last.querySelector('input[type=date]').value;   // same invoice date as the row above
        document.getElementById('cbody').append(fresh);
        fresh.querySelector('.pno').focus();
    });
    form.addEventListener('input', e => { if (e.target.classList.contains('amt')) totals(); });
    form.addEventListener('click', e => {
        if (e.target.classList.contains('rm')) { const tr = e.target.closest('tr'); if (tr.parentElement.children.length > 1) { tr.remove(); totals(); } }
    });
    // Existing patient: fill the name from the patient list.
    form.addEventListener('focusout', async e => {
        if (!e.target.classList.contains('pno') || !e.target.value.trim()) return;
        const name = e.target.closest('tr').querySelector('.pname');
        try {
            const r = await fetch(@json(route('patients.lookup')) + '?pno=' + encodeURIComponent(e.target.value.trim()));
            const d = await r.json();
            if (d.found) { name.value = d.pname || name.value; name.placeholder = ''; }
            else { name.placeholder = 'New patient: enter name'; }
        } catch (err) {}
    });
    totals();
</script>
@endpush
@endsection
