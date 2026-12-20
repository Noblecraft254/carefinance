@extends('layouts.app')
@section('title', $shift ? 'Edit shift '.$shift->shift_no : 'New shift report')
@section('content')
<h1 class="h4 mb-1">{{ $shift ? 'Edit '.$shift->shift_no : 'Cashier shift report' }}</h1>
<p class="text-muted">Enter what the cashier collected during the shift, with any refunds paid out. Cashiers are managed under Setup &gt; Cashiers.</p>

@php $v = fn ($k) => old($k, $shift->$k ?? ''); $money = fn ($k) => old($k, ($shift && $shift->$k > 0) ? $shift->$k : ''); @endphp
<form method="POST" action="{{ $shift ? route('shifts.update', $shift) : route('shifts.store') }}" id="sform">
    @csrf @if ($shift) @method('PUT') @endif
    <div class="card p-3 mb-3"><div class="row g-3">
        <div class="col-md-5"><label class="form-label" for="f-c">Cashier</label><select id="f-c" class="form-select" name="cashier_id" required><option value="">Choose cashier</option>
            @foreach ($cashiers as $c)<option value="{{ $c->id }}" @selected($v('cashier_id') == $c->id)>{{ $c->name }}{{ $c->staff_no ? ' ('.$c->staff_no.')' : '' }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="f-d">Shift date</label><input id="f-d" type="date" class="form-control" name="shift_date" value="{{ old('shift_date', $shift ? $shift->shift_date->toDateString() : now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
        <div class="col-md-4"><label class="form-label" for="f-s">Shift</label><select id="f-s" class="form-select" name="shift" required>
            @foreach (\App\Models\CashierShift::SHIFTS as $s)<option @selected($v('shift') === $s)>{{ $s }}</option>@endforeach</select></div>
    </div></div>

    <div class="card p-3 mb-3">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="a1">Cash received</label><input id="a1" type="number" step="0.01" min="0" class="form-control amt" name="cash_received" value="{{ $money('cash_received') }}"></div>
            <div class="col-md-6"><label class="form-label" for="a2">Cash refunds paid</label><input id="a2" type="number" step="0.01" min="0" class="form-control amt neg" name="cash_refunds" value="{{ $money('cash_refunds') }}"></div>
            <div class="col-md-6"><label class="form-label" for="a3">M-Pesa received</label><input id="a3" type="number" step="0.01" min="0" class="form-control amt" name="mpesa_received" value="{{ $money('mpesa_received') }}"></div>
            <div class="col-md-6"><label class="form-label" for="a4">M-Pesa refunds paid</label><input id="a4" type="number" step="0.01" min="0" class="form-control amt neg" name="mpesa_refunds" value="{{ $money('mpesa_refunds') }}"></div>
            <div class="col-md-4"><label class="form-label" for="a5">Credit cards received</label><input id="a5" type="number" step="0.01" min="0" class="form-control amt" name="card_received" value="{{ $money('card_received') }}"></div>
            <div class="col-md-4"><label class="form-label" for="a6">Cheques received</label><input id="a6" type="number" step="0.01" min="0" class="form-control amt" name="cheque_received" value="{{ $money('cheque_received') }}"></div>
            <div class="col-md-4"><label class="form-label" for="a7">EFT / RTGS / money transfers</label><input id="a7" type="number" step="0.01" min="0" class="form-control amt" name="eft_received" value="{{ $money('eft_received') }}"></div>
            <div class="col-12"><label class="form-label" for="f-n">Notes</label><input id="f-n" class="form-control" name="notes" value="{{ $v('notes') }}" maxlength="255"></div>
        </div>
        <div class="mt-3 fs-5">Net collected: <strong id="total">0.00</strong> <span class="text-muted fs-6">(received less refunds)</span></div>
    </div>
    <button class="btn btn-primary">{{ $shift ? 'Save changes' : 'Save shift report' }}</button>
    <a class="btn btn-outline-secondary" href="{{ route('shifts.index') }}">Cancel</a>
</form>

@push('scripts')
<script>
    const fmt = n => n.toLocaleString('en-KE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    function calc() { let t = 0; document.querySelectorAll('.amt').forEach(i => { const v = parseFloat(i.value) || 0; t += i.classList.contains('neg') ? -v : v; }); document.getElementById('total').textContent = fmt(t); }
    document.getElementById('sform').addEventListener('input', calc); calc();
</script>
@endpush
@endsection
