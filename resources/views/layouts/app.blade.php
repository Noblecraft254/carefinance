<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Hospital Accounts')</title>
    @if (config('hospital.favicon'))<link rel="icon" href="{{ asset(config('hospital.favicon')) }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --ink:#16323a; --accent:#1f6f8b; --bg:#f4f6f7; --line:#dde3e6; }
        body { font-family:'IBM Plex Sans',system-ui,sans-serif; background:var(--bg); color:#1d2a2f; }
        .shell { display:flex; min-height:100vh; }
        .side { width:236px; background:var(--ink); color:#cfdde2; padding:1.25rem 0; flex-shrink:0; }
        .side .brand { padding:0 1.25rem 1.25rem; font-weight:600; color:#fff; font-size:1.05rem; }
        .side .group { padding:1rem 1.25rem .35rem; font-size:.78rem; color:#8fa9b2; }
        .side a { display:block; padding:.4rem 1.25rem; color:#cfdde2; text-decoration:none; }
        .side a:hover, .side a.active { background:rgba(255,255,255,.08); color:#fff; }
        .side a.soon { color:#6f8a93; pointer-events:none; }
        .side .toggle { display:flex; justify-content:space-between; align-items:center; width:100%; background:none; border:0; color:#e6eef1; text-align:left; padding:.55rem 1.25rem; font:inherit; font-weight:500; }
        .side .toggle:hover { background:rgba(255,255,255,.06); }
        .side .toggle::after { content:''; width:.45rem; height:.45rem; border-right:2px solid #8fa9b2; border-bottom:2px solid #8fa9b2; transform:rotate(-45deg); transition:transform .15s; }
        .side .toggle:not(.collapsed)::after { transform:rotate(45deg); }
        .side .toggle:focus-visible, .side a:focus-visible { outline:2px solid #fff; outline-offset:-2px; }
        .side .sub a { padding-left:2.1rem; font-size:.93rem; }
        .side .sub a.deep { padding-left:3rem; font-size:.88rem; }
        .side .sub .label { padding:.4rem 1.25rem .1rem 2.1rem; font-size:.78rem; color:#8fa9b2; }
        .chart-box { position:relative; height:240px; }
        .main { flex:1; padding:1.75rem 2rem; min-width:0; }
        .num { font-variant-numeric:tabular-nums; text-align:right; }
        .card { border:1px solid var(--line); border-radius:6px; }
        .btn-primary { background:var(--accent); border-color:var(--accent); }
        a:focus-visible, button:focus-visible, .form-control:focus, .form-select:focus { outline:2px solid var(--accent); outline-offset:2px; }
        @media (max-width: 800px) { .shell { flex-direction:column; } .side { width:100%; } }
    </style>
</head>
<body>
<div class="shell">
    <nav class="side" aria-label="Main menu">
        <div class="brand">@if (config('hospital.logo'))<img src="{{ asset(config('hospital.logo')) }}" alt="" style="height:28px" class="me-2">@endif{{ config('hospital.name') }}</div>
        @php
            $item = fn ($label, $route, $deep = false) => ['label' => $label, 'route' => $route, 'deep' => $deep];
            $payItems = collect(config('hospital.payables_menu', []))->filter(fn ($i) => \Illuminate\Support\Facades\Route::has($i['route']))->map(fn ($i) => $item($i['label'], $i['route']))->all();
            $menu = [
                ['id' => 'insurance', 'label' => 'Insurance', 'match' => ['insurances.*', 'claims.*', 'remittances.*', 'discounts.*', 'ledger.insurer', 'ledger.patient'], 'items' => [
                    $item('Insurance companies', 'insurances.index'), $item('Claims', 'claims.index'), $item('Claim batches', 'claims.batches.index'), $item('Remittances / receipts', 'remittances.index'),
                    $item('Discounts', 'discounts.index'), $item('Insurance ledger', 'ledger.insurer'), $item('Patient ledger', 'ledger.patient')]],
                ['id' => 'banking', 'label' => 'Banking', 'match' => ['banking.*'], 'items' => [
                    $item('Transfers', 'banking.transfers'), $item('Cashbook balances', 'banking.cashbooks'), $item('Cashbook ledger', 'banking.ledger')]],
                ['id' => 'petty', 'label' => 'Petty cash', 'match' => ['petty-cash.*'], 'items' => [
                    $item('Vouchers', 'petty-cash.index'), $item('Analysis report', 'petty-cash.analysis')]],
                ['id' => 'payables', 'label' => 'Payables', 'match' => array_merge(['payables.*'], array_column(config('hospital.payables_menu', []), 'route')), 'items' => array_merge($payItems, [
                    ['label' => 'Payables reports', 'heading' => true],
                    $item('List of suppliers', 'payables.suppliers', true), $item('Supplier statement', 'payables.statement', true), $item('Balances', 'payables.balances', true),
                    $item('Ageing analysis', 'payables.ageing', true), $item('Payment list', 'payables.payments', true)])],
                ['id' => 'receivables', 'label' => 'Receivables', 'match' => ['debtors.*', 'rinvoices.*', 'rreceipts.*', 'rcredit.*', 'receivables.*', 'ledger.debtor'], 'items' => [
                    $item('Debtors', 'debtors.index'), $item('Invoice', 'rinvoices.index'), $item('Receipt', 'rreceipts.index'), $item('Credit notes', 'rcredit.index'),
                    $item('Debtor statement', 'ledger.debtor'),
                    ['label' => 'Receivables reports', 'heading' => true],
                    $item('List of debtors', 'receivables.debtors', true), $item('Balances', 'receivables.balances', true),
                    $item('Ageing analysis', 'receivables.ageing', true), $item('Receipt list', 'receivables.receipts', true)]],
                ['id' => 'gl', 'label' => 'General ledger', 'match' => ['gl.*', 'journals.*', 'ledger.index'], 'items' => [
                    $item('Trial balance', 'gl.trial'), $item('Income statement', 'gl.income'), $item('Balance sheet', 'gl.balance'), $item('Cash flow', 'gl.cashflow'),
                    $item('Account statement', 'ledger.index'), $item('Journals', 'journals.index'), $item('Opening balances', 'journals.opening')]],
                ['id' => 'setup', 'label' => 'Setup', 'match' => ['settings.*', 'lookups.*'], 'items' => [
                    $item('Control accounts', 'settings.index'), ['label' => 'Cost centres', 'route' => 'lookups.index', 'param' => 'cost-centers'],
                    ['label' => 'Payees', 'route' => 'lookups.index', 'param' => 'payees'], ['label' => 'Cashbooks', 'route' => 'lookups.index', 'param' => 'cashbooks']]],
            ];
        @endphp
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
        <div id="sideMenu">
        @foreach ($menu as $g)
            @php $open = collect($g['match'])->contains(fn ($p) => request()->routeIs($p)); @endphp
            <button type="button" class="toggle {{ $open ? '' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#m-{{ $g['id'] }}" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="m-{{ $g['id'] }}">{{ $g['label'] }}</button>
            <div id="m-{{ $g['id'] }}" class="collapse sub {{ $open ? 'show' : '' }}" data-bs-parent="#sideMenu">
                @foreach ($g['items'] as $it)
                    @if (! empty($it['heading']))
                        <div class="label">{{ $it['label'] }}</div>
                    @elseif (\Illuminate\Support\Facades\Route::has($it['route']))
                        @php $url = isset($it['param']) ? route($it['route'], $it['param']) : route($it['route']); @endphp
                        <a href="{{ $url }}" class="{{ ! empty($it['deep']) ? 'deep' : '' }} {{ rtrim(request()->url(), '/') === rtrim($url, '/') ? 'active' : '' }}">{{ $it['label'] }}</a>
                    @endif
                @endforeach
            </div>
        @endforeach
        </div>
        <a href="#" class="soon">Payroll</a>
    </nav>
    <main class="main">
        @if (session('status')) <div class="alert alert-success py-2">{{ session('status') }}</div> @endif
        @if ($errors->any()) <div class="alert alert-danger py-2">@foreach (collect($errors->all())->take(12) as $e)<div>{{ $e }}</div>@endforeach @if ($errors->count() > 12)<div>and {{ $errors->count() - 12 }} more.</div>@endif</div> @endif
        @yield('content')
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
