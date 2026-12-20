@extends('layouts.app')
@section('title', $bank->name.' branches')
@section('content')
<div class="mb-2"><a href="{{ route('payroll.banks.index') }}">Banks</a> / {{ $bank->name }} ({{ $bank->code }})</div>
<h1 class="h4 mb-3">{{ $bank->name }} branches</h1>
<form method="POST" action="{{ route('payroll.banks.branches.store', $bank) }}" class="card p-3 mb-3" style="max-width:620px">@csrf
    <div class="row g-2 align-items-end">
        <div class="col-3"><label class="form-label" for="brcode">Branch code</label><input id="brcode" name="code" value="{{ old('code') }}" class="form-control" required maxlength="10" placeholder="003"></div>
        <div class="col-6"><label class="form-label" for="brname">Branch name</label><input id="brname" name="name" value="{{ old('name') }}" class="form-control" maxlength="120"></div>
        <div class="col-3"><button class="btn btn-primary w-100">Add</button></div>
    </div>
</form>
<div class="card" style="max-width:760px"><table class="table table-sm align-middle mb-0">
    <thead><tr><th style="width:110px">Code</th><th>Branch name</th><th class="num">Staff</th><th>Active</th><th></th></tr></thead><tbody>
    @forelse ($branches as $br)
        <tr><form method="POST" action="{{ route('payroll.banks.branches.update', [$bank, $br]) }}" id="r{{ $br->id }}">@csrf @method('PUT')</form>
            <td><input form="r{{ $br->id }}" name="code" value="{{ $br->code }}" class="form-control form-control-sm" aria-label="Code"></td>
            <td><input form="r{{ $br->id }}" name="name" value="{{ $br->name }}" class="form-control form-control-sm" aria-label="Branch name"></td>
            <td class="num">{{ $staff[$br->code] ?? 0 }}</td>
            <td><input form="r{{ $br->id }}" type="checkbox" name="is_active" value="1" @checked($br->is_active) aria-label="Active"></td>
            <td class="text-end text-nowrap"><button form="r{{ $br->id }}" class="btn btn-sm btn-outline-primary">Save</button>
                <form method="POST" action="{{ route('payroll.banks.branches.destroy', [$bank, $br]) }}" class="d-inline" onsubmit="return confirm('Delete branch {{ e($br->code) }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
    @empty <tr><td colspan="5" class="text-center text-muted py-3">No branches yet.</td></tr> @endforelse
</tbody></table></div>
@endsection
