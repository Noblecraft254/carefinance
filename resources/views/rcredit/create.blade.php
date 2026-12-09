@extends('layouts.app')
@section('title', 'New credit note')
@section('content')
<h1 class="h4 mb-3">New credit note</h1>
<form method="GET" class="card p-3 mb-3" style="max-width:640px"><label class="form-label" for="c-d">Debtor</label>
    <div class="input-group"><select id="c-d" class="form-select" name="debtor_id" onchange="this.form.submit()"><option value="">Choose</option>
        @foreach ($debtors as $d)<option value="{{ $d->id }}" @selected(request('debtor_id') == $d->id)>{{ $d->name }}</option>@endforeach</select>
    <button class="btn btn-outline-secondary">Load invoices</button></div></form>

@if (request('debtor_id'))
<form method="POST" action="{{ route('rcredit.store') }}" class="card p-3" style="max-width:760px">
    @csrf
    <div class="row g-3">
        <div class="col-md-12"><label class="form-label" for="c-inv">Invoice</label>
            <select id="c-inv" class="form-select" name="invoice_id" required><option value="">Choose invoice</option>
                @foreach ($invoices as $i)<option value="{{ $i->id }}" @selected(old('invoice_id') == $i->id)>{{ $i->invoice_no }} | {{ $i->invoice_date->format('d M Y') }} | outstanding {{ number_format($i->outstanding, 2) }}</option>@endforeach
            </select>@if ($invoices->isEmpty())<div class="form-text">This debtor has no outstanding invoices.</div>@endif</div>
        <div class="col-md-4"><label class="form-label" for="c-date">Date</label><input id="c-date" type="date" class="form-control" name="note_date" value="{{ old('note_date', now()->toDateString()) }}" required></div>
        <div class="col-md-4"><label class="form-label" for="c-amt">Amount</label><input id="c-amt" type="number" step="0.01" min="0.01" class="form-control" name="amount" value="{{ old('amount') }}" required></div>
        <div class="col-md-4"><label class="form-label" for="c-rsn">Reason</label><input id="c-rsn" class="form-control" name="reason" value="{{ old('reason') }}"></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary" @disabled($invoices->isEmpty())>Post credit note</button></div>
</form>
@endif
@endsection
