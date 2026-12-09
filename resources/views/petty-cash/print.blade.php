@extends('layouts.print')
@php $title = $approved ? 'Petty cash voucher' : 'Cash requisition voucher'; @endphp
@section('title', $title.' '.$v->pcv_no)
@section('content')
<h1>{{ config('hospital.name') }}</h1>
<h2>{{ $title }}</h2>

<table>
    <tr><th style="width:18%">Voucher no.</th><td>{{ $v->pcv_no }}</td><th style="width:18%">Date</th><td>{{ $v->pcv_date->format('d M Y') }}</td></tr>
    <tr><th>Payee</th><td>{{ optional($v->payee)->name }}</td><th>Payment type</th><td>{{ $v->payment_type === 'mpesa' ? 'M-Pesa' : 'Cash' }} ({{ optional($v->cashbook)->name }})</td></tr>
    <tr><th>Supplier</th><td>{{ $supplierName }}</td><th>LPO no.</th><td>{{ $v->lpo_no }}</td></tr>
    <tr><th>Purpose</th><td colspan="3">{{ $v->purpose }}</td></tr>
</table>

@if ($v->receipts->isNotEmpty())
<h3 style="font-size:13px;margin:12px 0 0">Receipts</h3>
<table>
    <thead><tr><th>Reference</th><th>Date</th><th>Description</th><th class="num">Amount</th><th>ETR receipt</th><th>eTIMS scanned</th></tr></thead>
    <tbody>
    @foreach ($v->receipts as $r)
        <tr><td>{{ $r->receipt_ref }}</td><td>{{ $r->receipt_date ? \Illuminate\Support\Carbon::parse($r->receipt_date)->format('d M Y') : '' }}</td><td>{{ $r->description }}</td>
            <td class="num">{{ number_format($r->amount, 2) }}</td><td>{{ $r->etr_receipt ? 'Yes' : 'No' }}</td><td>{{ $r->etims_scanned ? 'Yes' : 'No' }}</td></tr>
    @endforeach
    </tbody>
    <tfoot><tr class="total-row"><td colspan="3"><strong>Receipts total</strong></td><td class="num"><strong>{{ number_format($v->receipts_total, 2) }}</strong></td><td colspan="2"></td></tr></tfoot>
</table>

<h3 style="font-size:13px;margin:12px 0 0">Cost centres</h3>
<table>
    <thead><tr><th>Cost centre</th><th>Expense account</th><th>Description</th><th class="num">Amount</th></tr></thead>
    <tbody>
    @foreach ($v->allocations as $a)
        <tr><td>{{ optional($a->costCenter)->name }}</td><td>{{ optional($a->account)->code }} {{ optional($a->account)->name }}</td><td>{{ $a->description }}</td><td class="num">{{ number_format($a->amount, 2) }}</td></tr>
    @endforeach
    </tbody>
    <tfoot><tr class="total-row"><td colspan="3"><strong>Total</strong></td><td class="num"><strong>{{ number_format($v->allocations->sum('amount'), 2) }}</strong></td></tr></tfoot>
</table>
@endif

<div class="box">
    <table style="margin:0">
        <tr><td>Amount issued</td><td class="num"><strong>{{ number_format($v->amount, 2) }}</strong></td></tr>
        @if ($v->receipts->isNotEmpty())
            <tr><td>Receipts total</td><td class="num">{{ number_format($v->receipts_total, 2) }}</td></tr>
            @if ($v->refund_amount > 0)<tr><td>Cash returned by the payee</td><td class="num">{{ number_format($v->refund_amount, 2) }}</td></tr>@endif
            @if ($v->reimbursement_amount > 0)<tr><td>Reimbursement due to the payee ({{ $v->reimbursement_paid ? 'paid from the cashbook' : 'owed' }})</td><td class="num">{{ number_format($v->reimbursement_amount, 2) }}</td></tr>@endif
        @endif
    </table>
</div>

<div class="sign">
    <div>Prepared by: <strong>{{ $preparedBy }}</strong><br><span class="muted small">{{ $v->created_at ? $v->created_at->format('d M Y H:i') : '' }}</span></div>
    @if ($approved)
        <div>Approved by: <strong>{{ $approvedBy }}</strong><br><span class="muted small">{{ \Illuminate\Support\Carbon::parse($v->verified_at)->format('d M Y H:i') }}</span></div>
    @endif
</div>
@endsection
