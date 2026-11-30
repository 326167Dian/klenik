@php
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Harga {{ $p->nm_penjamin }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10.5px; margin: 15px; }
        h2, h3 { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { border: 1px solid #000; padding: 2px 4px; }
        .grid th { background: #eee; }
        .right { text-align: right; }
        @page { size: A4 portrait; margin: 10mm; }
        @media print { .no-print { display: none; } thead { display: table-header-group; } }
    </style>
</head>
<body onload="window.print()">
    <div style="text-align: center; margin-bottom: 8px;">
        <h2>{{ $header->satu ?? '' }}</h2>
        <div>{{ $header->dua ?? '' }} {{ $header->tiga ?? '' }}</div>
        <hr>
        <h3>DAFTAR HARGA OBAT &mdash; {{ strtoupper($p->nm_penjamin) }}</h3>
        <div>
            {{ \App\Models\Penjamin::DASAR[$p->dasar_harga] }} {{ $p->margin_persen >= 0 ? '+' : '' }}{{ $p->margin_persen }}%
            &middot; Ditanggung {{ $p->ditanggung_persen }}%
            @if ($p->no_kontrak) &middot; Kontrak {{ $p->no_kontrak }} @endif
            &middot; {{ $semua ? 'Semua barang' : 'Barang yang tersedia' }} &middot; Dicetak {{ now()->format('d-m-Y H:i') }}
        </div>
    </div>

    <table class="grid">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th>Satuan</th>
                <th class="right">Harga</th>
                <th class="right">Ditanggung</th>
                <th class="right">Bayar Pasien</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($daftar as $i => $row)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $row['b']->kd_barang }}</td>
                    <td>{{ $row['b']->nm_barang }}</td>
                    <td>{{ $row['b']->sat_barang }}</td>
                    <td class="right">{{ $rp($row['h']['harga']) }}</td>
                    <td class="right">{{ $rp($row['h']['ditanggung']) }}</td>
                    <td class="right">{{ $rp($row['h']['dibayar_pasien']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="no-print" style="margin-top: 15px;">
        <a href="?semua={{ $semua ? '0' : '1' }}">{{ $semua ? 'Hanya barang yang ada stok' : 'Tampilkan semua barang' }}</a>
        &nbsp; <button onclick="window.print()">Cetak</button>
        <button onclick="window.close()">Tutup</button>
    </div>
</body>
</html>
