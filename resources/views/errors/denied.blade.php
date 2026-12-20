@extends('layouts.app')
@section('title', 'Access denied')
@section('content')
<h1 class="h4 mb-3">Access denied</h1>
<div class="alert alert-danger">{{ $message }}</div>
<a class="btn btn-outline-secondary" href="javascript:history.back()">Go back</a>
@endsection
