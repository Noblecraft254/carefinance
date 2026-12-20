@extends('layouts.app')
@section('title', 'Cashier shifts')
@section('content')
@php $n = fn ($s) => (int) ($counts[$s] ?? 0); $qs = request()->except('tab', 'page'); @endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Cashier shift reports</h1>
    <div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="{{ route('shifts.summary') }}">Summary report</a><a class="btn btn-primary" href="{{ route('shifts.create') }}">New shift report</a></div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ $tab === 'open' ? 'active' : '' }}" href="{{ route('shifts.index', $qs + ['tab' => 'open']) }}">1. Captured <span class="badge text-bg-warning">{{ $n('open') }}</span></a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'verified' ? 'active' : '' }}" href="{{ route('shifts.index', $qs + ['tab' => 'verified']) }}">2. Verified and posted <span class="badge text-bg-success">{{ $n('verified') }}</span></a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'other' ? 'active' : '' }}" href="{{ route('shifts.index', $qs + ['tab' => 'other']) }}">Cancelled / reversed <span class="badge text-bg-secondary">{{ $n('cancelled') + $n('reversed') }}</span></a></li>
</ul>

<form method="GET" class="card p-3 mb-3"><input type="hidden" name="tab" value="{{ $tab }}"><div class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label" for="s-c">Cashier</label><select id="s-c" class="form-select" name="cashier_id"><option value="">All</option>
        @foreach ($cashiers as $c)<option value="{{ $c->id }}" @selected(request('cashier_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="s-f">From</label><input id="s-f" type="date" class="form-control" name="from" value="{{ request('from') }}"></div>
    <div class="col-md-3"><label class="form-label" for="s-t">To</label><input id="s-t" type="date" class="form-control" name="to" value="{{ request('to') }}"></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</div></form>

@if ($tab === 'open')<div class="alert alert-info py-2">Verifying a shift posts its net collections to the GL: each payment method to its cashbook, and the total to the revenue account.</div>@endif

<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>No.</th><th>Date</th><th>Shift</th><th>Cashier</th><th class="num">Cash (net)</th><th class="num">M-Pesa (net)</th><th class="num">Cards</th><th class="num">Cheques</th><th class="num">EFT / RTGS</th><th class="num">Net total</th><th>{{ $tab === 'verified' ? 'GL journal' : 'Status' }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $s)
        <tr class="{{ in_array($s->status, ['cancelled', 'reversed']) ? 'text-muted' : '' }}">
            <td>{{ $s->shift_no }}</td><td>{{ $s->shift_date->format('d M Y') }}</td><td>{{ $s->shift }}</td><td>{{ $s->cashier_name }}</td>
            <td class="num">{{ number_format($s->cash_net, 2) }}</td><td class="num">{{ number_format($s->mpesa_net, 2) }}</td><td class="num">{{ number_format($s->card_received, 2) }}</td>
            <td class="num">{{ number_format($s->cheque_received, 2) }}</td><td class="num">{{ number_format($s->eft_received, 2) }}</td><td class="num"><strong>{{ number_format($s->total, 2) }}</strong></td>
            <td>{{ $tab === 'verified' ? $s->journal_no : \App\Models\CashierShift::STATUS_LABELS[$s->status][0] }}</td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('shifts.print', $s) }}" data-dialog="{{ route('shifts.print', $s) }}" data-dialog-title="Cashier shift report {{ $s->shift_no }}">View / print</a>
                @if ($s->status === 'open')
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('shifts.edit', $s) }}">Edit</a>
                    <form method="POST" action="{{ route('shifts.verify', $s) }}" class="d-inline" onsubmit="return confirm('Verify {{ $s->shift_no }} and post {{ number_format($s->total, 2) }} to the GL?')">@csrf <button class="btn btn-sm btn-success">Verify and post</button></form>
                    <form method="POST" action="{{ route('shifts.cancel', $s) }}" class="d-inline" onsubmit="return confirm('Cancel {{ $s->shift_no }}?')">@csrf <button class="btn btn-sm btn-outline-danger">Cancel</button></form>
                @elseif ($s->status === 'verified')
                    <form method="POST" action="{{ route('shifts.reverse', $s) }}" class="d-inline" onsubmit="return confirm('Reverse {{ $s->shift_no }}? A reversing journal is posted.')">@csrf <button class="btn btn-sm btn-outline-danger">Reverse</button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="12" class="text-muted p-4">Nothing here.</td></tr>
    @endforelse
    </tbody>
    @if ($totals->n > 0)
    <tfoot><tr class="fw-semibold"><td colspan="4">Total ({{ $totals->n }} shifts)</td><td class="num">{{ number_format($totals->cash, 2) }}</td><td class="num">{{ number_format($totals->mpesa, 2) }}</td>
        <td class="num">{{ number_format($totals->card, 2) }}</td><td class="num">{{ number_format($totals->cheque, 2) }}</td><td class="num">{{ number_format($totals->eft, 2) }}</td><td class="num">{{ number_format($totals->total, 2) }}</td><td colspan="2"></td></tr></tfoot>
    @endif
</table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
