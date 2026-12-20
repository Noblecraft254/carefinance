@extends('layouts.app')
@section('title', 'Payroll settings')
@section('content')
<h1 class="h4 mb-1">Payroll settings</h1>
<p class="text-muted">GL accounts used when a payroll month is closed, paid and remitted. These are separate from the general Control accounts.</p>
@include('payroll._tabs')
<form method="POST" action="{{ route('payroll.settings.save') }}" class="card p-3" style="max-width:820px">
    @csrf
    @foreach ($settings as $s)
        <div class="row align-items-center mb-3">
            <label class="col-md-5 col-form-label" for="s-{{ $s->key }}">{{ $s->label }}</label>
            <div class="col-md-7"><select class="form-select" id="s-{{ $s->key }}" name="accounts[{{ $s->key }}]"><option value="">Not set</option>
                @foreach ($accounts as $a)<option value="{{ $a->id }}" @selected($s->account_id == $a->id)>{{ $a->code }} - {{ $a->name }}</option>@endforeach</select></div>
        </div>
    @endforeach
    <div><button class="btn btn-primary">Save payroll accounts</button></div>
</form>
<p class="text-muted small mt-3">Each allowance and deduction has its own account under "Allowances and deductions".</p>
@endsection
