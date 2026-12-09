@extends('layouts.app')
@section('title', 'Claim batches')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Claim batches</h1>
    <div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="{{ route('claims.import.create') }}">Upload Excel</a><a class="btn btn-primary" href="{{ route('claims.create') }}">Capture claims</a></div>
</div>
<form method="GET" class="card p-3 mb-3"><div class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label" for="b-q">Batch no. or file name</label><input id="b-q" class="form-control" name="q" value="{{ request('q') }}"></div>
    <div class="col-md-3"><label class="form-label" for="b-s">Status</label><select id="b-s" class="form-select" name="status"><option value="">All</option>
        @foreach (\App\Models\ClaimBatch::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l[0] }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="b-src">Source</label><select id="b-src" class="form-select" name="source"><option value="">All</option>
        <option value="excel" @selected(request('source') === 'excel')>Excel upload</option><option value="manual" @selected(request('source') === 'manual')>Single entry</option></select></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</div></form>

<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Batch</th><th>Created</th><th>Source</th><th>Insurance</th><th class="num">Claims</th><th class="num">Total</th><th>Control account</th><th>Staff</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $b)
        @php [$label, $colour] = \App\Models\ClaimBatch::STATUS_LABELS[$b->status]; @endphp
        <tr>
            <td><a href="{{ route('claims.batches.show', $b) }}">{{ $b->batch_no }}</a></td>
            <td>{{ $b->created_at ? $b->created_at->format('d M Y H:i') : '' }}</td>
            <td>{{ $b->source === 'excel' ? 'Excel: '.$b->filename : 'Single entry' }}</td>
            <td>{{ $b->insurers > 1 ? $b->insurers.' companies' : ($b->iname ?: '') }}</td>
            <td class="num">{{ $b->claim_count }}</td><td class="num">{{ number_format($b->total_amount, 2) }}</td>
            <td>{{ $b->control_code ? $b->control_code.' '.$b->control_name : '' }}</td>
            <td>{{ $b->staff }}</td>
            <td><span class="badge text-bg-{{ $colour }}">{{ $label }}</span></td>
            <td class="text-end"><a href="{{ route('claims.batches.show', $b) }}">{{ $b->status === 'pending' ? 'Review' : 'Open' }}</a></td>
        </tr>
    @empty
        <tr><td colspan="10" class="text-muted p-4">No batches yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
