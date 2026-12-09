@extends('layouts.app')
@section('title', 'Capture remittance')
@section('content')
<h1 class="h4 mb-3">Capture remittance</h1>

<form method="GET" class="card p-3 mb-3" style="max-width:640px">
    <label class="form-label" for="rc-ins">Insurance company</label>
    <div class="input-group">
        <select id="rc-ins" class="form-select" name="insurance_id" onchange="this.form.submit()"><option value="">Choose</option>
            @foreach ($insurances as $i)<option value="{{ $i->id }}" @selected(request('insurance_id') == $i->id)>{{ $i->iname }}</option>@endforeach
        </select>
        <button class="btn btn-outline-secondary">Load invoices</button>
    </div>
</form>

@if (request('insurance_id'))
<form method="POST" action="{{ route('remittances.store') }}" class="card p-3">
    @csrf
    <input type="hidden" name="insurance_id" value="{{ request('insurance_id') }}">
    <div class="row g-3 mb-3">
        <div class="col-md-3"><label class="form-label" for="rm-date">Date received</label><input id="rm-date" type="date" class="form-control" name="remit_date" value="{{ old('remit_date', now()->toDateString()) }}" required></div>
        <div class="col-md-3"><label class="form-label" for="rm-ref">Cheque / EFT reference</label><input id="rm-ref" class="form-control" name="reference" value="{{ old('reference') }}" required></div>
        <div class="col-md-3"><label class="form-label" for="rm-cb">Paid into</label>
            <select id="rm-cb" class="form-select" name="cashbook_id" required><option value="">Choose</option>
                @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(old('cashbook_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div class="col-md-3"><label class="form-label" for="rm-amt">Amount received</label><input id="rm-amt" type="number" step="0.01" min="0.01" class="form-control" name="amount" value="{{ old('amount') }}" required></div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h6 mb-0">Outstanding invoices</h2>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="auto">Allocate oldest first</button>
    </div>
    <div class="table-responsive"><table class="table table-sm align-middle">
        <thead><tr><th>Date</th><th>Invoice</th><th>Patient</th><th class="num">Outstanding</th><th style="width:170px">Allocate</th></tr></thead>
        <tbody>
        @forelse ($claims as $c)
            @php $out = $c->amount - $c->paid - $c->discount; @endphp
            <tr>
                <td>{{ $c->claim_date->format('d M Y') }}</td><td>{{ $c->invoice_no }}</td><td>{{ $c->pno }} {{ $c->pname }}</td>
                <td class="num">{{ number_format($out, 2) }}</td>
                <td><div class="input-group input-group-sm">
                    <input type="number" step="0.01" min="0" max="{{ $out }}" class="form-control num alloc" name="alloc[{{ $c->id }}]" value="{{ old('alloc.'.$c->id) }}" data-out="{{ $out }}" aria-label="Allocate to {{ $c->invoice_no }}">
                    <button type="button" class="btn btn-outline-secondary full">Full</button>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-muted p-3">This insurance company has no outstanding invoices.</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr class="fw-semibold"><td colspan="3">Allocated</td><td class="num" id="alloc-total">0.00</td><td id="alloc-diff" class="small"></td></tr></tfoot>
    </table></div>
    <div><button class="btn btn-primary" @disabled($claims->isEmpty())>Post remittance</button></div>
</form>

@push('scripts')
<script>
    const inputs = [...document.querySelectorAll('.alloc')], amount = document.getElementById('rm-amt');
    const fmt = n => n.toLocaleString('en-KE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    function recalc() {
        const total = inputs.reduce((s, i) => s + (parseFloat(i.value) || 0), 0), diff = (parseFloat(amount.value) || 0) - total;
        document.getElementById('alloc-total').textContent = fmt(total);
        document.getElementById('alloc-diff').textContent = Math.abs(diff) < 0.005 ? 'Matches the amount received.' : (diff > 0 ? fmt(diff) + ' still to allocate' : fmt(-diff) + ' over-allocated');
    }
    inputs.forEach(i => i.addEventListener('input', recalc)); amount.addEventListener('input', recalc);
    document.querySelectorAll('.full').forEach(b => b.addEventListener('click', () => { const i = b.previousElementSibling; i.value = i.dataset.out; recalc(); }));
    document.getElementById('auto').addEventListener('click', () => {
        let left = parseFloat(amount.value) || 0;
        inputs.forEach(i => { const a = Math.min(left, parseFloat(i.dataset.out)); i.value = a > 0 ? a.toFixed(2) : ''; left -= Math.max(a, 0); });
        recalc();
    });
    recalc();
</script>
@endpush
@endif
@endsection
