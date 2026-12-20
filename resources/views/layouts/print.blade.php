<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; color:#111; margin:{{ request()->boolean('embed') ? '12px' : '24px' }}; font-size:12px; }
        h1 { font-size:18px; margin:0; } h2 { font-size:15px; margin:2px 0 4px; font-weight:600; }
        .muted { color:#555; } .small { font-size:11px; }
        table { width:100%; border-collapse:collapse; margin:10px 0; }
        th, td { padding:4px 6px; border-bottom:1px solid #ccc; text-align:left; vertical-align:top; }
        th { border-bottom:2px solid #333; }
        .num { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
        .section-row td { background:#eee; font-weight:600; }
        .total-row td { border-top:1px solid #333; }
        .toolbar { margin-bottom:12px; } .toolbar button { padding:6px 14px; }
        .sign { display:flex; gap:40px; margin-top:36px; } .sign div { flex:1; border-top:1px solid #333; padding-top:4px; }
        .box { border:1px solid #333; padding:8px 10px; margin:8px 0; }
        @media print { .toolbar { display:none; } body { margin:0; } }
    </style>
</head>
<body>
    @unless (request()->boolean('embed'))
        <div class="toolbar"><button onclick="window.print()">Print</button> <button onclick="window.close()">Close</button> <a href="{{ url('/hospital') }}">Back to the system</a></div>
    @endunless
    @yield('content')
    @unless (request()->boolean('embed'))
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endunless
</body>
</html>
