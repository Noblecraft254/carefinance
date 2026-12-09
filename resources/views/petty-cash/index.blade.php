@extends('layouts.app')
@section('title', 'Petty cash')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Petty cash vouchers</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#pcvModal">New requisition</button>
</div>

<div class="row g-3 mb-3">
    @forelse ($summary as $s)
    <div class="col-md-4"><div class="card p-3 h-100">
        <div class="text-muted small">{{ $s['cashbook']->name }}</div>
        <div class="fs-4 num" style="text-align:left">{{ number_format($s['on_hand'], 2) }}</div>
        <div class="small text-muted">Expected cash on hand</div>
        <div class="small mt-2">Ledger balance {{ number_format($s['balance'], 2) }}, less {{ number_format($s['pending'], 2) }} issued on vouchers not yet verified</div>
    </div></div>
    @empty
    <div class="col-12"><div class="alert alert-warning py-2 mb-0">No petty cash or M-Pesa cashbook yet. Add one under Setup &gt; Cashbooks before creating requisitions.</div></div>
    @endforelse
</div>

<form method="GET" class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label" for="p-q">PCV no., LPO or payee</label><input id="p-q" class="form-control" name="q" value="{{ request('q') }}"></div>
        <div class="col-md-3"><label class="form-label" for="p-st">Status</label>
            <select id="p-st" class="form-select" name="status"><option value="">All</option>
                @foreach (\App\Models\PettyCashVoucher::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l[0] }}</option>@endforeach
            </select></div>
        <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
    </div>
</form>

<form method="POST" action="{{ route('petty-cash.verify') }}">
    @csrf
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-muted small">Tick the vouchers you have checked, then verify. Verifying posts them to the ledger.</span>
        <button class="btn btn-success">Verify ticked vouchers</button>
    </div>
    <div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
        <thead><tr><th style="width:40px"><span class="visually-hidden">Verify</span></th><th>PCV no.</th><th>Date</th><th>Payee</th><th>Type</th>
            <th class="num">Issued</th><th class="num">Receipts</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($vouchers as $v)
            @php [$label, $colour] = \App\Models\PettyCashVoucher::STATUS_LABELS[$v->status]; @endphp
            <tr>
                <td>@if ($v->status === 'receipts_submitted')<input type="checkbox" class="form-check-input" name="ids[]" value="{{ $v->id }}" aria-label="Verify {{ $v->pcv_no }}">@endif</td>
                <td><a href="{{ route('petty-cash.show', $v) }}">{{ $v->pcv_no }}</a></td>
                <td>{{ $v->pcv_date->format('d M Y') }}</td>
                <td>{{ optional($v->payee)->name }}</td>
                <td>{{ $v->payment_type === 'mpesa' ? 'M-Pesa' : 'Cash' }}</td>
                <td class="num">{{ number_format($v->amount, 2) }}</td>
                <td class="num">{{ $v->receipts_total > 0 ? number_format($v->receipts_total, 2) : '' }}</td>
                <td><span class="badge text-bg-{{ $colour }}">{{ $label }}</span></td>
                <td class="text-end"><a href="{{ route('petty-cash.show', $v) }}">{{ $v->status === 'requested' ? 'Add receipts' : 'Open' }}</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-muted p-4">No vouchers yet. Create a requisition when petty cash is issued.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
</form>
<div class="mt-3">{{ $vouchers->links() }}</div>

<div class="modal fade" id="pcvModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('petty-cash.store') }}" class="modal-content">
    @csrf
    <div class="modal-header"><h2 class="modal-title h5">New cash requisition</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
        @include('petty-cash._requisition-fields', ['v' => null])
    </div>
    <div class="modal-footer"><button class="btn btn-primary">Create requisition</button></div>
</form></div></div>

@if ($errors->any() && old('pcv_date') !== null)
@push('scripts')<script>new bootstrap.Modal(document.getElementById('pcvModal')).show();</script>@endpush
@endif
@endsection
