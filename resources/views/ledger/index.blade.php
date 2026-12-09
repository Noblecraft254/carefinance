@extends('layouts.app')
@section('title', 'General ledger')
@section('content')
<h1 class="h4 mb-3">General ledger statement</h1>

<form method="GET" class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-5"><label class="form-label" for="account_id">Account</label>
            <select class="form-select" id="account_id" name="account_id" required>
                <option value="">Choose account</option>
                @foreach ($accounts as $a)
                    <option value="{{ $a->id }}" @selected(optional($account)->id == $a->id)>{{ $a->code }} - {{ $a->name }}</option>
                @endforeach
            </select></div>
        <div class="col-md-2"><label class="form-label" for="from">From</label><input type="date" class="form-control" id="from" name="from" value="{{ $from }}"></div>
        <div class="col-md-2"><label class="form-label" for="to">To</label><input type="date" class="form-control" id="to" name="to" value="{{ $to }}"></div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Show statement</button></div>
    </div>
</form>

@if ($account)
<div class="card">
    <div class="p-3 border-bottom"><strong>{{ $account->code }} - {{ $account->name }}</strong>
        <span class="text-muted">{{ $from }} to {{ $to }}</span></div>
    <div class="table-responsive">
    <table class="table table-sm mb-0">
        <thead><tr><th>Date</th><th>Journal</th><th>Description</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance</th></tr></thead>
        <tbody>
            <tr class="table-light"><td colspan="5">Opening balance</td><td class="num">{{ number_format($opening, 2) }}</td></tr>
            @forelse ($rows as $l)
                <tr>
                    <td>{{ $l->journal->journal_date->format('d M Y') }}</td>
                    <td>{{ $l->journal->journal_no }}</td>
                    <td>{{ $l->description ?: $l->journal->description }}</td>
                    <td class="num">{{ $l->debit > 0 ? number_format($l->debit, 2) : '' }}</td>
                    <td class="num">{{ $l->credit > 0 ? number_format($l->credit, 2) : '' }}</td>
                    <td class="num">{{ number_format($l->running, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted p-3">No transactions in this period.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr class="fw-semibold"><td colspan="3">Closing</td>
            <td class="num">{{ number_format($rows->sum('debit'), 2) }}</td>
            <td class="num">{{ number_format($rows->sum('credit'), 2) }}</td>
            <td class="num">{{ number_format($rows->isEmpty() ? $opening : $rows->last()->running, 2) }}</td></tr></tfoot>
    </table>
    </div>
</div>
@endif
@endsection
