@extends('layouts.app')
@section('title', 'Reconcile '.$cashbook->name)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Reconcile {{ $cashbook->name }} <span class="text-muted fs-6">as at {{ $r->statement_date->format('d M Y') }}</span></h1>
    <a class="btn btn-outline-secondary" href="{{ route('banking.recon.index') }}">All reconciliations</a>
</div>

@if ($r->status === 'completed')
    <div class="d-flex gap-2 mb-3">
        <a class="btn btn-primary" data-dialog="{{ route('banking.recon.print', $r) }}" data-dialog-title="Bank reconciliation" href="{{ route('banking.recon.print', $r) }}">View / print</a>
        <a class="btn btn-outline-secondary" href="{{ route('banking.recon.print', [$r, 'export' => 1]) }}">Export to Excel</a>
        <form method="POST" action="{{ route('banking.recon.reopen', $r) }}" onsubmit="return confirm('Re-open this reconciliation?')">@csrf <button class="btn btn-outline-danger">Re-open</button></form>
    </div>
    <div class="card p-3"><h2 class="h6">{{ $report['title'] }}</h2><div class="text-muted small mb-2">{{ $report['subtitle'] }}</div>@include('reports._table', ['report' => $report])</div>
@else
<form method="POST" action="{{ route('banking.recon.save', $r) }}" id="rform">
    @csrf
    <div class="row g-3 mb-3">
        <div class="col-md-3"><label class="form-label" for="x-date">Statement date</label><input id="x-date" type="date" class="form-control" name="statement_date" value="{{ old('statement_date', $r->statement_date->toDateString()) }}" required>
            <div class="form-text">Save progress after changing the date to refresh the list.</div></div>
        <div class="col-md-3"><label class="form-label" for="stmt">Closing balance on the statement</label><input id="stmt" type="number" step="0.01" class="form-control" name="statement_balance" value="{{ old('statement_balance', $r->statement_balance) }}" required></div>
        <div class="col-md-3"><div class="card p-2 h-100"><div class="text-muted small">Cleared in the cashbook</div><div class="fs-5 num" id="cleared" style="text-align:left">0.00</div><div class="small text-muted"><span id="count">0</span> ticked</div></div></div>
        <div class="col-md-3"><div class="card p-2 h-100" id="diffcard"><div class="text-muted small">Difference</div><div class="fs-5 num" id="diff" style="text-align:left">0.00</div><div class="small text-muted" id="diffnote"></div></div></div>
    </div>
    <div class="small text-muted mb-2">Cashbook balance at the statement date: {{ number_format($bookBalance, 2) }}. Cleared before this reconciliation: {{ number_format($base, 2) }}.</div>

    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
        <input class="form-control" style="max-width:260px" id="filter" placeholder="Filter lines" aria-label="Filter lines">
        <button type="button" class="btn btn-sm btn-outline-secondary" id="allIn">Tick all money in</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="allOut">Tick all money out</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="none">Clear ticks</button>
    </div>

    <div class="card"><div class="table-responsive" style="max-height:60vh"><table class="table table-sm table-hover mb-0 align-middle">
        <thead style="position:sticky;top:0;background:#fff"><tr><th style="width:36px"></th><th>Date</th><th>Journal</th><th>Type</th><th>Description</th><th class="num">Money in</th><th class="num">Money out</th></tr></thead>
        <tbody>
        @forelse ($lines as $l)
            <tr class="line">
                <td><input type="checkbox" class="form-check-input tick" name="lines[]" value="{{ $l->id }}" data-amt="{{ $l->debit - $l->credit }}" data-dir="{{ $l->debit > 0 ? 'in' : 'out' }}" aria-label="Cleared" @checked(in_array($l->id, old('lines', $ticked)))></td>
                <td>{{ \Illuminate\Support\Carbon::parse($l->journal_date)->format('d M Y') }}</td><td>{{ $l->journal_no }}</td><td>{{ str_replace('_', ' ', $l->source_type) }}</td><td>{{ $l->description ?: $l->jdesc }}</td>
                <td class="num">{{ $l->debit > 0 ? number_format($l->debit, 2) : '' }}</td><td class="num">{{ $l->credit > 0 ? number_format($l->credit, 2) : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted p-4">Nothing left to reconcile up to this date.</td></tr>
        @endforelse
        </tbody></table></div></div>

    <div class="d-flex gap-2 mt-3">
        <button class="btn btn-outline-secondary" name="action" value="save">Save progress</button>
        <button class="btn btn-primary" name="action" value="complete" id="complete">Complete reconciliation</button>
    </div>
</form>
<form method="POST" action="{{ route('banking.recon.discard', $r) }}" class="mt-2" onsubmit="return confirm('Discard this reconciliation? Ticks are lost.')">@csrf @method('DELETE') <button class="btn btn-sm btn-outline-danger">Discard</button></form>

@push('scripts')
<script>
    const base = {{ $base }};
    const fmt = n => n.toLocaleString('en-KE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const ticks = () => [...document.querySelectorAll('.tick')];
    function calc() {
        let t = 0, n = 0;
        ticks().forEach(c => { if (c.checked) { t += parseFloat(c.dataset.amt); n++; } });
        const cleared = Math.round((base + t) * 100) / 100, diff = Math.round(((parseFloat(document.getElementById('stmt').value) || 0) - cleared) * 100) / 100;
        document.getElementById('cleared').textContent = fmt(cleared); document.getElementById('count').textContent = n;
        document.getElementById('diff').textContent = fmt(diff);
        document.getElementById('diffnote').textContent = Math.abs(diff) < 0.005 ? 'Balanced. You can complete it.' : 'Must be 0.00 to complete.';
        document.getElementById('diffcard').className = 'card p-2 h-100 ' + (Math.abs(diff) < 0.005 ? 'border-success' : 'border-warning');
    }
    document.getElementById('rform').addEventListener('input', calc);
    document.getElementById('allIn').onclick = () => { ticks().filter(c => c.dataset.dir === 'in' && c.closest('tr').style.display !== 'none').forEach(c => c.checked = true); calc(); };
    document.getElementById('allOut').onclick = () => { ticks().filter(c => c.dataset.dir === 'out' && c.closest('tr').style.display !== 'none').forEach(c => c.checked = true); calc(); };
    document.getElementById('none').onclick = () => { ticks().forEach(c => c.checked = false); calc(); };
    document.getElementById('filter').addEventListener('input', e => { const q = e.target.value.toLowerCase(); document.querySelectorAll('tr.line').forEach(r => r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none'); });
    calc();
</script>
@endpush
@endif
@endsection
