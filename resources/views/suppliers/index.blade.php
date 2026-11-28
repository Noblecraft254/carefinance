@extends('layouts.app')
@section('title','Suppliers')
@section('content')
<div class="d-flex justify-content-between mb-3"><h4>Suppliers</h4><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#supplierModal">+ New Supplier</button></div>
<form class="row g-2 mb-3"><div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, code, phone"></div><div class="col"><button class="btn btn-outline-secondary">Search</button></div></form>
<div class="card"><table class="table table-sm table-hover mb-0">
  <thead><tr><th>Code</th><th>Name</th><th>Contact</th><th>Phone</th><th>Terms</th><th class="num">Balance</th><th></th></tr></thead>
  @forelse($suppliers as $s)
  <tr><td>{{ $s->code }}</td><td>{{ $s->name }} @unless($s->is_active)<span class="badge bg-secondary">Inactive</span>@endunless</td><td>{{ $s->contact_person }}</td><td>{{ $s->phone }}</td><td>{{ $s->payment_terms_days }}d</td>
    <td class="num">{{ number_format($s->balance,2) }}</td>
    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.statement',['supplier_id'=>$s->id,'from'=>now()->startOfYear()->toDateString(),'to'=>now()->toDateString()]) }}">Statement</a>
      <a class="btn btn-sm btn-outline-primary" href="{{ route('suppliers.edit',$s) }}">Edit</a>
      <form class="d-inline" method="post" action="{{ route('suppliers.destroy',$s) }}" onsubmit="return confirm('Delete supplier?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  @empty<tr><td colspan="7" class="text-center text-muted py-3">No suppliers.</td></tr>@endforelse
</table></div>
<div class="mt-3">{{ $suppliers->links() }}</div>

<div class="modal fade" id="supplierModal" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content" method="post" action="{{ route('suppliers.store') }}" data-ajax>@csrf
  <div class="modal-header"><h5 class="modal-title">New Supplier</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="alert alert-danger py-2 form-errors d-none"></div>
@include('suppliers._fields', ['supplier' => new \App\Models\Supplier(['code' => $next, 'payment_terms_days' => 30, 'is_active' => true])])
  </div>
  <div class="modal-footer"><button class="btn btn-primary">Save</button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button></div>
</form></div></div>
@endsection
