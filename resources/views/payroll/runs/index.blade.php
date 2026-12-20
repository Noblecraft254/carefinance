@extends('layouts.app')
@section('title', 'Payroll months')
@section('content')
<h1 class="h4 mb-1">Payroll months</h1>
<p class="text-muted">Work in the open month, then close it. Closing posts the month to the GL and opens the next one.</p>
<form method="POST" action="{{ route('payroll.runs.store') }}" class="card p-3 mb-3" style="max-width:560px">@csrf
    <div class="row g-2 align-items-end"><div class="col-md-5"><label class="form-label" for="p">Open a payroll month</label><input id="p" type="month" name="period" value="{{ old('period', $suggest) }}" class="form-control" required></div>
    <div class="col-md-4"><button class="btn btn-primary">Open month</button></div></div>
    <div class="form-text">Normally the next month opens by itself when you close the current one. Use this for your first month.</div>
</form>
<div class="card"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Month</th><th>No.</th><th>Status</th><th class="num">Staff</th><th class="num">Gross</th><th class="num">Deductions</th><th class="num">Net pay</th><th></th></tr></thead><tbody>
    @forelse ($runs as $r)
        <tr class="{{ $r->status === 'reversed' ? 'text-muted' : '' }}"><td class="fw-semibold">{{ $r->period->format('F Y') }}</td><td>{{ $r->run_no }}</td>
            <td><span class="badge {{ $r->status === 'draft' ? 'text-bg-warning' : ($r->status === 'approved' ? 'text-bg-success' : 'text-bg-secondary') }}">{{ $r->status === 'draft' ? 'Open' : ($r->status === 'approved' ? 'Closed and posted' : 'Reversed') }}</span></td>
            <td class="num">{{ $r->employees }}</td><td class="num">{{ number_format($r->gross + $r->nontaxable, 2) }}</td>
            <td class="num">{{ number_format($r->gross + $r->nontaxable - $r->net, 2) }}</td><td class="num">{{ number_format($r->net, 2) }}</td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('payroll.runs.show', $r) }}">Open</a></td></tr>
    @empty <tr><td colspan="8" class="text-center text-muted py-3">No payroll month yet. Open the first one above.</td></tr> @endforelse
</tbody></table></div>
<div class="mt-3">{{ $runs->links() }}</div>
@endsection
