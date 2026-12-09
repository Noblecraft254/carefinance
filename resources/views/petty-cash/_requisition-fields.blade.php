@php $val = fn ($k, $d = '') => old($k, $v->{$k} ?? $d); @endphp
<div class="row">
    <div class="col-md-6 mb-3"><label class="form-label">PCV date</label>
        <input type="date" class="form-control" name="pcv_date" value="{{ $v ? $v->pcv_date->toDateString() : old('pcv_date', now()->toDateString()) }}" required></div>
    <div class="col-md-6 mb-3"><label class="form-label">Payment type</label>
        <select class="form-select" name="payment_type" required>
            <option value="">Choose</option>
            <option value="cash" @selected($val('payment_type') === 'cash')>Cash</option>
            <option value="mpesa" @selected($val('payment_type') === 'mpesa')>M-Pesa</option>
        </select></div>
</div>
<div class="mb-3"><label class="form-label">Paid from</label>
    <select class="form-select" name="cashbook_id" required>
        <option value="">Choose cashbook</option>
        @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected($val('cashbook_id') == $c->id)>{{ $c->name }} ({{ $c->type === 'mpesa' ? 'M-Pesa' : 'Petty cash' }})</option>@endforeach
    </select>
    <div class="form-text">Cash comes from a petty cash cashbook and M-Pesa from an M-Pesa cashbook.</div></div>
<div class="mb-3"><label class="form-label">Payee</label>
    <select class="form-select" name="payee_id" required><option value="">Choose payee</option>
        @foreach ($payees as $p)<option value="{{ $p->id }}" @selected($val('payee_id') == $p->id)>{{ $p->name }}</option>@endforeach
    </select></div>
<div class="mb-3"><label class="form-label">Supplier (optional)</label>
    <select class="form-select" name="supplier_id"><option value="">None</option>
        @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected($val('supplier_id') == $s->id)>{{ $s->label }}</option>@endforeach
    </select></div>
<div class="row">
    <div class="col-md-6 mb-3"><label class="form-label">PCV amount</label><input type="number" step="0.01" min="0.01" class="form-control" name="amount" value="{{ $val('amount') }}" required></div>
    <div class="col-md-6 mb-3"><label class="form-label">LPO number (optional)</label><input class="form-control" name="lpo_no" value="{{ $val('lpo_no') }}"></div>
</div>
<div class="mb-1"><label class="form-label">Purpose (optional)</label><input class="form-control" name="purpose" value="{{ $val('purpose') }}"></div>
