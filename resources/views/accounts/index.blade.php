@extends('layouts.app')
@section('title','Chart of Accounts')
@section('content')
<div class="d-flex justify-content-between mb-3"><h4>Chart of Accounts</h4><a class="btn btn-primary" href="{{ route('accounts.create') }}">+ New Account</a></div>
<form class="row g-2 mb-3">
  <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search code or name"></div>
  <div class="col-md-3"><select name="type" class="form-select"><option value="">All types</option>
    @foreach(['asset','liability','equity','income','expense'] as $t)<option value="{{ $t }}" @selected(request('type')==$t)>{{ ucfirst($t) }}</option>@endforeach</select></div>
  <div class="col"><button class="btn btn-outline-secondary">Filter</button></div>
</form>
<div class="card"><table class="table table-sm table-hover mb-0">
  <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Status</th><th></th></tr></thead>
  @forelse($accounts as $a)
  <tr><td>{{ $a->code }}</td><td>{{ $a->name }}</td><td>{{ ucfirst($a->type) }}</td>
    <td>{!! $a->is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' !!}</td>
    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('accounts.edit',$a) }}">Edit</a>
      <form class="d-inline" method="post" action="{{ route('accounts.destroy',$a) }}" onsubmit="return confirm('Delete account?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  @empty<tr><td colspan="5" class="text-center text-muted py-3">No accounts.</td></tr>@endforelse
</table></div>
<div class="mt-3">{{ $accounts->links() }}</div>
@endsection
