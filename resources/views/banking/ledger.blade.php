@extends('layouts.app')
@section('title', 'Cashbook ledger')
@section('content')
<h1 class="h4 mb-3">Cashbook ledger</h1>

<form method="GET" class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-5"><label class="form-label" for="b-cb">Cashbook</label>
            <select id="b-cb" class="form-select" name="cashbook_id" required><option value="">Choose</option>
                @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(optional($cashbook)->id == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div class="col-md-2"><label class="form-label" for="b-from">From</label><input id="b-from" type="date" class="form-control" name="from" value="{{ $from }}"></div>
        <div class="col-md-2"><label class="form-label" for="b-to">To</label><input id="b-to" type="date" class="form-control" name="to" value="{{ $to }}"></div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Show ledger</button></div>
    </div>
</form>

@if ($cashbook)
<div class="card">
    <div class="p-3 border-bottom"><strong>{{ $cashbook->name }}</strong> <span class="text-muted">{{ $from }} to {{ $to }}</span></div>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Date</th><th>Journal</th><th>Type</th><th>Description</th><th class="num">Money in</th><th class="num">Money out</th><th class="num">Balance</th></tr></thead>
        <tbody>
            <tr class="table-light"><td colspan="6">Opening balance</td><td class="num">{{ number_format($opening, 2) }}</td></tr>
            @forelse ($rows as $l)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($l->journal_date)->format('d M Y') }}</td>
                    <td>{{ $l->journal_no }}</td>
                    <td>{{ str_replace('_', ' ', $l->source_type) }}</td>
                    <td>{{ $l->description ?: $l->jdesc }}</td>
                    <td class="num">{{ $l->debit > 0 ? number_format($l->debit, 2) : '' }}</td>
                    <td class="num">{{ $l->credit > 0 ? number_format($l->credit, 2) : '' }}</td>
                    <td class="num">{{ number_format($l->running, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted p-3">No transactions in this period.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr class="fw-semibold"><td colspan="4">Closing</td>
            <td class="num">{{ number_format($rows->sum('debit'), 2) }}</td><td class="num">{{ number_format($rows->sum('credit'), 2) }}</td>
            <td class="num">{{ number_format($rows->isEmpty() ? $opening : $rows->last()->running, 2) }}</td></tr></tfoot>
    </table></div>
</div>
@endif
@endsection
