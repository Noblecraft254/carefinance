@extends('layouts.app')
@section('title', 'Debtor statement')
@section('content')
<h1 class="h4 mb-3">Debtor statement</h1>
<form method="GET" class="card p-3 mb-3"><div class="row g-2 align-items-end">
    <div class="col-md-5"><label class="form-label" for="d-id">Debtor</label>
        <select id="d-id" class="form-select" name="debtor_id" required><option value="">Choose</option>
            @foreach ($debtors as $d)<option value="{{ $d->id }}" @selected(optional($debtor)->id == $d->id)>{{ $d->name }}</option>@endforeach
        </select></div>
    <div class="col-md-2"><label class="form-label" for="d-from">From</label><input id="d-from" type="date" class="form-control" name="from" value="{{ $from }}"></div>
    <div class="col-md-2"><label class="form-label" for="d-to">To</label><input id="d-to" type="date" class="form-control" name="to" value="{{ $to }}"></div>
    <div class="col-md-3"><button class="btn btn-primary w-100">Show statement</button></div>
</div></form>

@if ($debtor)
<div class="card">
    <div class="p-3 border-bottom"><strong>{{ $debtor->name }}</strong> <span class="text-muted">{{ $from }} to {{ $to }}</span></div>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Date</th><th>Journal</th><th>Description</th><th class="num">Invoiced (Dr)</th><th class="num">Received (Cr)</th><th class="num">Balance</th></tr></thead>
        <tbody>
            <tr class="table-light"><td colspan="5">Opening balance</td><td class="num">{{ number_format($opening, 2) }}</td></tr>
            @forelse ($rows as $l)
                <tr><td>{{ \Illuminate\Support\Carbon::parse($l->journal_date)->format('d M Y') }}</td><td>{{ $l->journal_no }}</td><td>{{ $l->description ?: $l->jdesc }}</td>
                    <td class="num">{{ $l->debit > 0 ? number_format($l->debit, 2) : '' }}</td><td class="num">{{ $l->credit > 0 ? number_format($l->credit, 2) : '' }}</td><td class="num">{{ number_format($l->running, 2) }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-muted p-3">No transactions in this period.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr class="fw-semibold"><td colspan="3">Closing</td><td class="num">{{ number_format($rows->sum('debit'), 2) }}</td><td class="num">{{ number_format($rows->sum('credit'), 2) }}</td>
            <td class="num">{{ number_format($rows->isEmpty() ? $opening : $rows->last()->running, 2) }}</td></tr></tfoot>
    </table></div>
</div>
@endif
@endsection
