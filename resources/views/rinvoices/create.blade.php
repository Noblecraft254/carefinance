@extends('layouts.app')
@section('title', 'New receivable invoice')
@section('content')
<h1 class="h4 mb-3">New receivable invoice</h1>
@php
    $accountOptions = function ($selected = '') use ($accounts) {
        $out = '<option value="">Revenue account</option><optgroup label="Income">';
        foreach ($accounts->where('type', 'income') as $a) $out .= '<option value="'.$a->id.'"'.($selected == $a->id ? ' selected' : '').'>'.e($a->code.' - '.$a->name).'</option>';
        $out .= '</optgroup><optgroup label="Other accounts">';
        foreach ($accounts->where('type', '!=', 'income') as $a) $out .= '<option value="'.$a->id.'"'.($selected == $a->id ? ' selected' : '').'>'.e($a->code.' - '.$a->name).'</option>';
        return $out.'</optgroup>';
    };
    $lineRow = function ($i, $l = []) use ($accountOptions) {
        return '<tr class="line-row"><td><select class="form-select form-select-sm" name="lines['.$i.'][account_id]" aria-label="Revenue account">'.$accountOptions($l['account_id'] ?? '').'</select></td>'
            .'<td><input class="form-control form-control-sm" name="lines['.$i.'][description]" value="'.e($l['description'] ?? '').'" aria-label="Line description"></td>'
            .'<td><input type="number" step="0.01" min="0" class="form-control form-control-sm num l-amt" name="lines['.$i.'][amount]" value="'.e($l['amount'] ?? '').'" aria-label="Line amount"></td>'
            .'<td><button type="button" class="btn btn-sm btn-outline-secondary rm" aria-label="Remove line">Remove</button></td></tr>';
    };
    $rows = old('lines', [[]]);
@endphp

<form method="POST" action="{{ route('rinvoices.store') }}" id="inv-form">
    @csrf
    <div class="card p-3 mb-3"><div class="row g-3">
        <div class="col-md-4"><label class="form-label" for="v-d">Debtor</label><select id="v-d" class="form-select" name="debtor_id" required><option value="">Choose</option>
            @foreach ($debtors as $d)<option value="{{ $d->id }}" @selected(old('debtor_id') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label" for="v-date">Invoice date</label><input id="v-date" type="date" class="form-control" name="invoice_date" value="{{ old('invoice_date', now()->toDateString()) }}" required></div>
        <div class="col-md-2"><label class="form-label" for="v-due">Due date</label><input id="v-due" type="date" class="form-control" name="due_date" value="{{ old('due_date') }}"></div>
        <div class="col-md-4"><label class="form-label" for="v-no">Invoice no. (blank for automatic)</label><input id="v-no" class="form-control" name="invoice_no" value="{{ old('invoice_no') }}"></div>
        <div class="col-12"><label class="form-label" for="v-desc">Description</label><input id="v-desc" class="form-control" name="description" value="{{ old('description') }}"></div>
    </div></div>

    <div class="card p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h6 mb-0">Invoice lines</h2><button type="button" class="btn btn-sm btn-outline-secondary" id="add-line">Add line</button></div>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Revenue account</th><th>Description</th><th style="width:160px" class="num">Amount</th><th></th></tr></thead>
            <tbody id="line-body">@foreach ($rows as $i => $l){!! $lineRow($i, $l) !!}@endforeach</tbody>
            <tfoot><tr class="fw-semibold"><td colspan="2">Total</td><td class="num" id="l-total">0.00</td><td></td></tr></tfoot>
        </table></div>
    </div>
    <button class="btn btn-primary">Post invoice</button>
</form>

<template id="line-tpl"><table><tbody>{!! $lineRow('__i__') !!}</tbody></table></template>
@push('scripts')
<script>
    let idx = document.querySelectorAll('.line-row').length;
    const fmt = n => n.toLocaleString('en-KE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const total = () => document.getElementById('l-total').textContent = fmt([...document.querySelectorAll('.l-amt')].reduce((s, i) => s + (parseFloat(i.value) || 0), 0));
    document.getElementById('add-line').addEventListener('click', () => {
        const html = document.getElementById('line-tpl').innerHTML.replaceAll('__i__', idx++).replace(/^\s*<table>\s*<tbody>/, '').replace(/<\/tbody>\s*<\/table>\s*$/, '');
        const tmp = document.createElement('tbody'); tmp.innerHTML = html; document.getElementById('line-body').append(...tmp.children);
    });
    const form = document.getElementById('inv-form');
    form.addEventListener('input', total);
    form.addEventListener('click', e => { if (e.target.classList.contains('rm')) { const tr = e.target.closest('tr'); if (tr.parentElement.children.length > 1) { tr.remove(); total(); } } });
    total();
</script>
@endpush
@endsection
