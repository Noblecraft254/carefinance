<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Hospital Accounts')</title>
    @if (config('hospital.favicon'))<link rel="icon" href="{{ asset(config('hospital.favicon')) }}">@endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body{background:#f4f6f7;font-family:system-ui,sans-serif} .box{max-width:420px;margin:8vh auto}.btn-primary{background:#1f6f8b;border-color:#1f6f8b}</style>
</head>
<body>
<div class="box px-3">
    <div class="text-center mb-3">@if (config('hospital.logo'))<img src="{{ asset(config('hospital.logo')) }}" alt="" style="height:40px" class="mb-2 d-block mx-auto">@endif<strong>{{ config('hospital.name') }}</strong></div>
    <div class="card p-4">
        @if (session('status')) <div class="alert alert-success py-2">{{ session('status') }}</div> @endif
        @yield('content')
    </div>
</div>
</body>
</html>
