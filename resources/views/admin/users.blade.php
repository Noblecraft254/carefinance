@extends('layouts.app')
@section('title', 'Users and activity')
@section('content')
<div class="d-flex justify-content-between align-items-end mb-3">
    <div><h1 class="h4 mb-0">Users</h1><div class="text-muted small">{{ $online }} online now (seen in the last {{ $minutes }} minutes). Times are {{ config('app.timezone') }}.</div></div>
    <div><a class="btn btn-outline-secondary btn-sm" href="{{ route('roles.index') }}">Roles and permissions</a> <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.activity') }}">Sign-in history</a></div>
</div>
<div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last sign-in</th><th>IP address</th><th>Last seen</th><th></th></tr></thead>
    <tbody>
    @foreach ($users as $u)
        @php
            $seen = $u->last_seen_at ? \Illuminate\Support\Carbon::parse($u->last_seen_at) : null;
            $login = $u->last_login_at ? \Illuminate\Support\Carbon::parse($u->last_login_at) : null;
            $on = $seen && $seen->gt(now()->subMinutes($minutes));
        @endphp
        <tr>
            <td>{{ $u->name }}</td><td>{{ $u->email }}</td>
            <td><form method="POST" action="{{ route('admin.users.role', $u) }}" class="d-flex gap-1">@csrf
                <select name="role_id" class="form-select form-select-sm" style="min-width:130px" aria-label="Role of {{ $u->name }}">
                    @unless ($u->role_id)<option value="">No role</option>@endunless
                    @foreach ($roles as $ro)<option value="{{ $ro->id }}" @selected($u->role_id == $ro->id)>{{ $ro->name }}</option>@endforeach</select>
                <button class="btn btn-sm btn-outline-secondary">Save</button></form></td>
            <td>@if ($on)<span class="badge text-bg-success">Online</span>@else<span class="badge text-bg-secondary">Offline</span>@endif</td>
            <td>{{ $login ? $login->format('d M Y H:i') : 'Never' }}</td>
            <td>{{ $u->last_login_ip ?: '-' }}</td>
            <td>{{ $seen ? $seen->diffForHumans() : '-' }}</td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.activity', ['user_id' => $u->id]) }}">History</a>
                <form method="POST" action="{{ route('admin.users.reset', $u) }}" class="d-inline" onsubmit="return confirm('Create a password reset link for {{ e($u->name) }}?')">@csrf<button class="btn btn-sm btn-outline-primary">Reset link</button></form>
            </td>
        </tr>
    @endforeach
    </tbody></table></div></div>
<p class="text-muted small mt-2">"Reset link" creates a one-time link you can copy and give to the user. It works even when email is not configured.</p>
@endsection
