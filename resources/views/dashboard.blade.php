@extends('layouts.app')
@section('title','Dashboard')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Dashboard</h4>
</div>
<div class="row g-3 mb-4">
  @foreach([['Total owed (opening + invoiced)',$totalDue,'primary'],['Total paid',$paid,'success'],['Outstanding balance',$balance,'warning'],['Overdue',$overdue,'danger']] as [$l,$v,$c])
  <div class="col-md-3"><div class="card border-{{ $c }}"><div class="card-body"><div class="text-muted small">{{ $l }}</div><div class="fs-4 fw-semibold">{{ number_format($v,2) }}</div></div></div></div>
  @endforeach
</div>
<div class="row g-3 mb-4">
  <div class="col-lg-4"><div class="card h-100"><div class="card-body">
    <h6>Paid vs Balance</h6><canvas id="pie" height="220"></canvas>
    <div class="text-center mt-2"><span class="badge bg-success">Paid {{ $paidPct }}%</span> <span class="badge bg-warning text-dark">Balance {{ $balPct }}%</span></div>
    <div class="progress mt-3"><div class="progress-bar bg-success" style="width:{{ $paidPct }}%"></div><div class="progress-bar bg-warning" style="width:{{ $balPct }}%"></div></div>
    <div class="small text-muted mt-3">{{ $supplierCount }} suppliers &middot; {{ $openInvoices }} open invoices</div>
    <div class="small text-muted">Credit notes applied: {{ number_format($credits,2) }}</div>
  </div></div></div>
  <div class="col-lg-8"><div class="card h-100"><div class="card-body"><h6>Last 6 months: Invoiced vs Paid</h6><canvas id="bar" height="110"></canvas></div></div></div>
</div>
<div class="row g-3">
  <div class="col-lg-3 col-md-6"><div class="card"><div class="card-header">Top balances</div><table class="table table-sm mb-0">
    @forelse($top as $s)<tr><td>{{ $s->name }}</td><td class="num">{{ number_format($s->balance,2) }}</td></tr>@empty<tr><td class="text-muted">Nothing outstanding.</td></tr>@endforelse</table></div></div>
  <div class="col-lg-3 col-md-6"><div class="card"><div class="card-header">Recent invoices</div><table class="table table-sm mb-0">
    @foreach($recentInvoices as $i)<tr><td>{{ $i->invoice_date->format('d M') }} · {{ $i->supplier->name }}</td><td class="num">{{ number_format($i->amount,2) }}</td></tr>@endforeach</table></div></div>
  <div class="col-lg-3 col-md-6"><div class="card"><div class="card-header">Recent receipts</div><table class="table table-sm mb-0">
    @foreach($recentReceipts as $p)<tr><td>{{ $p->payment_date->format('d M') }} · {{ $p->supplier->name }}</td><td class="num">{{ number_format($p->amount,2) }}</td></tr>@endforeach</table></div></div>
  <div class="col-lg-3 col-md-6"><div class="card"><div class="card-header">Recent credit notes</div><table class="table table-sm mb-0">
    @forelse($recentCreditNotes as $c)<tr><td>{{ $c->note_date->format('d M') }} · {{ $c->supplier->name }}</td><td class="num">{{ number_format($c->amount,2) }}</td></tr>@empty<tr><td class="text-muted">No credit notes.</td></tr>@endforelse</table></div></div>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('pie'), {type:'doughnut', data:{labels:['Paid','Balance'], datasets:[{data:[{{ $paid }}, {{ max($balance,0) }}], backgroundColor:['#198754','#ffc107']}]}, options:{plugins:{legend:{position:'bottom'}}}});
const m = @json($monthly);
new Chart(document.getElementById('bar'), {type:'bar', data:{labels:m.labels, datasets:[{label:'Invoiced', data:m.invoiced, backgroundColor:'#0d6efd'},{label:'Paid', data:m.paid, backgroundColor:'#198754'}]}, options:{scales:{y:{beginAtZero:true}}}});
</script>
@endpush
