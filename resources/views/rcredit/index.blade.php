@extends('layouts.app')
@section('title', 'Credit notes')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Receivable credit notes</h1>
    <a class="btn btn-primary" href="{{ route('rcredit.create') }}">New credit note</a>
</div>
<form method="GET" class="mb-3" style="max-width:420px"><div class="input-group"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Invoice, credit note or debtor" aria-label="Search credit notes"><button class="btn btn-outline-secondary">Search</button></div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Date</th><th>No.</th><th>Invoice</th><th>Debtor</th><th>Reason</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr class="{{ $r->status === 'reversed' ? 'text-muted' : '' }}">
            <td>{{ $r->note_date->format('d M Y') }}</td><td>{{ $r->credit_note_no }}</td><td>{{ $r->invoice_no }}</td><td>{{ $r->debtor_name }}</td><td>{{ $r->reason }}</td>
            <td class="num">{{ number_format($r->amount, 2) }}</td><td>{{ ucfirst($r->status) }}</td>
            <td class="text-end">@if ($r->status === 'posted')<form method="POST" action="{{ route('rcredit.reverse', $r) }}" onsubmit="return confirm('Reverse {{ $r->credit_note_no }}?')">@csrf <button class="btn btn-sm btn-outline-danger">Reverse</button></form>@endif</td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-muted p-4">No credit notes yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
