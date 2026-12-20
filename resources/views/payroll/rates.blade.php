@extends('layouts.app')
@section('title', 'Payroll rates')
@section('content')
<h1 class="h4 mb-1">Payroll settings</h1>
<p class="text-muted">Statutory rates and the PAYE scale, each valid from a date. A month is calculated with the values in force in that month.</p>
@include('payroll._tabs')
<div class="row g-3">
<div class="col-lg-7">
    <div class="card mb-3"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Setting</th><th class="num">In force today</th><th>From</th><th>History</th></tr></thead><tbody>
        @foreach ($labels as $k => $label)
            @php $c = $current[$k]; @endphp
            <tr><td>{{ $label }}</td><td class="num">{{ $c ? rtrim(rtrim(number_format((float) $c->value, 4), '0'), '.') : 'not set' }}</td><td class="small">{{ $c?->effective_from }}</td>
                <td class="small text-muted">@foreach (($history[$k] ?? []) as $h){{ $h->effective_from }}: {{ rtrim(rtrim(number_format((float) $h->value, 4), '0'), '.') }}@if (! $loop->last); @endif @endforeach</td></tr>
        @endforeach
    </tbody></table></div>
    <form method="POST" action="{{ route('payroll.rates.save') }}" class="card p-3"><div class="fw-semibold mb-2">Change a rate</div>@csrf
        <div class="row g-2"><div class="col-md-5"><select name="key" class="form-select" aria-label="Setting">@foreach ($labels as $k => $label)<option value="{{ $k }}">{{ \Illuminate\Support\Str::limit($label, 48) }}</option>@endforeach</select></div>
        <div class="col-md-3"><input name="value" type="number" step="0.0001" min="0" class="form-control" placeholder="New value" required aria-label="New value"></div>
        <div class="col-md-3"><input name="effective_from" type="date" class="form-control" required aria-label="Applies from"></div>
        <div class="col-md-1"><button class="btn btn-primary">Save</button></div></div>
        <div class="form-text">The same setting with the same date is overwritten. Open months keep their old figures until you press Recalculate.</div>
    </form>
</div>
<div class="col-lg-5">
    <div class="card p-3"><div class="fw-semibold mb-2">PAYE scale (normal scale, pay type 0)</div>
        <table class="table table-sm"><thead><tr><th>Valid from</th><th class="num">From</th><th class="num">To</th><th class="num">Rate</th></tr></thead><tbody>
        @foreach ($bandSets as $date => $bands) @foreach ($bands as $b)
            <tr class="{{ $date == $activeSet ? '' : 'text-muted' }}"><td>{{ $loop->first ? $date : '' }}{{ $loop->first && $date == $activeSet ? ' (in force)' : '' }}</td><td class="num">{{ number_format($b->band_from, 0) }}</td><td class="num">{{ $b->band_to === null ? 'no limit' : number_format($b->band_to, 0) }}</td><td class="num">{{ rtrim(rtrim(number_format($b->rate * 100, 2), '0'), '.') }}%</td></tr>
        @endforeach @endforeach</tbody></table>
        <form method="POST" action="{{ route('payroll.rates.bands') }}">@csrf
            <div class="fw-semibold small mb-1">New scale</div>
            <div class="mb-2"><input type="date" name="effective_from" class="form-control" required aria-label="Applies from"></div>
            @for ($i = 0; $i < 6; $i++)
                <div class="row g-1 mb-1"><div class="col"><input name="bands[{{ $i }}][from]" type="number" step="0.01" class="form-control form-control-sm" placeholder="From" aria-label="Band {{ $i + 1 }} from"></div>
                <div class="col"><input name="bands[{{ $i }}][to]" type="number" step="0.01" class="form-control form-control-sm" placeholder="To" aria-label="Band {{ $i + 1 }} to"></div>
                <div class="col"><input name="bands[{{ $i }}][rate]" type="number" step="0.0001" min="0" max="1" class="form-control form-control-sm" placeholder="Rate 0.10" aria-label="Band {{ $i + 1 }} rate"></div></div>
            @endfor
            <div class="form-text mb-2">Rate as a fraction (0.30 = 30%). First band starts at 0, each starts where the last ends, last "To" stays empty.</div>
            <button class="btn btn-primary btn-sm">Save scale</button>
        </form></div>
</div></div>
@endsection
