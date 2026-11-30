@extends('layouts.app')
@section('title','Journals')
@section('content')
<div class="d-flex justify-content-between mb-3"><h4>Journals</h4><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#journalModal">+ Manual Journal</button></div>
<form class="row g-2 mb-3">
  <div class="col-md-2"><select name="source" class="form-select"><option value="">All sources</option>@foreach(['invoice','receipt','credit_note','manual'] as $s)<option value="{{ $s }}" @selected(request('source')==$s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>@endforeach</select></div>
  <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
  <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
  <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Journal no. / description"></div>
  <div class="col"><button class="btn btn-outline-secondary">Filter</button></div>
</form>
<div class="card"><table class="table table-sm table-hover mb-0 align-top">
  <thead><tr><th>Date</th><th>Journal #</th><th>Source</th><th>Description / lines</th><th class="num">Amount</th><th></th></tr></thead>
  @forelse($journals as $j)
  <tr>
    <td>{{ $j->journal_date->format('d M Y') }}</td><td>{{ $j->journal_no }}</td>
    <td>{{ ucfirst(str_replace('_',' ',$j->source_type)) }} @if($j->is_reversal)<span class="badge bg-dark">Reversal</span>@elseif($j->source_type=='manual' && in_array($j->id,$reversed))<span class="badge bg-secondary">Reversed</span>@endif</td>
    <td><details><summary>{{ $j->description }}</summary>
      <table class="table table-sm table-borderless mb-0 small">
        @foreach($j->lines as $l)<tr><td>{{ $l->account->code }} – {{ $l->account->name }}</td><td class="num" style="width:110px">{{ $l->debit>0 ? number_format($l->debit,2) : '' }}</td><td class="num" style="width:110px">{{ $l->credit>0 ? number_format($l->credit,2) : '' }}</td></tr>@endforeach
      </table></details></td>
    <td class="num">{{ number_format($j->lines->sum('debit'),2) }}</td>
    <td class="text-end">@if($j->source_type=='manual' && !$j->is_reversal && !in_array($j->id,$reversed))<button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#reverseModal" data-url="{{ route('journals.reverse',$j) }}" data-label="journal {{ $j->journal_no }}">Reverse</button>@endif</td>
  </tr>
  @empty<tr><td colspan="6" class="text-center text-muted py-3">No journals.</td></tr>@endforelse
</table></div>
<div class="mt-3">{{ $journals->links() }}</div>

<div class="modal fade" id="journalModal" tabindex="-1"><div class="modal-dialog modal-xl"><form class="modal-content" method="post" action="{{ route('journals.store') }}" data-ajax>@csrf
  <div class="modal-header"><h5 class="modal-title">Manual Journal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="alert alert-danger py-2 form-errors d-none"></div>
    <p class="small text-muted">Use for opening cash/bank balances, capital, income and adjustments. Payables postings (Accounts Payable) come from invoices, receipts and credit notes only.</p>
    <div class="row g-3 mb-3">
      <div class="col-md-3"><label class="form-label">Date</label><input type="date" name="journal_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
      <div class="col-md-9"><label class="form-label">Description</label><input name="description" class="form-control" maxlength="255" required></div>
    </div>
    <table class="table table-sm align-middle mb-2" id="jTbl"><thead><tr><th style="width:38%">Account</th><th>Line description</th><th class="num" style="width:15%">Debit</th><th class="num" style="width:15%">Credit</th><th style="width:36px"></th></tr></thead><tbody></tbody>
      <tfoot><tr><td colspan="2" class="text-end fw-semibold">Totals</td><td class="num fw-semibold" id="jDr">0.00</td><td class="num fw-semibold" id="jCr">0.00</td><td></td></tr>
      <tr><td colspan="5" class="text-end small" id="jDiff"></td></tr></tfoot></table>
    <button type="button" class="btn btn-sm btn-outline-primary" id="jAdd">+ Add line</button>
    <select id="jAcc" class="d-none" tabindex="-1">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->code }} – {{ $a->name }}</option>@endforeach</select>
  </div>
  <div class="modal-footer"><button class="btn btn-primary">Post journal</button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button></div>
</form></div></div>
@include('partials.reverse-modal')
@endsection
@push('scripts')
<script>
(() => {
  const m = document.getElementById('journalModal'), f = m.querySelector('form'), tb = document.querySelector('#jTbl tbody'), tpl = document.getElementById('jAcc').innerHTML;
  let n = 0;
  const jDr = document.getElementById('jDr'), jCr = document.getElementById('jCr'), jDiff = document.getElementById('jDiff');
  const fmt = v => Number(v).toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
  function calc(){
    let d = 0, c = 0;
    tb.querySelectorAll('tr').forEach(tr => { d += parseFloat(tr.querySelector('.dr').value)||0; c += parseFloat(tr.querySelector('.cr').value)||0; });
    jDr.textContent = fmt(d); jCr.textContent = fmt(c);
    const diff = Math.round((d - c) * 100) / 100;
    jDiff.textContent = diff === 0 ? (d > 0 ? 'Balanced' : '') : `Out of balance by ${fmt(Math.abs(diff))}`;
    jDiff.className = 'text-end small ' + (diff === 0 ? 'text-success' : 'text-danger');
  }
  function addRow(){
    const i = n++;
    tb.insertAdjacentHTML('beforeend', `<tr>
      <td><select name="lines[${i}][account_id]" class="form-select form-select-sm" required><option value="">Select…</option>${tpl}</select></td>
      <td><input name="lines[${i}][description]" class="form-control form-control-sm" maxlength="255"></td>
      <td><input type="number" step="0.01" min="0" name="lines[${i}][debit]" class="form-control form-control-sm num dr"></td>
      <td><input type="number" step="0.01" min="0" name="lines[${i}][credit]" class="form-control form-control-sm num cr"></td>
      <td><button type="button" class="btn btn-sm btn-link text-danger p-0 rm">✕</button></td></tr>`);
  }
  tb.addEventListener('input', calc);
  tb.addEventListener('click', e => { if (e.target.closest('.rm') && tb.rows.length > 2) { e.target.closest('tr').remove(); calc(); } });
  document.getElementById('jAdd').addEventListener('click', addRow);
  m.addEventListener('show.bs.modal', () => {
    f.reset(); f.querySelector('.form-errors').classList.add('d-none'); tb.innerHTML = ''; addRow(); addRow(); calc();
  });
})();
</script>
@endpush
