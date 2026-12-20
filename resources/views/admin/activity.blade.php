@extends('layouts.app')
@section('title', 'Sign-in history')
@section('content')
<h1 class="h4 mb-3">Sign-in history</h1>
<form method="GET" class="card p-3 mb-3"><div class="row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label" for="u">User</label><select id="u" name="user_id" class="form-select"><option value="">All users</option>
        @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label" for="e">Event</label><select id="e" name="event" class="form-select"><option value="">All</option>
        @foreach (\App\Models\LoginLog::EVENTS as $k => $l)<option value="{{ $k }}" @selected(request('event') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label" for="f">From</label><input id="f" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-md-2"><label class="form-label" for="t">To</label><input id="t" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-md-3"><button class="btn btn-primary">Filter</button> <a class="btn btn-link" href="{{ route('admin.users') }}">Users</a></div>
</div></form>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>When</th><th>User</th><th>Event</th><th>IP address</th><th>Browser</th><th>Note</th></tr></thead><tbody>
    @forelse ($rows as $r)
        <tr><td class="text-nowrap">{{ $r->created_at->format('d M Y H:i:s') }}</td><td>{{ $r->email ?: '-' }}</td><td>{{ \App\Models\LoginLog::EVENTS[$r->event] ?? $r->event }}</td>
            <td>{{ $r->ip }}</td><td class="small text-muted">{{ \Illuminate\Support\Str::limit($r->user_agent, 60) }}</td><td class="small">{{ $r->note }}</td></tr>
    @empty
        <tr><td colspan="6" class="text-center text-muted py-3">No activity recorded yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
