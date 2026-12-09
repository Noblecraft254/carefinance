@extends('layouts.app')
@section('title', 'Upload claims')
@section('content')
<h1 class="h4 mb-1">Upload claims from Excel</h1>
<p class="text-muted">The file can contain one or more insurance companies. It becomes a claim batch: every row is checked, you review the result, and nothing is posted until you confirm.</p>

<form method="POST" action="{{ route('claims.import.store') }}" enctype="multipart/form-data" class="card p-3 mb-4" style="max-width:700px">
    @csrf
    <div class="mb-3"><label class="form-label" for="u-file">Excel or CSV file</label><input id="u-file" type="file" class="form-control" name="file" accept=".xlsx,.xls,.csv" required></div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary">Upload and check</button>
        <a class="btn btn-outline-secondary" href="{{ route('claims.import.template') }}">Download template</a>
    </div>
    <div class="form-text mt-3">
        Columns, in this order: <strong>invoice_date, pno, pname, invoice_no, insurance, scheme/service, account_no, amount</strong>.
        Insurance can be the code or the company name. account_no is the patient's scheme account number and can be left blank.
        Dates written as 01/12/2026 are read as day/month/year. Patient numbers that don't exist yet are created from pname.
        Each invoice number can appear once per insurance company.
    </div>
</form>

<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h6 mb-0">Recent uploads</h2><a href="{{ route('claims.batches.index', ['source' => 'excel']) }}">All batches</a></div>
<div class="card" style="max-width:700px"><table class="table mb-0">
    <thead><tr><th>Batch</th><th>File</th><th class="num">Claims</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($batches as $b)
        @php [$label, $colour] = \App\Models\ClaimBatch::STATUS_LABELS[$b->status]; @endphp
        <tr><td>{{ $b->batch_no }}</td><td>{{ $b->filename }}</td><td class="num">{{ $b->claim_count }}</td><td><span class="badge text-bg-{{ $colour }}">{{ $label }}</span></td>
            <td class="text-end"><a href="{{ route('claims.batches.show', $b) }}">{{ $b->status === 'pending' ? 'Review' : 'Open' }}</a></td></tr>
    @empty
        <tr><td colspan="5" class="text-muted">No uploads yet.</td></tr>
    @endforelse
    </tbody></table></div>
@endsection
