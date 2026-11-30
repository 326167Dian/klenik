@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
    $nmLokasi = $idLokasi ? optional($lokasi->firstWhere('id_lokasi', (int) $idLokasi))->nm_lokasi : 'Semua ruangan';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Pemakaian BHP</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; margin: 15px; }
        h2, h3, h4 { margin: 0; }
        h4 { margin-top: 12px; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { border: 1px solid #000; padding: 3px 5px; }
        .grid th { background: #eee; }
        .right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div style="text-align: center;">
        <h2>{{ $header->satu ?? '' }}</h2>
        <div>{{ $header->dua ?? '' }} {{ $header->tiga ?? '' }}</div>
        <hr>
        <h3>REKAP PEMAKAIAN BHP / ALKES</h3>
        <div>Periode {{ \Carbon\Carbon::parse($dari)->format('d-m-Y') }} s/d {{ \Carbon\Carbon::parse($sampai)->format('d-m-Y') }} &middot; {{ $nmLokasi }}</div>
    </div>

    <h4>Per Ruangan</h4>
    <table class="grid">
        <tr><th>Ruangan</th><th class="right">Transaksi</th><th class="right">Nilai HPP</th></tr>
        @foreach ($perLokasi as $r)
            <tr><td>{{ $r->kd_lokasi }} {{ $r->nm_lokasi }}</td><td class="right">{{ $r->kali }}</td><td class="right">{{ $rp($r->nilai) }}</td></tr>
        @endforeach
        <tr><th colspan="2" class="right">Total</th><th class="right">{{ $rp($perLokasi->sum('nilai')) }}</th></tr>
    </table>

    <h4>Per Tindakan</h4>
    <table class="grid">
        <tr><th>Tindakan</th><th class="right">Kali</th><th class="right">Nilai HPP</th><th class="right">Rata-rata</th></tr>
        @foreach ($perTindakan as $r)
            <tr><td>{{ $r->tindakan }}</td><td class="right">{{ $r->kali }}</td><td class="right">{{ $rp($r->nilai) }}</td>
                <td class="right">{{ $rp($r->kali ? $r->nilai / $r->kali : 0) }}</td></tr>
        @endforeach
    </table>

    <h4>Per Barang</h4>
    <table class="grid">
        <tr><th>No</th><th>Barang</th><th class="right">Qty</th><th>Satuan</th><th class="right">Dipakai</th><th class="right">Nilai HPP</th></tr>
        @foreach ($perBarang as $i => $r)
            <tr><td>{{ $i + 1 }}</td><td>{{ $r->nm_barang }}</td><td class="right">{{ $fmt($r->qty) }}</td><td>{{ $r->satuan }}</td>
                <td class="right">{{ $r->kali }}x</td><td class="right">{{ $rp($r->nilai) }}</td></tr>
        @endforeach
    </table>

    <div class="no-print" style="margin-top: 15px;"><button onclick="window.print()">Cetak</button> <button onclick="window.close()">Tutup</button></div>
</body>
</html>
