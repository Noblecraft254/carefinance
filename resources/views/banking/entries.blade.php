@extends('layouts.app')
@section('title', 'Bank entries')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h1 class="h4 mb-0">Bank entries</h1><div class="text-muted small">Interest, charges and other items on the bank statement that are not in the cashbook. Each posts to its GL account.</div></div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#entryModal">New bank entry</button>
</div>

<form method="GET" class="card p-3 mb-3"><div class="row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label" for="e-cb">Cashbook</label><select id="e-cb" class="form-select" name="cashbook_id"><option value="">All</option>
        @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(request('cashbook_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="e-ty">Type</label><select id="e-ty" class="form-select" name="type"><option value="">All</option>
        @foreach (\App\Models\BankEntry::TYPES as $k => $t)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $t[0] }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label" for="e-from">From</label><input id="e-from" type="date" class="form-control" name="from" value="{{ request('from') }}"></div>
    <div class="col-md-2"><label class="form-label" for="e-to">To</label><input id="e-to" type="date" class="form-control" name="to" value="{{ request('to') }}"></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</div></form>

<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>No.</th><th>Date</th><th>Cashbook</th><th>Type</th><th>GL account</th><th>Reference</th><th>Description</th><th class="num">Money in</th><th class="num">Money out</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $e)
        @php $in = \App\Models\BankEntry::TYPES[$e->type][1]; @endphp
        <tr class="{{ $e->status === 'reversed' ? 'text-muted' : '' }}">
            <td>{{ $e->entry_no }}</td><td>{{ $e->entry_date->format('d M Y') }}</td><td>{{ optional($e->cashbook)->name }}</td>
            <td>{{ \App\Models\BankEntry::TYPES[$e->type][0] }}</td><td>{{ optional($e->account)->code }} {{ optional($e->account)->name }}</td>
            <td>{{ $e->reference }}</td><td>{{ $e->description }}</td>
            <td class="num">{{ $in ? number_format($e->amount, 2) : '' }}</td><td class="num">{{ $in ? '' : number_format($e->amount, 2) }}</td>
            <td>{{ ucfirst($e->status) }}</td>
            <td class="text-end">@if ($e->status === 'posted')
                <form method="POST" action="{{ route('banking.entries.reverse', $e) }}" onsubmit="return confirm('Reverse {{ $e->entry_no }}?')">@csrf <button class="btn btn-sm btn-outline-danger">Reverse</button></form>
            @endif</td>
        </tr>
    @empty
        <tr><td colspan="11" class="text-muted p-4">No bank entries yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>

<div class="modal fade" id="entryModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('banking.entries.store') }}" class="modal-content">
    @csrf
    <div class="modal-header"><h2 class="modal-title h5">New bank entry</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="n-date">Date on the bank statement</label><input id="n-date" type="date" class="form-control" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}" required></div>
        <div class="mb-3"><label class="form-label" for="n-cb">Cashbook</label><select id="n-cb" class="form-select" name="cashbook_id" required><option value="">Choose</option>
            @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(old('cashbook_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="mb-3"><label class="form-label" for="n-type">Type</label><select id="n-type" class="form-select" name="type" required>
            @foreach (\App\Models\BankEntry::TYPES as $k => $t)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $t[0] }}</option>@endforeach</select></div>
        <div class="mb-3"><label class="form-label" for="n-acc">GL account</label><select id="n-acc" class="form-select" name="account_id"><option value="">Choose</option>
            @foreach ($accounts as $a)<option value="{{ $a->id }}" @selected(old('account_id') == $a->id)>{{ $a->code }} - {{ $a->name }}</option>@endforeach</select>
            <div class="form-text" id="n-hint">Interest and charges use the accounts set under Setup &gt; Control accounts. You can pick another one for this entry.</div></div>
        <div class="mb-3"><label class="form-label" for="n-amt">Amount</label><input id="n-amt" type="number" step="0.01" min="0.01" class="form-control" name="amount" value="{{ old('amount') }}" required></div>
        <div class="mb-3"><label class="form-label" for="n-ref">Reference</label><input id="n-ref" class="form-control" name="reference" value="{{ old('reference') }}"></div>
        <div class="mb-1"><label class="form-label" for="n-desc">Description</label><input id="n-desc" class="form-control" name="description" value="{{ old('description') }}"></div>
    </div>
    <div class="modal-footer"><button class="btn btn-primary">Post entry</button></div>
</form></div></div>

@push('scripts')
<script>
    const defaults = @json($defaults);
    const typeSel = document.getElementById('n-type'), accSel = document.getElementById('n-acc');
    function applyDefault() { const d = defaults[typeSel.value]; if (d && !accSel.dataset.touched) accSel.value = d; }
    accSel.addEventListener('change', () => accSel.dataset.touched = '1');
    typeSel.addEventListener('change', () => { accSel.dataset.touched = ''; if (defaults[typeSel.value]) accSel.value = defaults[typeSel.value]; else accSel.value = ''; });
    @if (! $errors->any() || old('entry_date') === null) applyDefault(); @endif
    @if ($errors->any() && old('entry_date') !== null) new bootstrap.Modal(document.getElementById('entryModal')).show(); @endif
</script>
@endpush
@endsection
