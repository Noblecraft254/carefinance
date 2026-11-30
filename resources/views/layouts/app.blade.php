<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Manaal')</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>.num{text-align:right;font-variant-numeric:tabular-nums}</style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 d-print-none">
  <div class="container-fluid">
    {{-- <a class="navbar-brand" href="{{ route('dashboard') }}">Payables</a> --}}
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nv"><span class="navbar-toggler-icon"></span></button>
    <div id="nv" class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="bi bi-gear me-1"></i>Settings</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="{{ route('accounts.index') }}"><i class="bi bi-journal-text me-1"></i>Chart of Accounts</a></li>
            <li><a class="dropdown-item" href="{{ route('suppliers.index') }}"><i class="bi bi-people me-1"></i>Suppliers</a></li>
          </ul>
        <li class="nav-item"><a class="nav-link" href="{{ route('invoices.index') }}"><i class="bi bi-file-earmark-text me-1"></i>Invoices</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('receipts.index') }}"><i class="bi bi-cash-coin me-1"></i>Receipts</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('credit-notes.index') }}"><i class="bi bi-file-earmark-minus me-1"></i>Credit Notes</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="bi bi-bar-chart me-1"></i>Reports</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="{{ route('reports.statement') }}"><i class="bi bi-file-earmark-text me-1"></i>Supplier Statement</a></li>
            <li><a class="dropdown-item" href="{{ route('reports.balances') }}"><i class="bi bi-wallet me-1"></i>Supplier Balances</a></li>
          </ul>
        </li>
        <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="bi bi-bank me-1"></i>GL Reports</a>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="{{ route('gl.trial-balance') }}"><i class="bi bi-list-columns me-2"></i>Trial Balance</a></li>
          <li><a class="dropdown-item" href="{{ route('gl.balance-sheet') }}"><i class="bi bi-columns-gap me-2"></i>Balance Sheet</a></li>
          <li><a class="dropdown-item" href="{{ route('gl.profit-loss') }}"><i class="bi bi-graph-up me-2"></i>Profit &amp; Loss</a></li>
          <li><a class="dropdown-item" href="{{ route('gl.cash-flow') }}"><i class="bi bi-cash-stack me-2"></i>Cash Flow</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="{{ route('gl.ledger') }}"><i class="bi bi-journal-bookmark me-2"></i>General Ledger</a></li>
          <li><a class="dropdown-item" href="{{ route('journals.index') }}"><i class="bi bi-journal-plus me-2"></i>Journals</a></li>
        </ul>
      </li>
      </ul>
      @auth
      <div class="d-flex align-items-center gap-2 ms-auto text-white-50 small">
        <span><i class="bi bi-person-circle me-1"></i>Logged in: <strong class="text-white">{{ auth()->user()->name }}</strong></span>
        <form method="POST" action="{{ route('logout') }}" class="d-inline">
          @csrf
          <button class="btn btn-sm btn-outline-light"><i class="bi bi-box-arrow-right me-1"></i>Log out</button>
        </form>
      </div>
      @endauth
    </div>
  </div>
</nav>
<main class="container-fluid px-4 pb-5">
  @if(session('ok'))<div class="alert alert-success py-2">{{ session('ok') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger py-2"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  @yield('content')
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// AJAX-submit any <form data-ajax>: show validation errors in the dialog, reload the page (list) on success.
document.addEventListener('submit', async e => {
  const f = e.target.closest('form[data-ajax]'); if (!f) return;
  e.preventDefault();
  const box = f.querySelector('.form-errors'), btn = f.querySelector('button:not([type=button])');
  const show = msgs => { box.innerHTML = ''; const ul = document.createElement('ul'); ul.className = 'mb-0';
    msgs.forEach(m => { const li = document.createElement('li'); li.textContent = m; ul.appendChild(li); });
    box.appendChild(ul); box.classList.remove('d-none'); };
  box.classList.add('d-none'); btn.disabled = true;
  try {
    const res = await fetch(f.action, {method:'POST', body:new FormData(f), headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
    if (res.ok) { location.reload(); return; }
    const d = await res.json().catch(() => ({}));
    show(d.errors ? Object.values(d.errors).flat() : [d.message || 'Could not save.']);
  } catch (err) { show(['Network error, please try again.']); }
  btn.disabled = false;
});
document.addEventListener('shown.bs.modal', e => e.target.querySelector('input:not([type=hidden]):not([type=checkbox]),select')?.focus());
</script>
@stack('scripts')
</body>
</html>
