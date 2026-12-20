@extends('layouts.app')
@section('title', $e ? $e->name : 'New employee')
@section('content')
@php $v = fn ($f, $d = null) => old($f, $e?->$f ?? $d); $cb = fn ($f, $d = true) => old('_t') ? (bool) old($f) : ($e ? (bool) $e->$f : $d); @endphp
<div class="mb-2"><a href="{{ route('payroll.employees.index') }}">Employees</a> / {{ $e ? $e->staff_no : 'New' }}</div>
<h1 class="h4 mb-3">{{ $e ? $e->name : 'New employee' }}</h1>
<form method="POST" action="{{ $e ? route('payroll.employees.update', $e) : route('payroll.employees.store') }}">
    @csrf @if ($e) @method('PUT') @endif <input type="hidden" name="_t" value="1">
    <div class="row g-3">
    <div class="col-lg-6"><div class="card p-3 h-100"><div class="fw-semibold mb-2">Personal and employment</div><div class="row g-2">
        <div class="col-md-4"><label class="form-label" for="staff_no">Staff no.</label><input id="staff_no" name="staff_no" value="{{ $v('staff_no') }}" class="form-control" required></div>
        <div class="col-md-8"><label class="form-label" for="name">Full name</label><input id="name" name="name" value="{{ $v('name') }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label" for="id_number">ID number</label><input id="id_number" name="id_number" value="{{ $v('id_number') }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label" for="kra_pin">KRA PIN</label><input id="kra_pin" name="kra_pin" value="{{ $v('kra_pin') }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label" for="gender">Gender</label><select id="gender" name="gender" class="form-select"><option value="">-</option>@foreach (['Male', 'Female'] as $g)<option @selected($v('gender') === $g)>{{ $g }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label" for="nssf_no">NSSF no.</label><input id="nssf_no" name="nssf_no" value="{{ $v('nssf_no') }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label" for="sha_no">SHA / SHIF no.</label><input id="sha_no" name="sha_no" value="{{ $v('sha_no') }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label" for="dob">Date of birth</label><input id="dob" type="date" name="dob" value="{{ old('dob', $e?->dob?->toDateString()) }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label" for="phone">Phone</label><input id="phone" name="phone" value="{{ $v('phone') }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label" for="email">Email</label><input id="email" name="email" value="{{ $v('email') }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label" for="address">Address</label><input id="address" name="address" value="{{ $v('address') }}" class="form-control"></div>
        <div class="col-md-6"><label class="form-label" for="job_title">Job title</label><input id="job_title" name="job_title" value="{{ $v('job_title') }}" class="form-control"></div>
        <div class="col-md-6"><label class="form-label" for="dp">Department</label><select id="dp" name="department_id" class="form-select"><option value="">None</option>@foreach ($departments as $c)<option value="{{ $c->id }}" @selected($v('department_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label" for="dj">Date employed</label><input id="dj" type="date" name="date_joined" value="{{ old('date_joined', $e?->date_joined?->toDateString()) }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label" for="dl">Date left</label><input id="dl" type="date" name="date_left" value="{{ old('date_left', $e?->date_left?->toDateString()) }}" class="form-control"></div>
        <div class="col-md-4 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ia" @checked($cb('is_active'))><label class="form-check-label" for="ia">Active (on payroll)</label></div></div>
    </div></div></div>
    <div class="col-lg-6"><div class="d-grid gap-3">
        <div class="card p-3"><div class="fw-semibold mb-2">Pay</div><div class="row g-2">
            <div class="col-md-6"><label class="form-label" for="basic">Basic salary (monthly)</label><input id="basic" type="number" step="0.01" min="0" name="basic_salary" value="{{ $v('basic_salary', 0) }}" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label" for="pm">Paid by</label><select id="pm" name="payment_method" class="form-select">@foreach (\App\Models\Employee::METHODS as $k => $l)<option value="{{ $k }}" @selected($v('payment_method', 'bank') === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="col-md-5"><label class="form-label" for="bc">Bank</label><select id="bc" name="bank_code" class="form-select"><option value="">None</option>
                @foreach ($banks as $b)<option value="{{ $b->code }}" @selected($v('bank_code') == $b->code)>{{ $b->name }} ({{ $b->code }})</option>@endforeach
                @if ($v('bank_code') && ! $banks->contains('code', $v('bank_code')))<option value="{{ $v('bank_code') }}" selected>{{ $v('bank_name') ?: 'Bank' }} ({{ $v('bank_code') }})</option>@endif</select></div>
            <div class="col-md-3"><label class="form-label" for="brc">Branch</label><select id="brc" name="branch_code" class="form-select" data-current="{{ $v('branch_code') }}"><option value="">None</option></select></div>
            <div class="col-md-4"><label class="form-label" for="ba">Account no.</label><input id="ba" name="bank_account" value="{{ $v('bank_account') }}" class="form-control"></div>
            <div class="col-md-6"><label class="form-label" for="mp">M-Pesa number</label><input id="mp" name="mpesa_phone" value="{{ $v('mpesa_phone') }}" class="form-control"></div>
        </div></div>
        <div class="card p-3"><div class="fw-semibold mb-2">Statutory deductions</div><div class="row g-2">
            <div class="col-12 d-flex flex-wrap gap-3">
                @foreach (['pays_nssf' => 'NSSF', 'pays_shif' => 'SHIF', 'pays_housing' => 'Housing levy', 'pays_paye' => 'PAYE'] as $f => $l)
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="{{ $f }}" value="1" id="{{ $f }}" @checked($cb($f))><label class="form-check-label" for="{{ $f }}">{{ $l }}</label></div>
                @endforeach
            </div>
            <div class="col-md-6"><label class="form-label" for="pt">PAYE type</label><select id="pt" name="payetype" class="form-select"><option value="0" @selected(! $v('payetype', 0))>0 - Normal scale (PAYE scale table)</option><option value="1" @selected($v('payetype', 0))>1 - One rate mode</option></select></div>
            <div class="col-md-6"><label class="form-label" for="fr">One rate (% of taxable pay)</label><input id="fr" type="number" step="0.01" min="0" max="100" name="fixed_paye_rate" value="{{ $v('fixed_paye_rate', 0) }}" class="form-control"></div>
            <div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="exempt_relief" value="1" id="er" @checked($cb('exempt_relief', false))><label class="form-check-label" for="er">Exempt relief (no annual relief)</label></div></div>
            <div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="shif_relief" value="1" id="sr" @checked($cb('shif_relief'))><label class="form-check-label" for="sr">SHIF relief (SHIF reduces taxable pay)</label></div></div>
        </div></div>
    </div></div></div>
    <div class="mt-3"><label class="form-label" for="notes">Notes</label><textarea id="notes" name="notes" class="form-control" rows="2">{{ $v('notes') }}</textarea></div>
    <div class="mt-3"><button class="btn btn-primary">Save employee</button></div>
</form>

@if ($e)
<div class="card mt-4 p-3" style="max-width:760px"><div class="fw-semibold mb-2">Recurring allowances and deductions</div>
    <table class="table table-sm align-middle"><thead><tr><th>Item</th><th>Type</th><th class="num">Monthly amount</th><th></th></tr></thead><tbody>
    @forelse ($items as $it)
        <tr><td>{{ $it->name }}</td><td>{{ $it->kind === 'earning' ? 'Allowance' : 'Deduction' }}</td><td class="num">{{ number_format($it->amount, 2) }}</td>
            <td class="text-end"><form method="POST" action="{{ route('payroll.employees.items.destroy', [$e, $it->id]) }}" class="d-inline">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr>
    @empty <tr><td colspan="4" class="text-muted">None. One-off amounts are added on the payroll month screen instead.</td></tr> @endforelse
    </tbody></table>
    <form method="POST" action="{{ route('payroll.employees.items.store', $e) }}" class="row g-2">@csrf
        <div class="col-md-6"><select name="pay_item_id" class="form-select" aria-label="Item">@foreach ($allItems as $i)<option value="{{ $i->id }}">{{ $i->name }} ({{ $i->kind === 'earning' ? 'allowance' : 'deduction' }})</option>@endforeach</select></div>
        <div class="col-md-3"><input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="Amount" required aria-label="Amount"></div>
        <div class="col-md-3"><button class="btn btn-outline-primary w-100">Add or update</button></div>
    </form>
</div>
@endif
@push('scripts')
<script>
(function () {
    var branches = @json($banks->mapWithKeys(fn ($b) => [$b->code => $b->branches->map(fn ($x) => ['code' => $x->code, 'name' => $x->name])->values()])),
        bank = document.getElementById('bc'), branch = document.getElementById('brc'), keep = branch.dataset.current || '';
    function fill() {
        var list = branches[bank.value] || [], found = false;
        branch.innerHTML = '<option value="">None</option>';
        list.forEach(function (x) {
            var o = document.createElement('option'); o.value = x.code; o.textContent = x.code + (x.name ? ' - ' + x.name : '');
            if (x.code === keep) { o.selected = true; found = true; } branch.appendChild(o);
        });
        if (keep && !found) { var o = document.createElement('option'); o.value = keep; o.textContent = keep; o.selected = true; branch.appendChild(o); }
    }
    bank.addEventListener('change', function () { keep = ''; fill(); });
    fill();
})();
</script>
@endpush
@endsection
