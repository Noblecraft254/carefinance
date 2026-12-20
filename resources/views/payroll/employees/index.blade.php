@extends('layouts.app')
@section('title', 'Employees')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h4 mb-0">Employees</h1><a class="btn btn-primary" href="{{ route('payroll.employees.create') }}">New employee</a></div>
<form method="GET" class="card p-3 mb-3"><div class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label" for="q">Search</label><input id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, staff no. or ID"></div>
    <div class="col-md-3"><label class="form-label" for="dp">Department</label><select id="dp" name="department_id" class="form-select"><option value="">All</option>@foreach ($departments as $c)<option value="{{ $c->id }}" @selected(request('department_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="st">Show</label><select id="st" name="status" class="form-select">@foreach (['active' => 'Active staff', 'inactive' => 'Inactive / left', 'all' => 'Everyone'] as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div></div></form>
<p class="text-muted small">{{ (int) ($counts[1]->n ?? 0) }} active (basic payroll {{ number_format((float) ($counts[1]->b ?? 0), 2) }}), {{ (int) ($counts[0]->n ?? 0) }} inactive.</p>
<div class="card"><div class="table-responsive"><table class="table table-hover table-sm align-middle mb-0">
    <thead><tr><th>Staff no.</th><th>Name</th><th>Department</th><th>Pays by</th><th class="num">Basic salary</th><th>PAYE</th><th></th></tr></thead><tbody>
    @forelse ($rows as $e)
        <tr class="{{ $e->is_active ? '' : 'text-muted' }}"><td>{{ $e->staff_no }}</td><td>{{ $e->name }}</td><td>{{ optional($departments[$e->department_id] ?? null)->name }}</td>
            <td>{{ \App\Models\Employee::METHODS[$e->payment_method] ?? '' }}</td><td class="num">{{ number_format($e->basic_salary, 2) }}</td>
            <td class="small">{{ ! $e->pays_paye ? 'Exempt' : ($e->payetype ? 'One rate '.rtrim(rtrim(number_format($e->fixed_paye_rate, 2), '0'), '.').'%' : 'Scale') }}{{ $e->exempt_relief ? ', no relief' : '' }}</td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('payroll.employees.edit', $e) }}">Open</a></td></tr>
    @empty <tr><td colspan="7" class="text-center text-muted py-3">No employees.</td></tr> @endforelse
</tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
