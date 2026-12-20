@extends('layouts.app')
@section('title', 'Statutory remittances')
@section('content')
<h1 class="h4 mb-1">Statutory remittances</h1>
<p class="text-muted">Pay PAYE, NSSF, SHIF, the housing levy and other deductions over to the authority. Each posts Dr the payable, Cr the cashbook you pay from.</p>
<div class="card mb-3"><table class="table table-sm align-middle mb-0"><thead><tr><th>Liability</th><th class="num">Outstanding in the GL</th><th></th></tr></thead><tbody>
    @foreach ($liabilities as $l)
        <tr><td>{{ $l['label'] }}</td><td class="num">{{ $l['mapped'] ? number_format($l['outstanding'], 2) : 'account not mapped' }}</td>
            <td class="text-end">@if ($l['mapped'])<button type="button" class="btn btn-sm btn-outline-primary" onclick="document.getElementById('rl').value='{{ $l['key'] }}';document.getElementById('ra').value='{{ max(0, $l['outstanding']) }}';document.getElementById('ra').focus()">Pay</button>@endif</td></tr>
    @endforeach
</tbody></table></div>
<form method="POST" action="{{ route('payroll.remit.store') }}" class="card p-3 mb-3">@csrf
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label" for="rl">Liability</label><select id="rl" name="liability" class="form-select" required>@foreach ($liabilities as $l)@if ($l['mapped'])<option value="{{ $l['key'] }}" @selected(old('liability') === $l['key'])>{{ $l['label'] }}</option>@endif @endforeach</select></div>
        <div class="col-md-2"><label class="form-label" for="ra">Amount</label><input id="ra" type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label" for="rc">Pay from</label><select id="rc" name="cashbook_id" class="form-select" required>@foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(old('cashbook_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label" for="rd">Date</label><input id="rd" type="date" name="remit_date" value="{{ old('remit_date', now()->toDateString()) }}" class="form-control" required></div>
        <div class="col-md-2"><label class="form-label" for="rr">Reference</label><input id="rr" name="reference" value="{{ old('reference') }}" class="form-control" maxlength="100"></div>
        <div class="col-12"><button class="btn btn-primary">Post remittance</button></div>
    </div>
</form>
<div class="card"><table class="table table-sm align-middle mb-0"><thead><tr><th>No.</th><th>Date</th><th>Liability</th><th>Paid from</th><th>Reference</th><th class="num">Amount</th><th>Journal</th><th></th></tr></thead><tbody>
    @forelse ($history as $h)
        <tr class="{{ $h->status === 'reversed' ? 'text-muted' : '' }}"><td>{{ $h->remit_no }}</td><td>{{ \Illuminate\Support\Carbon::parse($h->remit_date)->format('d M Y') }}</td><td>{{ $h->label }}</td><td>{{ $h->cashbook }}</td><td>{{ $h->reference }}</td>
            <td class="num">{{ number_format($h->amount, 2) }}</td><td>{{ $h->journal_no }}</td>
            <td class="text-end">@if ($h->status === 'posted')<form method="POST" action="{{ route('payroll.remit.reverse', $h->id) }}" onsubmit="return confirm('Reverse {{ $h->remit_no }}?')">@csrf<button class="btn btn-sm btn-outline-danger">Reverse</button></form>@else Reversed @endif</td></tr>
    @empty <tr><td colspan="8" class="text-center text-muted py-3">No remittances yet.</td></tr> @endforelse
</tbody></table></div>
<div class="mt-3">{{ $history->links() }}</div>
@endsection
