@extends('layouts.guest')
@section('title', 'Forgot password')
@section('content')
<h1 class="h5">Forgot your password?</h1>
<p class="text-muted small">Enter your email address and we will send you a link to choose a new one.</p>
<form method="POST" action="{{ route('hospital.forgot.send') }}">
    @csrf
    <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <button class="btn btn-primary w-100">Email me a reset link</button>
</form>
<div class="text-center mt-3 small"><a href="{{ Route::has('login') ? route('login') : url('/') }}">Back to sign in</a></div>
@endsection
