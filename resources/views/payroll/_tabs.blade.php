@php $tabs = ['payroll.settings' => 'Accounts', 'payroll.rates' => 'Rates and PAYE scale', 'payroll.items.index' => 'Allowances and deductions', 'payroll.departments.index' => 'Departments', 'payroll.banks.index' => 'Banks']; @endphp
<ul class="nav nav-tabs mb-3">
    @foreach ($tabs as $route => $label)
        @if (\App\Support\Perm::canRoute(auth()->user(), $route))
            <li class="nav-item"><a class="nav-link {{ request()->routeIs($route) ? 'active' : '' }}" href="{{ route($route) }}">{{ $label }}</a></li>
        @endif
    @endforeach
</ul>
