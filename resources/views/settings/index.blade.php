@extends('layouts.app')
@section('title', 'Control accounts')
@section('content')
<h1 class="h4 mb-1">Control accounts</h1>
<p class="text-muted">Modules read these accounts every time they post. Change a mapping here and new postings follow it.</p>

<form method="POST" action="{{ route('settings.update') }}" class="card p-3" style="max-width:760px">
    @csrf
    @foreach ($settings as $s)
        <div class="row align-items-center mb-3">
            <label class="col-md-5 col-form-label" for="s-{{ $s->key }}">{{ $s->label }}</label>
            <div class="col-md-7">
                <select class="form-select" id="s-{{ $s->key }}" name="accounts[{{ $s->key }}]">
                    <option value="">Not set</option>
                    @foreach ($accounts as $a)
                        <option value="{{ $a->id }}" @selected($s->account_id == $a->id)>{{ $a->code }} - {{ $a->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    @endforeach
    <div><button class="btn btn-primary">Save control accounts</button></div>
</form>
@endsection
