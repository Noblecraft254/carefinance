@extends('layouts.app')
@section('title','Supplier')
@section('content')
<h4>{{ $supplier->exists ? 'Edit' : 'New' }} Supplier</h4>
<form method="post" class="card card-body" action="{{ $supplier->exists ? route('suppliers.update',$supplier) : route('suppliers.store') }}">
  @csrf @if($supplier->exists) @method('PUT') @endif
  @include('suppliers._fields')
  <div class="mt-4"><button class="btn btn-primary">Save</button> <a class="btn btn-link" href="{{ route('suppliers.index') }}">Cancel</a></div>
</form>
@endsection
