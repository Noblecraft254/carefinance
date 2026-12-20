@extends('layouts.app')
@section('title', $v->pcv_no)
@section('content')
@php [$label, $colour] = \App\Models\PettyCashVoucher::STATUS_LABELS[$v->status]; @endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ $v->pcv_no }} <span class="badge text-bg-{{ $colour }} fs-6 align-middle">{{ $label }}</span></h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('petty-cash.index') }}">Back to vouchers</a>
        <a class="btn btn-outline-secondary" href="{{ route('petty-cash.print', $v) }}" data-dialog="{{ route('petty-cash.print', $v) }}" data-dialog-title="{{ $v->verified_at ? 'Petty cash voucher' : 'Cash requisition voucher' }} {{ $v->pcv_no }}">Print voucher</a>
        @if ($v->status === 'requested')
            <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editModal">Edit requisition</button>
        @endif
        @if ($v->isEditable())
            <form method="POST" action="{{ route('petty-cash.cancel', $v) }}" onsubmit="return confirm('Cancel {{ $v->pcv_no }}?')">@csrf <button class="btn btn-outline-danger">Cancel voucher</button></form>
        @endif
        @if ($v->status === 'verified')
            <form method="POST" action="{{ route('petty-cash.reverse', $v) }}" onsubmit="return confirm('Reverse {{ $v->pcv_no }}? This posts a reversing entry.')">@csrf <button class="btn btn-outline-danger">Reverse</button></form>
        @endif
    </div>
</div>

<div class="card p-3 mb-3"><div class="row g-3">
    <div class="col-md-3"><div class="text-muted small">Date</div>{{ $v->pcv_date->format('d M Y') }}</div>
    <div class="col-md-3"><div class="text-muted small">Payee</div>{{ optional($v->payee)->name }}</div>
    <div class="col-md-3"><div class="text-muted small">Paid by</div>{{ $v->payment_type === 'mpesa' ? 'M-Pesa' : 'Cash' }} from {{ optional($v->cashbook)->name }}</div>
    <div class="col-md-3"><div class="text-muted small">Amount issued</div><strong>{{ number_format($v->amount, 2) }}</strong></div>
    @if ($supplierName)<div class="col-md-3"><div class="text-muted small">Supplier</div>{{ $supplierName }}</div>@endif
    @if ($v->lpo_no)<div class="col-md-3"><div class="text-muted small">LPO</div>{{ $v->lpo_no }}</div>@endif
    @if ($v->purpose)<div class="col-md-6"><div class="text-muted small">Purpose</div>{{ $v->purpose }}</div>@endif
</div></div>

@if ($v->isEditable())
<form method="POST" action="{{ route('petty-cash.receipts', $v) }}" id="rcpt-form">
    @csrf
    <div class="card p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h6 mb-0">Receipts returned by the payee</h2>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="add-receipt">Add receipt</button>
        </div>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Reference</th><th style="width:150px">Date</th><th>Description</th><th style="width:140px" class="num">Amount</th><th class="text-center">ETR receipt?</th><th class="text-center">eTIMS scanned?</th><th></th></tr></thead>
            <tbody id="receipt-body">
                @php $rows = old('receipts', $v->receipts->map->only(['receipt_ref', 'receipt_date', 'description', 'amount', 'etr_receipt', 'etims_scanned'])->all()) ?: [[]]; @endphp
                @foreach ($rows as $i => $r) @include('petty-cash._receipt-row', ['i' => $i, 'r' => $r]) @endforeach
            </tbody>
            <tfoot><tr class="fw-semibold"><td colspan="3">Receipts total</td><td class="num" id="r-total">0.00</td><td colspan="3"></td></tr></tfoot>
        </table></div>
    </div>

    <div class="card p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h6 mb-0">Attach to cost centres</h2>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="add-alloc">Add cost centre</button>
        </div>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Cost centre</th><th>Expense account</th><th>Description</th><th style="width:140px" class="num">Amount</th><th></th></tr></thead>
            <tbody id="alloc-body">
                @php $arows = old('allocations', $v->allocations->map->only(['cost_center_id', 'account_id', 'description', 'amount'])->all()) ?: [[]]; @endphp
                @foreach ($arows as $i => $a) @include('petty-cash._alloc-row', ['i' => $i, 'a' => $a]) @endforeach
            </tbody>
            <tfoot><tr class="fw-semibold"><td colspan="3">Allocated</td><td class="num" id="a-total">0.00</td><td></td></tr></tfoot>
        </table></div>
        <div class="form-text">The allocation must equal the receipts total. The expense account is filled from the cost centre's default when it has one.</div>
    </div>

    <div class="card p-3 mb-3">
        <h2 class="h6">Settlement</h2>
        <div id="settle" class="mb-2"></div>
        <div class="form-check" id="reimb-box" style="display:none">
            <input class="form-check-input" type="checkbox" id="reimb" name="reimbursement_paid" value="1" @checked(old('reimbursement_paid', $v->reimbursement_paid ?? true))>
            <label class="form-check-label" for="reimb">Reimburse the payee now from {{ optional($v->cashbook)->name }}. Untick to leave it as an amount owed to the payee.</label>
        </div>
    </div>
    <button class="btn btn-primary">Submit for verification</button>
</form>

<template id="receipt-tpl"><table><tbody>@include('petty-cash._receipt-row', ['i' => '__i__', 'r' => []])</tbody></table></template>
<template id="alloc-tpl"><table><tbody>@include('petty-cash._alloc-row', ['i' => '__i__', 'a' => []])</tbody></table></template>

