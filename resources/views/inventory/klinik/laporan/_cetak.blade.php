<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('header')</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; margin: 16px; }
        h2, h3, h4 { margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; }
        th { background: #eee; }
        .text-end { text-align: right; }
        .no-print, form, .btn { display: none !important; }
        .card { margin-bottom: 8px; } .row { display: flex; flex-wrap: wrap; gap: 8px; } .row > div { flex: 1 1 30%; }
        .badge { border: 1px solid #999; padding: 1px 4px; margin-right: 4px; display: inline-block; }
        .table-responsive { overflow: visible; }
    </style>
</head>
<body onload="window.print()">
    <div style="text-align:center;margin-bottom:8px;">
        <h2>{{ $header->satu ?? '' }}</h2>
        <div>{{ $header->dua ?? '' }} {{ $header->tiga ?? '' }}</div>
        <hr>
        <h3>@yield('header')</h3>
        <div>Periode {{ \Carbon\Carbon::parse($awal)->format('d-m-Y') }} s/d {{ \Carbon\Carbon::parse($akhir)->format('d-m-Y') }}</div>
    </div>
    @yield('content')
    <div style="margin-top:10px;font-size:10px;">Dicetak {{ now()->format('d-m-Y H:i') }}</div>
</body>
</html>
