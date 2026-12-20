@extends('layouts.app')
@section('title', $role->name.' permissions')
@section('content')
<div class="mb-2"><a href="{{ route('roles.index') }}">Roles</a> / {{ $role->name }}</div>
<h1 class="h4 mb-3">{{ $role->name }}</h1>
@if ($role->is_admin)
    <div class="alert alert-info">The Administrator role always has full access and cannot be restricted, so nobody can lock themselves out.</div>
@endif
<form method="POST" action="{{ route('roles.update', $role) }}">
    @csrf @method('PUT')
    @unless ($role->is_admin)
    <div class="card p-3 mb-3"><div class="row g-2">
        <div class="col-md-4"><label class="form-label" for="rn">Name</label><input id="rn" name="name" value="{{ old('name', $role->name) }}" class="form-control" @readonly($role->is_system) required></div>
        <div class="col-md-8"><label class="form-label" for="rd">Description</label><input id="rd" name="description" value="{{ old('description', $role->description) }}" class="form-control"></div>
    </div></div>
    @endunless
    <div class="row g-3">
    @foreach ($groups as $group => $items)
        <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center bg-white">
            <strong>{{ $group }}</strong>
            @unless ($role->is_admin)<label class="small text-muted mb-0"><input type="checkbox" class="form-check-input me-1" data-all="{{ \Illuminate\Support\Str::slug($group) }}">All</label>@endunless
        </div>
        <ul class="list-group list-group-flush">
        @foreach ($items as $it)
            <li class="list-group-item"><div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="p-{{ $it['key'] }}" name="perm[{{ $it['key'] }}]" value="1" data-grp="{{ \Illuminate\Support\Str::slug($group) }}"
                    @checked($role->is_admin || ($map[$it['key']] ?? false)) @disabled($role->is_admin)>
                <label class="form-check-label" for="p-{{ $it['key'] }}">{{ $it['label'] }}</label></div></li>
        @endforeach
        </ul></div></div>
    @endforeach
    </div>
    @unless ($role->is_admin)<div class="mt-3"><button class="btn btn-primary">Save permissions</button></div>@endunless
</form>
@push('scripts')
<script>
document.querySelectorAll('[data-all]').forEach(function (all) {
    var boxes = document.querySelectorAll('[data-grp="' + all.dataset.all + '"]');
    function sync() { all.checked = Array.prototype.every.call(boxes, function (b) { return b.checked; }); }
    all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); });
    boxes.forEach(function (b) { b.addEventListener('change', sync); });
    sync();
});
</script>
@endpush
@endsection
