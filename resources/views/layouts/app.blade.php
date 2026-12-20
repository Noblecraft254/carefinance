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
        .side .sub .subtoggle { padding:.45rem 1.25rem .45rem 2.1rem; font-size:.9rem; font-weight:500; color:#c5d5da; }
        .side .sub .subtoggle:not(.collapsed) { color:#fff; }
        .side .sub .label { padding:.4rem 1.25rem .1rem 2.1rem; font-size:.78rem; color:#8fa9b2; }
        .side .usr { margin-top:1.25rem; padding:1rem 1.25rem 0; border-top:1px solid rgba(255,255,255,.12); }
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
                ['id' => 'banking', 'label' => 'Banking', 'match' => ['banking.*', 'shifts.*'], 'items' => [
                    $item('Transfers', 'banking.transfers'), $item('Bank entries', 'banking.entries.index'), $item('Bank reconciliation', 'banking.recon.index'),
                    $item('Cashbook balances', 'banking.cashbooks'), $item('Cashbook ledger', 'banking.ledger'),
                    ['label' => 'Cashier', 'heading' => true],
                    $item('Shift reports', 'shifts.index', true), $item('Shift summary', 'shifts.summary', true)]],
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
                ['id' => 'payroll', 'label' => 'Payroll', 'match' => ['payroll.*'], 'items' => [
                    ['label' => 'Staff and payroll', 'heading' => true, 'match' => ['payroll.employees.*', 'payroll.loans.*', 'payroll.runs.*', 'payroll.remit.*', 'payroll.pay*']],
                    $item('Employees', 'payroll.employees.index'), $item('Staff loans and advances', 'payroll.loans.index'), $item('Payroll months', 'payroll.runs.index'), $item('Statutory remittances', 'payroll.remit.index'),
                    ['label' => 'Payroll reports', 'heading' => true, 'match' => ['payroll.reports.*']],
                    $item('Monthly schedule', 'payroll.reports.schedule', true), $item('Deductions report', 'payroll.reports.deductions', true), $item('Bank paying report', 'payroll.reports.bank', true), $item('PAYE schedule', 'payroll.reports.paye', true), $item('NSSF schedule', 'payroll.reports.nssf', true),
                    $item('SHIF schedule', 'payroll.reports.shif', true), $item('Housing levy schedule', 'payroll.reports.housing', true),
                    ['label' => 'Payroll settings', 'heading' => true, 'match' => ['payroll.settings', 'payroll.rates', 'payroll.items.*', 'payroll.departments.*', 'payroll.banks.*']],
                    $item('Accounts', 'payroll.settings', true), $item('Rates and PAYE scale', 'payroll.rates', true), $item('Allowances and deductions', 'payroll.items.index', true), $item('Departments', 'payroll.departments.index', true), $item('Banks', 'payroll.banks.index', true)]],
                ['id' => 'gl', 'label' => 'General ledger', 'match' => ['gl.*', 'journals.*', 'ledger.index'], 'items' => [
                    $item('Trial balance', 'gl.trial'), $item('Income statement', 'gl.income'), $item('Balance sheet', 'gl.balance'), $item('Cash flow', 'gl.cashflow'),
                    $item('Account statement', 'ledger.index'), $item('Journals', 'journals.index'), $item('Opening balances', 'journals.opening')]],
                ['id' => 'setup', 'label' => 'Setup', 'match' => ['settings.*', 'lookups.*', 'shifts.settings*', 'admin.*', 'account.*', 'roles.*'], 'items' => [
                    $item('Control accounts', 'settings.index'), ['label' => 'Cost centres', 'route' => 'lookups.index', 'param' => 'cost-centers'],
                    ['label' => 'Payees', 'route' => 'lookups.index', 'param' => 'payees'], ['label' => 'Cashiers', 'route' => 'lookups.index', 'param' => 'cashiers'], $item('Shift cashbooks', 'shifts.settings'), $item('Users and activity', 'admin.users'), $item('System status', 'admin.status'), $item('Roles and permissions', 'roles.index'), ['label' => 'Cashbooks', 'route' => 'lookups.index', 'param' => 'cashbooks']]],
            ];
            // Role permissions: hide items the user's role may not use, then any heading or group left empty.
            $authUser = auth()->user();
            $menu = collect($menu)->map(function ($g) use ($authUser) {
                $items = collect($g['items'])->filter(fn ($i) => ! empty($i['heading']) || \App\Support\Perm::canRoute($authUser, $i['route'], $i['param'] ?? null))->values()->all();
                $clean = [];
                foreach ($items as $k => $i) {
                    if (! empty($i['heading']) && (! isset($items[$k + 1]) || ! empty($items[$k + 1]['heading']))) continue;
                    $clean[] = $i;
                }
                $g['items'] = $clean;
                return $g;
            })->filter(fn ($g) => collect($g['items'])->contains(fn ($i) => empty($i['heading'])))->values()->all();
        @endphp
        @if (\App\Support\Perm::canRoute($authUser, 'dashboard'))<a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>@endif
        <div id="sideMenu">
        @foreach ($menu as $g)
            @php $open = collect($g['match'])->contains(fn ($p) => request()->routeIs($p)); @endphp
            <button type="button" class="toggle {{ $open ? '' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#m-{{ $g['id'] }}" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="m-{{ $g['id'] }}">{{ $g['label'] }}</button>
            <div id="m-{{ $g['id'] }}" class="collapse sub {{ $open ? 'show' : '' }}" data-bs-parent="#sideMenu">
                @php
                    // Items before the first heading stay visible; each heading starts a section that opens only when clicked (one open at a time).
                    $lead = []; $sections = [];
                    foreach ($g['items'] as $it) {
                        if (! empty($it['heading'])) $sections[] = ['label' => $it['label'], 'match' => $it['match'] ?? [], 'items' => []];
                        elseif ($sections) $sections[count($sections) - 1]['items'][] = $it;
                        else $lead[] = $it;
                    }
                    $link = function ($it) {
                        if (! \Illuminate\Support\Facades\Route::has($it['route'])) return '';
                        $url = isset($it['param']) ? route($it['route'], $it['param']) : route($it['route']);
                        return '<a href="'.e($url).'" class="'.(! empty($it['deep']) ? 'deep' : '').' '.(rtrim(request()->url(), '/') === rtrim($url, '/') ? 'active' : '').'">'.e($it['label']).'</a>';
                    };
                @endphp
                @foreach ($lead as $it){!! $link($it) !!}@endforeach
                @foreach ($sections as $n => $sec)
                    @php
                        $secOpen = collect($sec['match'])->contains(fn ($m) => request()->routeIs($m))
                            || collect($sec['items'])->contains(fn ($i) => \Illuminate\Support\Facades\Route::has($i['route']) && rtrim(request()->url(), '/') === rtrim(isset($i['param']) ? route($i['route'], $i['param']) : route($i['route']), '/'));
                        $sid = 'm-'.$g['id'].'-s'.$n;
                    @endphp
                    <button type="button" class="toggle subtoggle {{ $secOpen ? '' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#{{ $sid }}" aria-expanded="{{ $secOpen ? 'true' : 'false' }}" aria-controls="{{ $sid }}">{{ $sec['label'] }}</button>
                    <div id="{{ $sid }}" class="collapse {{ $secOpen ? 'show' : '' }}" data-bs-parent="#m-{{ $g['id'] }}">
                        @foreach ($sec['items'] as $it){!! $link($it) !!}@endforeach
                    </div>
                @endforeach
            </div>
        @endforeach
        </div>
        @auth
        <div class="usr">
            <div class="small text-white">{{ auth()->user()->name }}</div>
            <div class="small" style="color:#8fa9b2">{{ auth()->user()->email }}</div>
            <div class="small" style="color:#8fa9b2">Role: {{ \App\Support\Perm::role(auth()->user())->name ?? 'none' }}</div>
            <div class="mt-2 d-flex gap-2">
                <a href="{{ route('account.password') }}" class="btn btn-sm btn-outline-light py-0 px-2" style="display:inline-block">Password</a>
                <form method="POST" action="{{ route('hospital.logout') }}" class="m-0">@csrf<button class="btn btn-sm btn-light py-0 px-2">Sign out</button></form>
            </div>
        </div>
        @endauth
    </nav>
    <main class="main">
        @if (session('status')) <div class="alert alert-success py-2">{{ session('status') }}</div> @endif
        @if ($errors->any()) <div class="alert alert-danger py-2">@foreach (collect($errors->all())->take(12) as $e)<div>{{ $e }}</div>@endforeach @if ($errors->count() > 12)<div>and {{ $errors->count() - 12 }} more.</div>@endif</div> @endif
        @yield('content')
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<div class="modal fade" id="viewDialog" tabindex="-1" aria-labelledby="viewDialogTitle" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title h5" id="viewDialogTitle">Report</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body p-0"><div id="dlgMsg" class="p-3"></div><iframe id="dlgFrame" title="Report" style="width:100%;height:68vh;border:0;display:none"></iframe></div>
    <div class="modal-footer"><button type="button" class="btn btn-primary" id="dlgPrint" disabled>Print</button><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button></div>
</div></div></div>
<script>
    // Reports, slips and vouchers open in a dialog so the menu and the page behind stay available.
    const dlgEl = document.getElementById('viewDialog'), dlgFrame = document.getElementById('dlgFrame'), dlgMsg = document.getElementById('dlgMsg'), dlgPrint = document.getElementById('dlgPrint');
    let dlgModal = null, dlgAutoPrint = false;
    async function openDialog(url, title, autoPrint) {
        dlgModal = dlgModal || new bootstrap.Modal(dlgEl);
        document.getElementById('viewDialogTitle').textContent = title || 'Report';
        dlgFrame.style.display = 'none'; dlgFrame.removeAttribute('srcdoc'); dlgPrint.disabled = true; dlgAutoPrint = !!autoPrint;
        dlgMsg.innerHTML = '<div class="text-muted">Loading...</div>';
        dlgModal.show();
        try {
            const res = await fetch(url + (url.includes('?') ? '&' : '?') + 'embed=1', {headers: {'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'});
            const html = await res.text();
            if (res.redirected || !res.ok) {
                // The server sent us to another page (for example a validation or setup message). Show its message here.
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const alert = doc.querySelector('.alert-danger');
                dlgMsg.innerHTML = '';
                const box = document.createElement('div'); box.className = 'alert alert-danger mb-0';
                box.textContent = alert ? alert.innerText.trim() : 'This could not be opened. Check the details on the page and try again.';
                dlgMsg.append(box); return;
            }
            dlgMsg.innerHTML = ''; dlgFrame.style.display = 'block'; dlgFrame.srcdoc = html; dlgPrint.disabled = false;
        } catch (e) { dlgMsg.innerHTML = '<div class="alert alert-danger mb-0">Could not load. Check your connection and try again.</div>'; }
    }
    dlgFrame.addEventListener('load', () => { if (dlgAutoPrint && dlgFrame.getAttribute('srcdoc')) { dlgAutoPrint = false; setTimeout(() => { dlgFrame.contentWindow.focus(); dlgFrame.contentWindow.print(); }, 250); } });
    dlgPrint.addEventListener('click', () => { dlgFrame.contentWindow.focus(); dlgFrame.contentWindow.print(); });
    dlgEl.addEventListener('hidden.bs.modal', () => { dlgFrame.removeAttribute('srcdoc'); dlgFrame.style.display = 'none'; });
    document.addEventListener('click', e => {
        const a = e.target.closest('[data-dialog]');
        if (a) { e.preventDefault(); openDialog(a.dataset.dialog || a.getAttribute('href'), a.dataset.dialogTitle, a.dataset.autoPrint === '1'); }
    });
    // Report forms: Show and Print open the dialog with the current filters; Export downloads as before.
    document.addEventListener('submit', e => {
        const f = e.target.closest('form[data-report-form]'); const b = e.submitter;
        if (!f || !b || !['run', 'print'].includes(b.name)) return;
        e.preventDefault();
        const q = new URLSearchParams(new FormData(f)); q.delete('run'); q.delete('print'); q.set('print', '1');
        openDialog((f.getAttribute('action') || location.pathname) + '?' + q.toString(), f.dataset.title, b.name === 'print');
    });
    @if (session('dialog')) openDialog(@json(session('dialog')), @json(session('dialog_title', 'Report')), false); @endif
</script>
@stack('scripts')
</body>
</html>
