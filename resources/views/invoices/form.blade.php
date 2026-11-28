@extends('layouts.app')
@section('title','Capture Invoice')
@section('content')
<h4>Capture Creditor's Invoice</h4>
<form method="post" action="{{ route('invoices.store') }}" class="card card-body col-lg-8">@csrf
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Supplier</label><select name="supplier_id" class="form-select" required><option value="">Select…</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-md-6"><label class="form-label">Supplier invoice no.</label><input name="invoice_no" class="form-control" value="{{ old('invoice_no') }}" required></div>
    <div class="col-md-4"><label class="form-label">Invoice date</label><input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date',now()->toDateString()) }}" required></div>
    <div class="col-md-4"><label class="form-label">Due date <small class="text-muted">(blank = supplier terms)</small></label><input type="date" name="due_date" class="form-control" value="{{ old('due_date') }}"></div>
    <div class="col-md-4"><label class="form-label">Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required></div>
    <div class="col-md-6"><label class="form-label">Expense / asset account</label><select name="account_id" class="form-select" required><option value="">Select…</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(old('account_id')==$a->id)>{{ $a->code }} – {{ $a->name }}</option>@endforeach</select></div>
    <div class="col-md-6"><label class="form-label">Description</label><input name="description" class="form-control" value="{{ old('description') }}"></div>
  </div>
  <div class="mt-4"><button class="btn btn-primary">Save invoice</button> <a class="btn btn-link" href="{{ route('invoices.index') }}">Cancel</a></div>
</form>
@endsection
