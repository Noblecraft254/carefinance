@extends('layouts.app')
@section('title', 'Insurance companies')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Insurance companies</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">Add insurance company</button>
</div>

<form method="GET" class="mb-3" style="max-width:420px">
    <div class="input-group">
        <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search by code or name" aria-label="Search insurance companies">
        <button class="btn btn-outline-secondary">Search</button>
    </div>
</form>

<div class="card">
<table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Code</th><th>Name</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr>
            <td>{{ $r->icode }}</td><td>{{ $r->iname }}</td>
            <td>{{ $r->status ? 'Active' : 'Inactive' }}</td>
            <td class="text-end"><button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#edit{{ $r->id }}">Edit</button></td>
        </tr>
    @empty
        <tr><td colspan="4" class="text-muted p-4">No insurance companies found.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-3">{{ $rows->links() }}</div>

<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('insurances.store') }}" class="modal-content">
    @csrf
    <div class="modal-header"><h2 class="modal-title h5">Add insurance company</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label">Code</label><input class="form-control" name="icode" value="{{ old('icode') }}"></div>
        <div class="mb-3"><label class="form-label">Name</label><input class="form-control" name="iname" value="{{ old('iname') }}" required></div>
    </div>
    <div class="modal-footer"><button class="btn btn-primary">Save</button></div>
</form></div></div>

@foreach ($rows as $r)
<div class="modal fade" id="edit{{ $r->id }}" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('insurances.update', $r->id) }}" class="modal-content">
    @csrf @method('PUT')
    <div class="modal-header"><h2 class="modal-title h5">Edit insurance company</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label">Code</label><input class="form-control" name="icode" value="{{ $r->icode }}"></div>
        <div class="mb-3"><label class="form-label">Name</label><input class="form-control" name="iname" value="{{ $r->iname }}" required></div>
        <div class="form-check"><input type="checkbox" class="form-check-input" id="st{{ $r->id }}" name="status" value="1" @checked($r->status)><label class="form-check-label" for="st{{ $r->id }}">Active</label></div>
    </div>
    <div class="modal-footer"><button class="btn btn-primary">Save changes</button></div>
</form></div></div>
@endforeach
@endsection
