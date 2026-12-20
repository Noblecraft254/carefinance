@extends('layouts.guest')
@section('title', 'Choose a new password')
@section('content')
<h1 class="h5">Choose a new password</h1>
<form method="POST" action="{{ route('hospital.reset.save') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label" for="pw">New password (at least 8 characters)</label>
        <input id="pw" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label" for="pw2">Confirm new password</label>
        <input id="pw2" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
    <button class="btn btn-primary w-100">Change password</button>
</form>
@endsection
