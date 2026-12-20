@extends('layouts.app')
@section('title', 'Departments')
@section('content')
<h1 class="h4 mb-1">Payroll settings</h1>
<p class="text-muted">Departments group staff on payroll schedules and reports. They are separate from petty cash cost centres and do not post to the GL.</p>
@include('payroll._tabs')
<form method="POST" action="{{ route('payroll.departments.store') }}" class="card p-3 mb-3" style="max-width:520px">@csrf
    <div class="row g-2 align-items-end"><div class="col-8"><label class="form-label" for="dn">New department</label><input id="dn" name="name" class="form-control" required maxlength="120"></div><div class="col-4"><button class="btn btn-primary w-100">Add</button></div></div>
</form>
<div class="card" style="max-width:720px"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>Name</th><th class="num">Staff</th><th>Active</th><th></th></tr></thead><tbody>
    @forelse ($rows as $d)
        <tr><form method="POST" action="{{ route('payroll.departments.update', $d) }}" id="d{{ $d->id }}">@csrf @method('PUT')</form>
            <td><input form="d{{ $d->id }}" name="name" value="{{ $d->name }}" class="form-control form-control-sm" aria-label="Name"></td>
            <td class="num">{{ $d->employees_count }}</td>
            <td><input form="d{{ $d->id }}" type="checkbox" name="is_active" value="1" @checked($d->is_active) aria-label="Active"></td>
            <td class="text-end text-nowrap"><button form="d{{ $d->id }}" class="btn btn-sm btn-outline-primary">Save</button>
                <form method="POST" action="{{ route('payroll.departments.destroy', $d) }}" class="d-inline" onsubmit="return confirm('Delete {{ e($d->name) }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
    @empty <tr><td colspan="4" class="text-center text-muted py-3">No departments yet. They are created automatically when you import staff.</td></tr> @endforelse
</tbody></table></div>
@endsection
