@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php $m = fn ($v) => $v === null ? 'Not set up' : number_format($v, 2); @endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Dashboard</h1><span class="text-muted">As at {{ $asAt }}</span>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card p-3 h-100 kpi">
        <div class="text-muted small">Insurance claims outstanding</div><div class="fs-4">{{ number_format($claimsOutstanding, 2) }}</div>
        <div class="small text-muted">This month: claimed {{ number_format($claimedThisMonth, 2) }}, received {{ number_format($receivedThisMonth, 2) }}@if ($discountedThisMonth > 0), discounted {{ number_format($discountedThisMonth, 2) }}@endif</div>
        @if ($insuranceLedger !== null && abs($insuranceLedger - $claimsOutstanding) > 0.005)<div class="small text-danger mt-1">Ledger balance is {{ number_format($insuranceLedger, 2) }}, {{ number_format(abs($insuranceLedger - $claimsOutstanding), 2) }} different from the claims.</div>@endif
    </div></div>
    <div class="col-md-3"><div class="card p-3 h-100 kpi"><div class="text-muted small">Payables balance</div><div class="fs-4">{{ $m($payables) }}</div><div class="small text-muted">Owed to suppliers (ledger)</div></div></div>
    <div class="col-md-3"><div class="card p-3 h-100 kpi"><div class="text-muted small">Other receivables</div><div class="fs-4">{{ $m($receivables) }}</div><div class="small text-muted">Owed by debtors (ledger)</div></div></div>
    <div class="col-md-3"><div class="card p-3 h-100 kpi"><div class="text-muted small">Petty cash on hand</div><div class="fs-4">{{ number_format($pettyOnHand, 2) }}</div>
        <div class="small text-muted">{{ $awaitingReceipts }} awaiting receipts, {{ $awaitingVerification }} awaiting verification</div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7"><div class="card p-3 h-100"><h2 class="h6">Claims and remittances, last 6 months</h2><div class="chart-box"><canvas id="ch-monthly" role="img" aria-label="Claims and remittances by month"></canvas></div></div></div>
    <div class="col-lg-5"><div class="card p-3 h-100"><h2 class="h6">Outstanding by insurance company</h2><div class="chart-box"><canvas id="ch-insurer" role="img" aria-label="Outstanding claims by insurance company"></canvas></div>
        @if (empty($charts['insurer']['data']))<div class="text-muted small">No outstanding claims.</div>@endif</div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4"><div class="card p-3 h-100"><h2 class="h6">Claims ageing</h2><div class="chart-box"><canvas id="ch-claim-age" role="img" aria-label="Outstanding claims by age"></canvas></div></div></div>
    <div class="col-lg-4"><div class="card p-3 h-100"><h2 class="h6">Petty cash spend this month by cost centre</h2><div class="chart-box"><canvas id="ch-spend" role="img" aria-label="Petty cash spend by cost centre"></canvas></div>
        @if (empty($charts['spend']['data']))<div class="text-muted small">No verified petty cash vouchers this month.</div>@endif</div></div>
    <div class="col-lg-4"><div class="card p-3 h-100"><h2 class="h6">Top suppliers owed</h2><div class="chart-box"><canvas id="ch-suppliers" role="img" aria-label="Largest supplier balances"></canvas></div>
        @if (empty($charts['suppliers']['data']))<div class="text-muted small">No supplier balances (or the trade payables control account is not set up).</div>@endif</div></div>
</div>

<div class="row g-3">
    <div class="col-lg-4"><div class="card p-3 h-100"><h2 class="h6">Other receivables ageing</h2><div class="chart-box"><canvas id="ch-rec-age" role="img" aria-label="Other receivables by age"></canvas></div></div></div>
    <div class="col-lg-4"><div class="card p-3 h-100"><h2 class="h6">Cashbook balances</h2>
        <table class="table table-sm mb-0"><tbody>
        @forelse ($cashbooks as $c)<tr><td>{{ $c['name'] }}</td><td class="num">{{ number_format($c['balance'], 2) }}</td></tr>@empty<tr><td class="text-muted">No cashbooks yet.</td></tr>@endforelse
        </tbody></table></div></div>
    <div class="col-lg-4"><div class="card p-3 h-100"><h2 class="h6">Needs attention</h2>
        <ul class="list-unstyled mb-0">
            <li><a href="{{ route('petty-cash.index', ['status' => 'receipts_submitted']) }}">{{ $awaitingVerification }} petty cash vouchers to verify</a></li>
            <li><a href="{{ route('petty-cash.index', ['status' => 'requested']) }}">{{ $awaitingReceipts }} petty cash vouchers awaiting receipts</a></li>
            <li><a href="{{ route('claims.batches.index', ['status' => 'pending']) }}">{{ $pendingBatches }} Excel uploads not yet posted</a></li>
        </ul>
        @foreach ($petty as $p)<div class="small text-muted mt-2">{{ $p['name'] }}: ledger {{ number_format($p['balance'], 2) }}, expected on hand {{ number_format($p['on_hand'], 2) }}</div>@endforeach
    </div></div>