@push('scripts')
<script>
    const issued = {{ (float) $v->amount }};
    const fmt = n => n.toLocaleString('en-KE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    let rIndex = document.querySelectorAll('.receipt-row').length, aIndex = document.querySelectorAll('.alloc-row').length;

    function sum(sel) { return [...document.querySelectorAll(sel)].reduce((s, i) => s + (parseFloat(i.value) || 0), 0); }

    function recalc() {
        const r = sum('.r-amt'), rows = document.querySelectorAll('.a-amt');
        if (rows.length === 1 && !rows[0].dataset.touched) rows[0].value = r > 0 ? r.toFixed(2) : '';
        const a = sum('.a-amt'), diff = r - issued;
        document.getElementById('r-total').textContent = fmt(r);
        document.getElementById('a-total').textContent = fmt(a);
        let msg = 'Issued ' + fmt(issued) + ', spent ' + fmt(r) + '. ';
        if (r === 0) msg = 'Enter the receipts to see the settlement.';
        else if (diff < -0.004) msg += 'The payee returns ' + fmt(-diff) + ' in ' + @json($v->payment_type === 'mpesa' ? 'M-Pesa' : 'cash') + '.';
        else if (diff > 0.004) msg += 'The payee spent ' + fmt(diff) + ' of their own money and is owed it back.';
        else msg += 'Nothing to return or reimburse.';
        if (r > 0 && Math.abs(a - r) > 0.004) msg += ' Cost centre allocation differs from receipts by ' + fmt(Math.abs(a - r)) + '.';
        document.getElementById('settle').textContent = msg;
        document.getElementById('reimb-box').style.display = diff > 0.004 ? '' : 'none';
    }

    function addRow(tplId, bodyId, index) {
        const html = document.getElementById(tplId).innerHTML.replaceAll('__i__', index);
        const tmp = document.createElement('tbody'); tmp.innerHTML = html.replace(/^\s*<table>\s*<tbody>/, '').replace(/<\/tbody>\s*<\/table>\s*$/, '');
        document.getElementById(bodyId).append(...tmp.children);
    }

    document.getElementById('add-receipt').addEventListener('click', () => { addRow('receipt-tpl', 'receipt-body', rIndex++); recalc(); });
    document.getElementById('add-alloc').addEventListener('click', () => { addRow('alloc-tpl', 'alloc-body', aIndex++); recalc(); });

    document.getElementById('rcpt-form').addEventListener('input', e => {
        if (e.target.classList.contains('a-amt')) e.target.dataset.touched = '1';
        recalc();
    });
    document.getElementById('rcpt-form').addEventListener('change', e => {
        if (e.target.classList.contains('cc')) {
            const acc = e.target.selectedOptions[0]?.dataset.account, sel = e.target.closest('tr').querySelector('.acc');
            if (acc && !sel.value) sel.value = acc;
        }
    });
    document.getElementById('rcpt-form').addEventListener('click', e => {
        if (e.target.classList.contains('rm')) {
            const tr = e.target.closest('tr'), body = tr.parentElement;
            if (body.children.length > 1) { tr.remove(); recalc(); }
        }
    });
    recalc();
</script>
@endpush
@else
<div class="card p-3 mb-3">
    <h2 class="h6">Receipts</h2>
    <table class="table table-sm mb-0">
        <thead><tr><th>Reference</th><th>Date</th><th>Description</th><th class="num">Amount</th><th>ETR receipt</th><th>eTIMS scanned</th></tr></thead>
        <tbody>
        @foreach ($v->receipts as $r)<tr><td>{{ $r->receipt_ref }}</td><td>{{ $r->receipt_date ? \Illuminate\Support\Carbon::parse($r->receipt_date)->format('d M Y') : '' }}</td><td>{{ $r->description }}</td><td class="num">{{ number_format($r->amount, 2) }}</td><td>{{ $r->etr_receipt ? 'Yes' : 'No' }}</td><td>{{ $r->etims_scanned ? 'Yes' : 'No' }}</td></tr>@endforeach
        </tbody>
        <tfoot><tr class="fw-semibold"><td colspan="3">Total</td><td class="num">{{ number_format($v->receipts_total, 2) }}</td><td colspan="2"></td></tr></tfoot>
    </table>
</div>
<div class="card p-3 mb-3">
    <h2 class="h6">Cost centres</h2>
    <table class="table table-sm mb-0">
        <thead><tr><th>Cost centre</th><th>Expense account</th><th>Description</th><th class="num">Amount</th></tr></thead>
        <tbody>
        @foreach ($v->allocations as $a)<tr><td>{{ optional($a->costCenter)->name }}</td><td>{{ optional($a->account)->code }} {{ optional($a->account)->name }}</td><td>{{ $a->description }}</td><td class="num">{{ number_format($a->amount, 2) }}</td></tr>@endforeach
        </tbody>
    </table>
</div>
@if ($v->refund_amount > 0)<p>Cash returned by the payee: <strong>{{ number_format($v->refund_amount, 2) }}</strong></p>@endif
@if ($v->reimbursement_amount > 0)<p>Reimbursement to the payee: <strong>{{ number_format($v->reimbursement_amount, 2) }}</strong> ({{ $v->reimbursement_paid ? 'paid from the cashbook' : 'left as an amount owed' }})</p>@endif
@endif

@if ($v->status === 'requested')
<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('petty-cash.update', $v) }}" class="modal-content">
    @csrf @method('PUT')
    <div class="modal-header"><h2 class="modal-title h5">Edit requisition</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">@include('petty-cash._requisition-fields', ['v' => $v])</div>
    <div class="modal-footer"><button class="btn btn-primary">Save changes</button></div>
</form></div></div>
@endif
@endsection
