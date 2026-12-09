@extends('layouts.app')
@section('title', $title)
@section('content')
<h1 class="h4 mb-3">{{ $title }}</h1>

<form method="GET" class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            @if ($dimension === 'patient_id')
                <label class="form-label" for="l-pno">Patient number</label>
                <input id="l-pno" class="form-control" name="pno" value="{{ request('pno') }}" required>
            @else
                <label class="form-label" for="l-ins">Insurance company</label>
                <select id="l-ins" class="form-select" name="insurance_id" required><option value="">Choose</option>
                    @foreach ($insurances as $i)<option value="{{ $i->id }}" @selected(request('insurance_id') == $i->id)>{{ $i->iname }}</option>@endforeach
                </select>
            @endif
        </div>
        <div class="col-md-3"><label class="form-label" for="l-from">From</label><input id="l-from" type="date" class="form-control" name="from" value="{{ $from }}"></div>
        <div class="col-md-3"><label class="form-label" for="l-to">To</label><input id="l-to" type="date" class="form-control" name="to" value="{{ $to }}"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Show</button></div>
    </div>
</form>

@if (request()->hasAny(['pno', 'insurance_id']) && ! $subject)
    <div class="alert alert-warning py-2">No match found. Check the {{ $dimension === 'patient_id' ? 'patient number' : 'insurance company' }} and try again.</div>
@endif

@if ($subject)
<div class="card">
    <div class="p-3 border-bottom"><strong>{{ $subjectLabel }}</strong> <span class="text-muted">{{ $from }} to {{ $to }}</span></div>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Date</th><th>Journal</th>@if ($dimension === 'insurance_company_id')<th>Patient</th>@endif<th>Description</th>
            <th class="num">Claimed (Dr)</th><th class="num">Received (Cr)</th><th class="num">Balance</th></tr></thead>
        <tbody>
            <tr class="table-light"><td colspan="{{ $dimension === 'insurance_company_id' ? 6 : 5 }}">Opening balance</td><td class="num">{{ number_format($opening, 2) }}</td></tr>
            @forelse ($rows as $l)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($l->journal_date)->format('d M Y') }}</td>
                    <td>{{ $l->journal_no }}</td>
                    @if ($dimension === 'insurance_company_id')<td>{{ optional($l->patient)->pno }} {{ optional($l->patient)->pname }}</td>@endif
                    <td>{{ $l->description ?: $l->jdesc }}</td>
                    <td class="num">{{ $l->debit > 0 ? number_format($l->debit, 2) : '' }}</td>
                    <td class="num">{{ $l->credit > 0 ? number_format($l->credit, 2) : '' }}</td>
                    <td class="num">{{ number_format($l->running, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $dimension === 'insurance_company_id' ? 7 : 6 }}" class="text-muted p-3">No transactions in this period.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr class="fw-semibold"><td colspan="{{ $dimension === 'insurance_company_id' ? 4 : 3 }}">Closing</td>
            <td class="num">{{ number_format($rows->sum('debit'), 2) }}</td><td class="num">{{ number_format($rows->sum('credit'), 2) }}</td>
            <td class="num">{{ number_format($rows->isEmpty() ? $opening : $rows->last()->running, 2) }}</td></tr></tfoot>
    </table></div>
</div>
@endif
@endsection
