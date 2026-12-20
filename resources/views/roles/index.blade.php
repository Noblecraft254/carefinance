@extends('layouts.app')
@section('title', 'Roles and permissions')
@section('content')
<h1 class="h4 mb-1">Roles and permissions</h1>
<p class="text-muted">Each role has a 1 or 0 for every menu item. With 0 the item is hidden and the page is blocked even if someone types its address.</p>
<div class="card mb-3"><table class="table align-middle mb-0">
    <thead><tr><th>Role</th><th>Description</th><th class="num">Users</th><th>Menu items allowed</th><th></th></tr></thead><tbody>
    @foreach ($roles as $role)
        @php $map = $role->permissionMap(); $on = $role->is_admin ? count($map) : count(array_filter($map)); @endphp
        <tr><td class="fw-semibold">{{ $role->name }} @if ($role->is_system)<span class="badge text-bg-light border">predefined</span>@endif</td>
            <td class="small text-muted">{{ $role->description }}</td><td class="num">{{ $role->userCount() }}</td>
            <td>{{ $role->is_admin ? 'All' : $on.' of '.count($map) }}</td>
            <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('roles.edit', $role) }}">{{ $role->is_admin ? 'View' : 'Edit' }}</a>
                @if (! $role->is_system)<form method="POST" action="{{ route('roles.destroy', $role) }}" class="d-inline" onsubmit="return confirm('Delete role {{ e($role->name) }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>@endif</td></tr>
    @endforeach
</tbody></table></div>
<form method="POST" action="{{ route('roles.store') }}" class="card p-3" style="max-width:640px">@csrf
    <div class="fw-semibold mb-2">Add a role</div>
    <div class="row g-2"><div class="col-md-4"><input name="name" class="form-control" placeholder="Name" required maxlength="60" aria-label="Role name"></div>
    <div class="col-md-6"><input name="description" class="form-control" placeholder="Description (optional)" maxlength="255" aria-label="Description"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Add</button></div></div>
</form>
@endsection
