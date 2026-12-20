@extends('layouts.app')
@section('title', 'Change password')
@section('content')
<h1 class="h4 mb-3">Change my password</h1>
<form method="POST" action="{{ route('account.password.update') }}" class="card p-3" style="max-width:460px">
    @csrf
    <div class="mb-3"><label class="form-label" for="cp">Current password</label><input id="cp" type="password" name="current_password" class="form-control" required autocomplete="current-password"></div>
    <div class="mb-3"><label class="form-label" for="np">New password (at least 8 characters)</label><input id="np" type="password" name="password" class="form-control" required autocomplete="new-password"></div>
    <div class="mb-3"><label class="form-label" for="np2">Confirm new password</label><input id="np2" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
    <button class="btn btn-primary align-self-start">Change password</button>
</form>
@endsection
