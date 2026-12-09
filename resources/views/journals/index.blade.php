@extends('layouts.app')
@section('title', 'Journals')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Manual journals</h1>
    <div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="{{ route('journals.opening') }}">Opening balances</a><a class="btn btn-primary" href="{{ route('journals.create') }}">New journal</a></div>
</div>
<form method="GET" class="mb-3" style="max-width:420px"><div class="input-group"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Journal no., reference or description" aria-label="Search journals"><button class="btn btn-outline-secondary">Search</button></div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Date</th><th>Journal</th><th>Type</th><th>Reference</th><th>Description</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr class="{{ $r->reversed || $r->is_reversal ? 'text-muted' : '' }}">
            <td>{{ $r->journal_date->format('d M Y') }}</td><td>{{ $r->journal_no }}</td><td>{{ $r->source_type === 'opening' ? 'Opening balances' : 'Manual' }}</td><td>{{ $r->reference }}</td><td>{{ $r->description }}</td>
            <td class="num">{{ number_format($r->total, 2) }}</td><td>{{ $r->is_reversal ? 'Reversal' : ($r->reversed ? 'Reversed' : 'Posted') }}</td>
            <td class="text-end">@if (! $r->reversed && ! $r->is_reversal)<form method="POST" action="{{ route('journals.reverse', $r) }}" onsubmit="return confirm('Reverse {{ $r->journal_no }}?')">@csrf <button class="btn btn-sm btn-outline-danger">Reverse</button></form>@endif</td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-muted p-4">No manual journals yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
