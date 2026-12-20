@extends('layouts.print')
@section('title', 'Cashier shift report '.$s->shift_no)
@section('content')
<h1>{{ config('hospital.name') }}</h1>
<h2>Cashier shift report</h2>

<table>
    <tr><th style="width:18%">Report no.</th><td>{{ $s->shift_no }}</td><th style="width:18%">Date</th><td>{{ $s->shift_date->format('d M Y') }}</td></tr>
    <tr><th>Cashier</th><td>{{ optional($s->cashier)->name }}{{ optional($s->cashier)->staff_no ? ' ('.$s->cashier->staff_no.')' : '' }}</td><th>Shift</th><td>{{ $s->shift }}</td></tr>
    @if ($s->notes)<tr><th>Notes</th><td colspan="3">{{ $s->notes }}</td></tr>@endif
    @if ($journalNo)<tr><th>GL journal</th><td colspan="3">{{ $journalNo }}</td></tr>@endif
</table>

<table>
    <thead><tr><th>Payment method</th><th class="num">Received</th><th class="num">Refunds</th><th class="num">Net</th></tr></thead>
    <tbody>
        <tr><td>Cash</td><td class="num">{{ number_format($s->cash_received, 2) }}</td><td class="num">{{ number_format($s->cash_refunds, 2) }}</td><td class="num">{{ number_format($s->cash_net, 2) }}</td></tr>
        <tr><td>M-Pesa</td><td class="num">{{ number_format($s->mpesa_received, 2) }}</td><td class="num">{{ number_format($s->mpesa_refunds, 2) }}</td><td class="num">{{ number_format($s->mpesa_net, 2) }}</td></tr>
        <tr><td>Credit cards</td><td class="num">{{ number_format($s->card_received, 2) }}</td><td class="num"></td><td class="num">{{ number_format($s->card_received, 2) }}</td></tr>
        <tr><td>Cheques</td><td class="num">{{ number_format($s->cheque_received, 2) }}</td><td class="num"></td><td class="num">{{ number_format($s->cheque_received, 2) }}</td></tr>
        <tr><td>EFT / RTGS / money transfers</td><td class="num">{{ number_format($s->eft_received, 2) }}</td><td class="num"></td><td class="num">{{ number_format($s->eft_received, 2) }}</td></tr>
    </tbody>
    <tfoot><tr class="total-row"><td colspan="3"><strong>Total collected (net of refunds)</strong></td><td class="num"><strong>{{ number_format($s->total, 2) }}</strong></td></tr></tfoot>
</table>

<div class="sign">
    <div>Cashier: <strong>{{ optional($s->cashier)->name }}</strong><br><span class="muted small">Signature</span></div>
    <div>Prepared by: <strong>{{ $preparedBy }}</strong><br><span class="muted small">{{ $s->created_at ? $s->created_at->format('d M Y H:i') : '' }}</span></div>
    <div>Verified by: <strong>{{ $verifiedBy }}</strong><br><span class="muted small">{{ $s->verified_at ? \Illuminate\Support\Carbon::parse($s->verified_at)->format('d M Y H:i') : ($s->status === 'cancelled' ? 'Cancelled' : 'Not yet verified') }}</span></div>
</div>
@endsection
