@extends('layouts.app')
@section('title', 'Batch '.$batch->batch_no)
@section('content')
@php
    [$label, $colour] = \App\Models\ClaimBatch::STATUS_LABELS[$batch->status];
    $n = fn ($s) => (int) optional($counts->get($s))->n;
    $problems = $n('rejected');
@endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ $batch->batch_no }} <span class="badge text-bg-{{ $colour }} fs-6 align-middle">{{ $label }}</span></h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('claims.batches.index') }}">All batches</a>
        @if ($batch->status === 'pending')
            <form method="POST" action="{{ route('claims.batches.post', $batch) }}" onsubmit="return confirm('Post {{ $n('staged') }} claims?')">@csrf <button class="btn btn-primary" @disabled($n('staged') == 0)>Post {{ $n('staged') }} valid claims</button></form>
            <form method="POST" action="{{ route('claims.batches.discard', $batch) }}">@csrf @method('DELETE') <button class="btn btn-outline-secondary">Discard</button></form>
        @elseif ($batch->status === 'posted')
            <form method="POST" action="{{ route('claims.batches.reverse', $batch) }}" onsubmit="return confirm('Reverse every posted claim in {{ $batch->batch_no }}?')">@csrf <button class="btn btn-outline-danger">Reverse whole batch</button></form>
        @endif
    </div>
</div>

<div class="card p-3 mb-3"><div class="row g-3">
    <div class="col-md-3"><div class="text-muted small">Source</div>{{ $batch->source === 'excel' ? 'Excel: '.$batch->filename : 'Single entry' }}</div>
    <div class="col-md-3"><div class="text-muted small">Insurance</div>{{ $batch->insurance ? $batch->insurance->iname : 'One or more companies (see rows)' }}</div>
    <div class="col-md-3"><div class="text-muted small">Created</div>{{ $batch->created_at ? $batch->created_at->format('d M Y H:i') : '' }} by {{ $staff }}</div>
    <div class="col-md-3"><div class="text-muted small">Claims and total</div>{{ $batch->claim_count }} claims, {{ number_format($batch->total_amount, 2) }}</div>
    <div class="col-md-6"><div class="text-muted small">Control account (debited)</div>{{ $batch->controlAccount ? $batch->controlAccount->code.' '.$batch->controlAccount->name : 'Set when the batch is posted' }}</div>
    <div class="col-md-6"><div class="text-muted small">Revenue account (credited)</div>{{ $batch->revenueAccount ? $batch->revenueAccount->code.' '.$batch->revenueAccount->name : 'Set when the batch is posted' }}</div>
</div></div>

@if ($batch->status === 'pending')
<div class="alert alert-info py-2">{{ $n('staged') }} rows are ready to post and {{ $problems }} have problems. Rows with problems are skipped. To post them, fix them in your file and upload it again (rows already posted are rejected as duplicates).</div>
@endif
@if ($problems > 0)
<div class="mb-2 small"><a href="{{ route('claims.batches.show', array_merge(['batch' => $batch], request('show') === 'problems' ? [] : ['show' => 'problems'])) }}">{{ request('show') === 'problems' ? 'Show all rows' : 'Show only rows with problems' }}</a></div>
@endif

<div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>Row</th><th>Invoice date</th><th>Patient no.</th><th>Patient name</th><th>Invoice no.</th><th>Insurance</th><th>Scheme / service</th><th>Account no.</th><th class="num">Amount</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr class="{{ $r->status === 'rejected' ? 'table-danger' : ($r->status === 'reversed' ? 'text-muted' : '') }}">
            <td>{{ $r->row_no }}</td>
            <td>{{ $r->claim_date ? $r->claim_date->format('d M Y') : '' }}</td>
            <td>{{ $r->pno }}</td><td>{{ $r->pname }}</td><td>{{ $r->invoice_no }}</td>
            <td>{{ $r->iname }}</td><td>{{ $r->service }}</td><td>{{ $r->account_no }}</td>
            <td class="num">{{ $r->amount !== null ? number_format($r->amount, 2) : '' }}</td>
            <td>@if ($r->status === 'rejected')<span class="text-danger">{{ $r->error }}</span>@else {{ ['staged' => 'Ready to post', 'posted' => 'Posted', 'reversed' => 'Reversed'][$r->status] ?? $r->status }}@endif</td>
        </tr>
    @empty
        <tr><td colspan="10" class="text-muted p-3">No rows.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
