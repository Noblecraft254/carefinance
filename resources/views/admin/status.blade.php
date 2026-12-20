@extends('layouts.app')
@section('title', 'System status')
@section('content')
@php
    $dur = function (?int $s) { if ($s === null) return 'Not available'; $d = intdiv($s, 86400); $h = intdiv($s % 86400, 3600); $m = intdiv($s % 3600, 60); return ($d ? "$d d " : '')."$h h $m m"; };
    $gb = fn ($b) => $b ? number_format($b / 1073741824, 1).' GB' : 'n/a';
@endphp
<h1 class="h4 mb-3">System status</h1>
<div class="card" style="max-width:640px"><table class="table mb-0">
    <tr><th style="width:45%">Server uptime</th><td>{{ $dur($uptime) }}</td></tr>
    <tr><th>Database uptime</th><td>{{ $dur($dbUp) }} @if ($dbVersion)<span class="text-muted small">({{ $dbVersion }})</span>@endif</td></tr>
    <tr><th>Server load (1 / 5 / 15 min)</th><td>{{ $load ? implode(' / ', array_map(fn ($x) => number_format($x, 2), $load)) : 'n/a' }}</td></tr>
    <tr><th>Disk free</th><td>{{ $gb($disk['free']) }} of {{ $gb($disk['total']) }}</td></tr>
    <tr><th>Server time</th><td>{{ now()->format('d M Y H:i:s') }} ({{ config('app.timezone') }})</td></tr>
    <tr><th>PHP / Laravel</th><td>{{ PHP_VERSION }} / {{ app()->version() }}</td></tr>
    <tr><th>Monitoring since</th><td>{{ $started }}</td></tr>
</table></div>
@endsection
