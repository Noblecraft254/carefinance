@extends('layouts.app')
@section('title', 'New journal')
@section('content')
<h1 class="h4 mb-1">New manual journal</h1>
<p class="text-muted">Debits must equal credits. Insurance, payables and other receivables control accounts are not available here.</p>
@php
    $opts = function ($sel = '') use ($accounts, $controls) {
        $o = '<option value="">Choose account</option>';
        foreach ($accounts as $a) { if (in_array($a->id, $controls, true)) continue; $o .= '<option value="'.$a->id.'"'.($sel == $a->id ? ' selected' : '').'>'.e($a->code.' - '.$a->name).'</option>'; }
        return $o;
    };
    $row = fn ($i, $l = []) => '<tr class="jrow"><td><select class="form-select form-select-sm" name="lines['.$i.'][account_id]" aria-label="Account">'.$opts($l['account_id'] ?? '').'</select></td>'
        .'<td><input class="form-control form-control-sm" name="lines['.$i.'][description]" value="'.e($l['description'] ?? '').'" aria-label="Line description"></td>'
        .'<td><input type="number" step="0.01" min="0" class="form-control form-control-sm num dr" name="lines['.$i.'][debit]" value="'.e($l['debit'] ?? '').'" aria-label="Debit"></td>'
        .'<td><input type="number" step="0.01" min="0" class="form-control form-control-sm num cr" name="lines['.$i.'][credit]" value="'.e($l['credit'] ?? '').'" aria-label="Credit"></td>'
        .'<td><button type="button" class="btn btn-sm btn-outline-secondary rm" aria-label="Remove line">Remove</button></td></tr>';
    $rows = old('lines', [[], []]);
@endphp
<form method="POST" action="{{ route('journals.store') }}" id="jform">
    @csrf
    <div class="card p-3 mb-3"><div class="row g-3">
        <div class="col-md-3"><label class="form-label" for="j-date">Date</label><input id="j-date" type="date" class="form-control" name="journal_date" value="{{ old('journal_date', now()->toDateString()) }}" required></div>
        <div class="col-md-3"><label class="form-label" for="j-ref">Reference</label><input id="j-ref" class="form-control" name="reference" value="{{ old('reference') }}"></div>
        <div class="col-md-6"><label class="form-label" for="j-desc">Description</label><input id="j-desc" class="form-control" name="description" value="{{ old('description') }}" required></div>
    </div></div>
    <div class="card p-3 mb-3">
        <div class="d-flex justify-content-between mb-2"><h2 class="h6 mb-0">Lines</h2><button type="button" class="btn btn-sm btn-outline-secondary" id="add">Add line</button></div>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Account</th><th>Description</th><th style="width:150px" class="num">Debit</th><th style="width:150px" class="num">Credit</th><th></th></tr></thead>
            <tbody id="jbody">@foreach ($rows as $i => $l){!! $row($i, $l) !!}@endforeach</tbody>
            <tfoot><tr class="fw-semibold"><td colspan="2" id="jdiff"></td><td class="num" id="tdr">0.00</td><td class="num" id="tcr">0.00</td><td></td></tr></tfoot>
        </table></div>
    </div>
    <button class="btn btn-primary">Post journal</button>
</form>
<template id="jtpl"><table><tbody>{!! $row('__i__') !!}</tbody></table></template>
@push('scripts')
<script>
    let idx = document.querySelectorAll('.jrow').length;
    const fmt = n => n.toLocaleString('en-KE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const sum = s => [...document.querySelectorAll(s)].reduce((t, i) => t + (parseFloat(i.value) || 0), 0);
    function calc() { const d = sum('.dr'), c = sum('.cr'), x = d - c;
        document.getElementById('tdr').textContent = fmt(d); document.getElementById('tcr').textContent = fmt(c);
        document.getElementById('jdiff').textContent = Math.abs(x) < 0.005 ? (d > 0 ? 'Balanced' : '') : 'Out of balance by ' + fmt(Math.abs(x)); }
    document.getElementById('add').addEventListener('click', () => {
        const h = document.getElementById('jtpl').innerHTML.replaceAll('__i__', idx++).replace(/^\s*<table>\s*<tbody>/, '').replace(/<\/tbody>\s*<\/table>\s*$/, '');
        const t = document.createElement('tbody'); t.innerHTML = h; document.getElementById('jbody').append(...t.children); });
    const f = document.getElementById('jform');
    f.addEventListener('input', calc);
    f.addEventListener('click', e => { if (e.target.classList.contains('rm')) { const tr = e.target.closest('tr'); if (tr.parentElement.children.length > 2) { tr.remove(); calc(); } } });
    calc();
</script>
@endpush
@endsection
