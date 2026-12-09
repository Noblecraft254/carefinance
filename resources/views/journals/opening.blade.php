@extends('layouts.app')
@section('title', 'Opening balances')
@section('content')
<h1 class="h4 mb-1">Opening balances</h1>
<p class="text-muted">Enter each account's balance at the start date as a debit or a credit. Typical: bank and cash as debits, accumulated reserves as credits. If the figures don't balance, the difference goes to the balancing account you choose.</p>
<div class="alert alert-info py-2">Insurance claims, supplier balances and debtor balances are not entered here. Bring them in as claims (Excel upload), supplier invoices and debtor invoices dated before the start date, so every balance has an insurer, patient, supplier or debtor behind it.</div>

@if ($existing->isNotEmpty())
<div class="alert alert-warning py-2">Opening balances were already posted ({{ $existing->map(fn ($j) => $j->journal_no.' on '.$j->journal_date->format('d M Y'))->implode(', ') }}). Posting again adds to them. Reverse the earlier journal first if you want to replace it.</div>
@endif

<form method="POST" action="{{ route('journals.opening.store') }}" id="oform">
    @csrf
    <div class="card p-3 mb-3"><div class="row g-3">
        <div class="col-md-3"><label class="form-label" for="o-date">Opening date</label><input id="o-date" type="date" class="form-control" name="journal_date" value="{{ old('journal_date') }}" required></div>
        <div class="col-md-5"><label class="form-label" for="o-bal">Balancing account (absorbs any difference)</label>
            <select id="o-bal" class="form-select" name="balancing_account_id"><option value="">None, the figures must balance</option>
                @foreach ($accounts->where('type', 'equity') as $a)<option value="{{ $a->id }}" @selected(old('balancing_account_id') == $a->id)>{{ $a->code }} - {{ $a->name }}</option>@endforeach
            </select></div>
    </div></div>
    <div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Code</th><th>Account</th><th>Type</th><th style="width:160px" class="num">Debit</th><th style="width:160px" class="num">Credit</th></tr></thead>
        <tbody>
        @foreach ($accounts as $a)
            @php $locked = in_array($a->id, $controls, true); @endphp
            <tr class="{{ $locked ? 'text-muted' : '' }}"><td>{{ $a->code }}</td><td>{{ $a->name }}@if ($locked) <span class="small">(control account: use invoices or claims)</span>@endif</td><td>{{ ucfirst($a->type) }}</td>
                <td><input type="number" step="0.01" min="0" class="form-control form-control-sm num dr" name="amounts[{{ $a->id }}][debit]" value="{{ old('amounts.'.$a->id.'.debit') }}" @disabled($locked) aria-label="Debit {{ $a->name }}"></td>
                <td><input type="number" step="0.01" min="0" class="form-control form-control-sm num cr" name="amounts[{{ $a->id }}][credit]" value="{{ old('amounts.'.$a->id.'.credit') }}" @disabled($locked) aria-label="Credit {{ $a->name }}"></td></tr>
        @endforeach
        </tbody>
        <tfoot><tr class="fw-semibold"><td colspan="3" id="odiff"></td><td class="num" id="otd">0.00</td><td class="num" id="otc">0.00</td></tr></tfoot>
    </table></div></div>
    <div class="mt-3"><button class="btn btn-primary">Post opening balances</button></div>
</form>
@push('scripts')
<script>
    const fmt = n => n.toLocaleString('en-KE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const sum = s => [...document.querySelectorAll(s)].reduce((t, i) => t + (parseFloat(i.value) || 0), 0);
    function calc() { const d = sum('.dr'), c = sum('.cr'), x = d - c;
        document.getElementById('otd').textContent = fmt(d); document.getElementById('otc').textContent = fmt(c);
        document.getElementById('odiff').textContent = Math.abs(x) < 0.005 ? (d > 0 ? 'Balanced' : '') : 'Difference ' + fmt(Math.abs(x)) + ' goes to the balancing account'; }
    document.getElementById('oform').addEventListener('input', calc); calc();
</script>
@endpush
@endsection
