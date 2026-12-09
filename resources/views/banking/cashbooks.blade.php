@extends('layouts.app')
@section('title', 'Cashbook balances')
@section('content')
<h1 class="h4 mb-3">Cashbook balances</h1>
<div class="card"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Cashbook</th><th>Type</th><th>Account number</th><th class="num">Balance</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $c)
        <tr class="{{ $c->is_active ? '' : 'text-muted' }}">
            <td>{{ $c->name }}</td>
            <td>{{ ['bank' => 'Bank', 'petty_cash' => 'Petty cash', 'mpesa' => 'M-Pesa'][$c->type] ?? $c->type }}</td>
            <td>{{ $c->account_number }}</td>
            <td class="num">{{ number_format($c->balance, 2) }}</td>
            <td class="text-end"><a href="{{ route('banking.ledger', ['cashbook_id' => $c->id]) }}">Ledger</a></td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-muted p-4">No cashbooks yet. Add them under Setup &gt; Cashbooks.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr class="fw-semibold"><td colspan="3">Total</td><td class="num">{{ number_format($rows->sum('balance'), 2) }}</td><td></td></tr></tfoot>
</table></div>
<p class="text-muted mt-2 small">Balances are the ledger balance of each cashbook's GL account. Opening balances need to be in the ledger for these to match the bank.</p>
@endsection
