@php
    $selMonth = (int) request('month', request('period') ? (int) substr(request('period'), 5, 2) : now()->month);
    $selYear = (int) request('year', request('period') ? (int) substr(request('period'), 0, 4) : now()->year);
@endphp
@if (! empty($deductionOptions))
<div class="col-md-3"><label class="form-label" for="f-ded">Deduction</label><select id="f-ded" class="form-select" name="deduction">
    @foreach ($deductionOptions as $k => $l)<option value="{{ $k }}" @selected(($deductionSelected ?? 'all') === (string) $k)>{{ $l }}</option>@endforeach</select></div>
@endif
<div class="col-md-2"><label class="form-label" for="f-month">Month</label><select id="f-month" class="form-select" name="month">
    @foreach (range(1, 12) as $m)<option value="{{ $m }}" @selected($selMonth === $m)>{{ \Illuminate\Support\Carbon::create(2000, $m, 1)->format('F') }}</option>@endforeach</select></div>
<div class="col-md-2"><label class="form-label" for="f-year">Year</label><select id="f-year" class="form-select" name="year">
    @foreach (range(now()->year + 1, now()->year - 6) as $y)<option value="{{ $y }}" @selected($selYear === $y)>{{ $y }}</option>@endforeach</select></div>
@if (! empty($grouping))
<div class="col-md-3"><label class="form-label" for="f-layout">Layout</label><select id="f-layout" class="form-select" name="layout">
    <option value="ungrouped" @selected(request('layout', 'ungrouped') === 'ungrouped')>Ungrouped (all staff in one list)</option>
    <option value="grouped" @selected(request('layout') === 'grouped')>Grouped by department with totals</option></select></div>
@endif
@if (! empty($note))<div class="col-12 form-text">{{ $note }}</div>@endif
