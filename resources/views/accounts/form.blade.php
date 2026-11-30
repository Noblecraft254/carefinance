@extends('layouts.app')
@section('title','Account')
@section('content')
<h4>{{ $account->exists ? 'Edit' : 'New' }} Account</h4>
<form method="post" class="card card-body col-lg-6" action="{{ $account->exists ? route('accounts.update',$account) : route('accounts.store') }}">
  @csrf @if($account->exists) @method('PUT') @endif
  <div class="mb-3"><label class="form-label">Code</label><input name="code" class="form-control" value="{{ old('code',$account->code) }}" required></div>
  <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name',$account->name) }}" required></div>
  <div class="mb-3"><label class="form-label">Type</label><select name="type" class="form-select" required>
    @foreach(['asset','liability','equity','income','expense'] as $t)<option value="{{ $t }}" @selected(old('type',$account->type)==$t)>{{ ucfirst($t) }}</option>@endforeach</select></div>
  <div class="form-check mb-3"><input type="checkbox" class="form-check-input" name="is_active" value="1" id="a" @checked(old('is_active',$account->is_active))><label class="form-check-label" for="a">Active</label></div>
  <div class="form-check mb-3"><input type="checkbox" class="form-check-input" name="is_cash" value="1" id="c" @checked(old('is_cash',$account->is_cash))><label class="form-check-label" for="c">Cash / bank account</label></div>
  <div><button class="btn btn-primary">Save</button> <a class="btn btn-link" href="{{ route('accounts.index') }}">Cancel</a></div>
</form>
@endsection
