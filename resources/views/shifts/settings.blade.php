@extends('layouts.app')
@section('title', 'Shift cashbooks')
@section('content')
<h1 class="h4 mb-1">Shift cashbooks</h1>
<p class="text-muted">When a cashier shift report is verified, the net collected for each payment method is debited to the cashbook chosen here and credited to the revenue account
    ({{ $revenue ? $revenue->code.' '.$revenue->name : 'not set yet: map "Cashier collections revenue" under Setup > Control accounts' }}).</p>

<form method="POST" action="{{ route('shifts.settings.save') }}" class="card p-3" style="max-width:640px">
    @csrf
    @foreach (\App\Models\CashierShift::METHODS as $key => $label)
        <div class="mb-3"><label class="form-label" for="m-{{ $key }}">{{ $label }}</label>
            <select id="m-{{ $key }}" class="form-select" name="cashbooks[{{ $key }}]"><option value="">Not set</option>
                @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(($map[$key] ?? null) == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
    @endforeach
    <div class="form-text mb-3">Cards, cheques and transfers usually go to a bank cashbook. Cash needs a cashbook for the cash you hold from collections, for example a "Cash collections" cashbook.</div>
    <div><button class="btn btn-primary">Save</button></div>
</form>
@endsection
