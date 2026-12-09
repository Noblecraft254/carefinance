@extends('layouts.print')
@section('title', $report['title'])
@section('content')
<h1>{{ config('hospital.name') }}</h1>
<h2>{{ $report['title'] }}</h2>
<p class="muted">{{ $report['subtitle'] ?? '' }}</p>
@include('reports._table', ['report' => $report])
<p class="muted small">Printed {{ now()->format('d M Y H:i') }}@auth by {{ auth()->user()->name ?? '' }}@endauth</p>
@endsection
