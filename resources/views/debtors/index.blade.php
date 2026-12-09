@extends('layouts.app')
@section('title', 'Debtors')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Debtors</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">Add debtor</button>
</div>

<form method="GET" class="mb-3" style="max-width:420px">
    <div class="input-group"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search by name or code" aria-label="Search debtors"><button class="btn btn-outline-secondary">Search</button></div>
</form>

<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>Email</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr class="{{ $r->is_active ? '' : 'text-muted' }}">
            <td>{{ $r->code }}</td><td>{{ $r->name }}</td><td>{{ $r->phone }}</td><td>{{ $r->email }}</td>
            <td>{{ $r->is_active ? 'Active' : 'Inactive' }}</td>
            <td class="text-end">
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('ledger.debtor', ['debtor_id' => $r->id]) }}">Statement</a>
                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#edit{{ $r->id }}">Edit</button>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-muted p-4">No debtors yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>

@php
    $fields = function ($r = null) {
        $v = fn ($k) => e(old($k, $r->$k ?? ''));
        return '<div class="mb-3"><label class="form-label">Code (optional)</label><input class="form-control" name="code" value="'.$v('code').'"></div>'
             . '<div class="mb-3"><label class="form-label">Name</label><input class="form-control" name="name" value="'.$v('name').'" required></div>'
             . '<div class="row"><div class="col-md-6 mb-3"><label class="form-label">Phone</label><input class="form-control" name="phone" value="'.$v('phone').'"></div>'
             . '<div class="col-md-6 mb-3"><label class="form-label">Email</label><input class="form-control" name="email" value="'.$v('email').'"></div></div>'
             . '<div class="mb-1"><label class="form-label">Address</label><input class="form-control" name="address" value="'.$v('address').'"></div>';
    };
@endphp

<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('debtors.store') }}" class="modal-content">
    @csrf
    <div class="modal-header"><h2 class="modal-title h5">Add debtor</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">{!! $fields() !!}</div>
    <div class="modal-footer"><button class="btn btn-primary">Save</button></div>
</form></div></div>

@foreach ($rows as $r)
<div class="modal fade" id="edit{{ $r->id }}" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('debtors.update', $r) }}" class="modal-content">
    @csrf @method('PUT')
    <div class="modal-header"><h2 class="modal-title h5">Edit debtor</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">{!! $fields($r) !!}
        <div class="form-check mt-3"><input type="checkbox" class="form-check-input" id="da{{ $r->id }}" name="is_active" value="1" @checked($r->is_active)><label class="form-check-label" for="da{{ $r->id }}">Active</label></div>
    </div>
    <div class="modal-footer"><button class="btn btn-primary">Save changes</button></div>
</form></div></div>
@endforeach
@endsection