</div>

@if ($staff)
<div class="row g-3 mt-0 mb-3">
    <div class="col-lg-4"><div class="card p-3 h-100"><h2 class="h6">Staff</h2>
        <div class="fs-4">{{ number_format($staff['total']) }} <span class="fs-6 text-muted">active</span></div>
        <table class="table table-sm mb-2 mt-2"><tbody>
            <tr><td>Male</td><td class="num">{{ $staff['male'] }}</td><td class="num text-muted">{{ $staff['total'] ? round($staff['male'] / $staff['total'] * 100) : 0 }}%</td></tr>
            <tr><td>Female</td><td class="num">{{ $staff['female'] }}</td><td class="num text-muted">{{ $staff['total'] ? round($staff['female'] / $staff['total'] * 100) : 0 }}%</td></tr>
            @if ($staff['unknown'])<tr><td>Gender not recorded</td><td class="num">{{ $staff['unknown'] }}</td><td class="num text-muted">{{ round($staff['unknown'] / $staff['total'] * 100) }}%</td></tr>@endif
        </tbody></table>
        <div class="chart-box"><canvas id="ch-gender" role="img" aria-label="Active staff by gender"></canvas></div>
        <div class="small text-muted mt-2">{{ $staff['inactive'] }} inactive (left or suspended) not counted.</div></div></div>
    <div class="col-lg-8"><div class="card p-3 h-100"><h2 class="h6">Staff by department and gender</h2><div class="chart-box" style="height:300px"><canvas id="ch-dept-gender" role="img" aria-label="Active staff by department, male and female"></canvas></div></div></div>
</div>
@endif

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const C = @json($charts);
    const palette = ['#1f6f8b', '#2e9d8f', '#e0a030', '#c8553d', '#6c7a89', '#7a5fa3', '#3f8f4f', '#9aa5ad'];
    const money = v => Number(v).toLocaleString('en-KE', {maximumFractionDigits: 0});
    Chart.defaults.font.family = "'IBM Plex Sans', system-ui, sans-serif";
    const base = {responsive: true, maintainAspectRatio: false};
    const axis = {ticks: {callback: money}};

    new Chart('ch-monthly', {type: 'bar', data: {labels: C.monthly.labels, datasets: [
        {label: 'Claims', data: C.monthly.claims, backgroundColor: '#1f6f8b'}, {label: 'Remittances', data: C.monthly.remittances, backgroundColor: '#2e9d8f'}]},
        options: {...base, scales: {y: axis}}});
    new Chart('ch-insurer', {type: 'bar', data: {labels: C.insurer.labels, datasets: [{label: 'Outstanding', data: C.insurer.data, backgroundColor: '#1f6f8b'}]},
        options: {...base, indexAxis: 'y', plugins: {legend: {display: false}}, scales: {x: axis}}});
    const ageLabels = ['0-30 days', '31-60 days', '61-90 days', 'Over 90 days'], ageColors = ['#2e9d8f', '#e0a030', '#d9822b', '#c8553d'];
    new Chart('ch-claim-age', {type: 'doughnut', data: {labels: ageLabels, datasets: [{data: C.claimAgeing, backgroundColor: ageColors}]}, options: base});
    new Chart('ch-rec-age', {type: 'doughnut', data: {labels: ageLabels, datasets: [{data: C.receivableAgeing, backgroundColor: ageColors}]}, options: base});
    new Chart('ch-spend', {type: 'doughnut', data: {labels: C.spend.labels, datasets: [{data: C.spend.data, backgroundColor: palette}]}, options: base});
    @if ($staff)
    const S = @json($staff['chart']);
    new Chart('ch-gender', {type: 'doughnut', data: {labels: ['Male', 'Female', 'Not recorded'], datasets: [{data: S.genders, backgroundColor: ['#1f6f8b', '#c8553d', '#9aa5ad']}]}, options: base});
    new Chart('ch-dept-gender', {type: 'bar', data: {labels: S.depts.labels, datasets: [
        {label: 'Male', data: S.depts.male, backgroundColor: '#1f6f8b'}, {label: 'Female', data: S.depts.female, backgroundColor: '#c8553d'}, {label: 'Not recorded', data: S.depts.unknown, backgroundColor: '#9aa5ad'}]},
        options: {...base, scales: {x: {stacked: true}, y: {stacked: true, ticks: {precision: 0}}}}});
    @endif
    new Chart('ch-suppliers', {type: 'bar', data: {labels: C.suppliers.labels, datasets: [{label: 'Owed', data: C.suppliers.data, backgroundColor: '#c8553d'}]},
        options: {...base, indexAxis: 'y', plugins: {legend: {display: false}}, scales: {x: axis}}});
</script>
@endpush
@endsection
