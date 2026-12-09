@extends('layouts.app')
@section('title', $e['title'])
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ $e['title'] }}</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">Add {{ strtolower(\Illuminate\Support\Str::singular($e['title'])) }}</button>
</div>

<div class="card">
<table class="table table-hover mb-0 align-middle">
    <thead><tr>
        @foreach ($e['fields'] as $f) <th>{{ $f[0] }}</th> @endforeach
        <th>Status</th><th></th>
    </tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr>
            @foreach ($e['fields'] as $name => $f)
                <td>
                    @if ($f[1] === 'account') {{ optional($accounts->firstWhere('id', $r->$name))->name }}
                    @elseif ($f[1] === 'select') {{ $f[2][$r->$name] ?? $r->$name }}
                    @else {{ $r->$name }} @endif
                </td>
            @endforeach
            <td>{{ $r->is_active ? 'Active' : 'Inactive' }}</td>
            <td class="text-end"><button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#edit{{ $r->id }}">Edit</button></td>
        </tr>
    @empty
        <tr><td colspan="{{ count($e['fields']) + 2 }}" class="text-muted p-4">Nothing here yet. Add the first one to get started.</td></tr>
    @endforelse
    </tbody>
</table>
</div>

@php
    $form = function ($row = null) use ($e, $accounts) {
        foreach ($e['fields'] as $name => $f) {
            $val = old($name, $row->$name ?? '');
            echo '<div class="mb-3"><label class="form-label">'.e($f[0]).'</label>';
            if ($f[1] === 'select') {
                echo '<select class="form-select" name="'.$name.'">';
                foreach ($f[2] as $k => $label) echo '<option value="'.$k.'"'.($val == $k ? ' selected' : '').'>'.e($label).'</option>';
                echo '</select>';
            } elseif ($f[1] === 'account') {
                echo '<select class="form-select" name="'.$name.'"><option value="">Choose account</option>';
                foreach ($accounts as $a) echo '<option value="'.$a->id.'"'.($val == $a->id ? ' selected' : '').'>'.e($a->code.' - '.$a->name).'</option>';
                echo '</select>';
            } else {
                echo '<input class="form-control" name="'.$name.'" value="'.e($val).'">';
            }
            echo '</div>';
        }
    };
@endphp

<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('lookups.store', $slug) }}" class="modal-content">
    @csrf
    <div class="modal-header"><h2 class="modal-title h5">Add {{ strtolower(\Illuminate\Support\Str::singular($e['title'])) }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">{!! $form() !!}</div>
    <div class="modal-footer"><button class="btn btn-primary">Save</button></div>
</form></div></div>

@foreach ($rows as $r)
<div class="modal fade" id="edit{{ $r->id }}" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('lookups.update', [$slug, $r->id]) }}" class="modal-content">
    @csrf @method('PUT')
    <div class="modal-header"><h2 class="modal-title h5">Edit {{ strtolower(\Illuminate\Support\Str::singular($e['title'])) }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
        {!! $form($r) !!}
        <div class="form-check"><input type="checkbox" class="form-check-input" id="act{{ $r->id }}" name="is_active" value="1" @checked($r->is_active)><label class="form-check-label" for="act{{ $r->id }}">Active</label></div>
    </div>
    <div class="modal-footer"><button class="btn btn-primary">Save changes</button></div>
</form></div></div>
@endforeach
@endsection
