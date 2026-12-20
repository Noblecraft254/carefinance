@extends('layouts.app')
@section('title', 'Allowances and deductions')
@section('content')
<h1 class="h4 mb-1">Payroll settings</h1>
<p class="text-muted">The predefined income and deduction types. Attach them to staff as recurring amounts, or add them to one month on the payroll screen. An allowance's account is the expense debited; a deduction's account is the payable credited (for example Sacco payable).</p>
@include('payroll._tabs')
<form method="POST" action="{{ route('payroll.items.store') }}" class="card p-3 mb-3"><div class="row g-2 align-items-end">@csrf
    <div class="col-md-3"><label class="form-label" for="n">Name</label><input id="n" name="name" class="form-control" required maxlength="120"></div>
    <div class="col-md-2"><label class="form-label" for="k">Type</label><select id="k" name="kind" class="form-select"><option value="earning">Allowance (income)</option><option value="deduction">Deduction</option></select></div>
    <div class="col-md-3"><label class="form-label" for="a">GL account</label><select id="a" name="account_id" class="form-select"><option value="">Not set</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->code }} - {{ $a->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><div class="form-check"><input class="form-check-input" type="checkbox" name="taxable" value="1" id="t" checked><label class="form-check-label" for="t">Taxable (allowances)</label></div></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Add</button></div>
</div></form>
<div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>Name</th><th>Type</th><th>GL account</th><th>Taxable</th><th>Active</th><th></th></tr></thead><tbody>
    @foreach ($items as $i)
        <tr><form method="POST" action="{{ route('payroll.items.update', $i) }}" id="f{{ $i->id }}">@csrf @method('PUT')</form>
            <td><input form="f{{ $i->id }}" name="name" value="{{ $i->name }}" class="form-control form-control-sm" aria-label="Name"></td>
            <td>{{ $i->kind === 'earning' ? 'Allowance' : 'Deduction' }}</td>
            <td><select form="f{{ $i->id }}" name="account_id" class="form-select form-select-sm" aria-label="Account"><option value="">Not set</option>@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected($i->account_id == $a->id)>{{ $a->code }} - {{ $a->name }}</option>@endforeach</select></td>
            <td>@if ($i->kind === 'earning')<input form="f{{ $i->id }}" type="checkbox" name="taxable" value="1" @checked($i->taxable) aria-label="Taxable">@else - @endif</td>
            <td><input form="f{{ $i->id }}" type="checkbox" name="is_active" value="1" @checked($i->is_active) aria-label="Active"></td>
            <td><button form="f{{ $i->id }}" class="btn btn-sm btn-outline-primary">Save</button></td></tr>
    @endforeach
</tbody></table></div></div>
@endsection
