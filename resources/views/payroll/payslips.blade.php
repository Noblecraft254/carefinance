@extends('layouts.print')
@section('title', 'Payslips '.$run->period->format('F Y'))
@section('content')
@php $f = fn ($n) => number_format((float) $n, 2); @endphp
@foreach ($slips as $s)
<div style="{{ ! $loop->last ? 'page-break-after:always;' : '' }}margin-bottom:28px">
    <h1>{{ config('hospital.name') }}</h1>
    <h2>Payslip for {{ $run->period->format('F Y') }}</h2>
    <table>
        <tr><th style="width:16%">Staff no.</th><td>{{ $s->staff_no }}</td><th style="width:16%">Name</th><td>{{ $s->name }}</td></tr>
        <tr><th>Job title</th><td>{{ $s->job_title }}</td><th>ID number</th><td>{{ $s->id_number }}</td></tr>
        <tr><th>KRA PIN</th><td>{{ $s->kra_pin }}</td><th>NSSF no.</th><td>{{ $s->nssf_no }}</td></tr>
        <tr><th>SHA no.</th><td>{{ $s->sha_no }}</td><th>Paid to</th><td>{{ $s->pay_to }}</td></tr>
    </table>
    @if ($s->note)<div class="muted small">{{ $s->note }}</div>@endif
    <div style="display:flex;gap:24px">
        <div style="flex:1"><table><thead><tr><th>Earnings</th><th class="num">Amount</th></tr></thead><tbody>
            @foreach ($s->lines()->where('kind', 'earning') as $l)<tr><td>{{ $l->label }}{{ ! $l->taxable && $l->label !== 'Basic salary' ? ' (not taxed)' : '' }}</td><td class="num">{{ $f($l->amount) }}</td></tr>@endforeach
            </tbody><tfoot><tr class="total-row"><td><strong>Total earnings</strong></td><td class="num"><strong>{{ $f($s->gross + $s->nontaxable_earnings) }}</strong></td></tr></tfoot></table></div>
        <div style="flex:1"><table><thead><tr><th>Deductions</th><th class="num">Amount</th></tr></thead><tbody>
            <tr><td>NSSF</td><td class="num">{{ $f($s->nssf) }}</td></tr><tr><td>SHIF</td><td class="num">{{ $f($s->shif) }}</td></tr><tr><td>Affordable Housing Levy</td><td class="num">{{ $f($s->housing) }}</td></tr><tr><td>PAYE</td><td class="num">{{ $f($s->paye) }}</td></tr>
            @foreach ($s->lines()->whereIn('kind', ['deduction', 'loan']) as $l)<tr><td>{{ $l->label }}</td><td class="num">{{ $f($l->amount) }}</td></tr>@endforeach
            </tbody><tfoot><tr class="total-row"><td><strong>Total deductions</strong></td><td class="num"><strong>{{ $f($s->nssf + $s->shif + $s->housing + $s->paye + $s->other_deductions + $s->loan_deductions) }}</strong></td></tr></tfoot></table></div>
    </div>
    <table><tr class="total-row"><td><strong>NET PAY</strong></td><td class="num"><strong>{{ $f($s->net) }}</strong></td></tr></table>
    <div class="muted small">Taxable pay {{ $f($s->taxable_pay) }} | Tax charged {{ $f($s->tax_charged) }} | Relief {{ $f($s->personal_relief) }} | PAYE {{ $f($s->paye) }}</div>
</div>
@endforeach
@endsection
