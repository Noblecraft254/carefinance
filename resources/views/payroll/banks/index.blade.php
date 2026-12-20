@extends('layouts.app')
@section('title', 'Banks')
@section('content')
<h1 class="h4 mb-1">Payroll settings</h1>
<p class="text-muted">Banks staff are paid through. The bank code and branch codes you keep here fill the drop-downs on the employee form and appear on the bank paying report.</p>
@include('payroll._tabs')
<form method="POST" action="{{ route('payroll.banks.store') }}" class="card p-3 mb-3" style="max-width:620px">@csrf
    <div class="row g-2 align-items-end">
        <div class="col-3"><label class="form-label" for="bcode">Bank code</label><input id="bcode" name="code" class="form-control" required maxlength="10" placeholder="01"></div>
        <div class="col-6"><label class="form-label" for="bname">Bank name</label><input id="bname" name="name" class="form-control" required maxlength="120"></div>
        <div class="col-3"><button class="btn btn-primary w-100">Add</button></div>
    </div>
</form>
<div class="card" style="max-width:860px"><table class="table table-sm align-middle mb-0">
    <thead><tr><th style="width:90px">Code</th><th>Bank</th><th class="num">Branches</th><th class="num">Staff</th><th>Active</th><th></th></tr></thead><tbody>
    @forelse ($rows as $b)
        <tr><form method="POST" action="{{ route('payroll.banks.update', $b) }}" id="b{{ $b->id }}">@csrf @method('PUT')</form>
            <td><input form="b{{ $b->id }}" name="code" value="{{ $b->code }}" class="form-control form-control-sm" aria-label="Code"></td>
            <td><input form="b{{ $b->id }}" name="name" value="{{ $b->name }}" class="form-control form-control-sm" aria-label="Bank name"></td>
            <td class="num"><a href="{{ route('payroll.banks.show', $b) }}">{{ $b->branches_count }} &rsaquo;</a></td>
            <td class="num">{{ $staff[$b->code] ?? 0 }}</td>
            <td><input form="b{{ $b->id }}" type="checkbox" name="is_active" value="1" @checked($b->is_active) aria-label="Active"></td>
            <td class="text-end text-nowrap"><button form="b{{ $b->id }}" class="btn btn-sm btn-outline-primary">Save</button>
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('payroll.banks.show', $b) }}">Branches</a>
                <form method="POST" action="{{ route('payroll.banks.destroy', $b) }}" class="d-inline" onsubmit="return confirm('Delete {{ e($b->name) }} and its branches?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
    @empty <tr><td colspan="6" class="text-center text-muted py-3">No banks yet.</td></tr> @endforelse
</tbody></table></div>
@endsection
