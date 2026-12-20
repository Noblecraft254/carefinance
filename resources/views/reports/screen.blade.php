@extends('layouts.app')
@section('title', $title)
@section('content')
<h1 class="h4 mb-3">{{ $title }}</h1>

<form method="GET" class="card p-3 mb-3" data-report-form data-title="{{ $title }}">
    <div class="row g-2 align-items-end">
        @include($formView, $formData)
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <button class="btn btn-primary" name="run" value="1">Show</button>
        <button class="btn btn-outline-secondary" name="print" value="1">Print</button>
        <button class="btn btn-outline-secondary" name="export" value="1">Export to Excel</button>
    </div>
</form>

@if ($report)
<div class="card">
    <div class="p-3 border-bottom"><strong>{{ $report['title'] }}</strong> <span class="text-muted">{{ $report['subtitle'] ?? '' }}</span></div>
    <div class="table-responsive">@include('reports._table', ['report' => $report])</div>
</div>
@endif
@endsection
