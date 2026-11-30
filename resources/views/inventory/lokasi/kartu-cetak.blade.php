@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $jenisLabel = [
        'saldo_awal' => 'Saldo Awal',
        'sinkron' => 'Sinkron Pembelian/Penjualan',
        'distribusi_masuk' => 'Distribusi Masuk',
        'distribusi_keluar' => 'Distribusi Keluar',
        'penyesuaian' => 'Penyesuaian',
        'retur_pbf' => 'Retur ke PBF',
        'retur_pasien' => 'Retur dari Pasien',
        'bhp' => 'Pemakaian BHP',
        'bhp_batal' => 'Batal Pemakaian BHP',
        'resep' => 'Resep Pasien',
        'resep_batal' => 'Batal Penyiapan Resep',
    ];
    $saldo = $saldoAwal;
    $totMasuk = 0;
    $totKeluar = 0;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Stok {{ $barang->nm_barang }} - {{ $lokasi->kd_lokasi }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; margin: 15px; }
        h2, h3 { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { border: 1px solid #000; padding: 3px 5px; }
        .grid th { background: #eee; }
        .right { text-align: right; }
        .ttd td { text-align: center; }
        @page { size: A4 landscape; margin: 10mm; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div style="text-align: center; margin-bottom: 8px;">
        <h2>{{ $header->satu ?? '' }}</h2>
        <div>{{ $header->dua ?? '' }} {{ $header->tiga ?? '' }}</div>
        <hr>
        <h3>KARTU STOK</h3>
    </div>

    <table style="margin-bottom: 8px;">
        <tr>
            <td style="width: 15%;">Nama Barang</td><td>: <b>{{ $barang->nm_barang }}</b></td>
            <td style="width: 15%;">Lokasi</td><td>: <b>{{ $lokasi->kd_lokasi }} - {{ $lokasi->nm_lokasi }}</b></td>
        </tr>
        <tr>
            <td>Kode Barang</td><td>: {{ $barang->kd_barang }}</td>
            <td>Periode</td><td>: {{ \Carbon\Carbon::parse($dari)->format('d-m-Y') }} s/d {{ \Carbon\Carbon::parse($sampai)->format('d-m-Y') }}</td>
        </tr>
        <tr>
            <td>Satuan</td><td>: {{ $barang->sat_barang }}</td>
            <td>Dicetak</td><td>: {{ now()->format('d-m-Y H:i') }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Jenis</th>
                <th>Referensi</th>
                <th>No Batch</th>
                <th>ED</th>
                <th class="right">Masuk</th>
                <th class="right">Keluar</th>
                <th class="right">Saldo</th>
                <th>Petugas</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="8"><b>Saldo awal</b></td>
                <td class="right"><b>{{ $fmt($saldoAwal) }}</b></td>
                <td colspan="2"></td>
            </tr>
            @foreach ($mutasi as $i => $m)
                @php
                    $saldo += $m->qty_masuk - $m->qty_keluar;
                    $totMasuk += $m->qty_masuk;
                    $totKeluar += $m->qty_keluar;
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($m->tgl)->format('d-m-Y H:i') }}</td>
                    <td>{{ $jenisLabel[$m->jenis] ?? $m->jenis }}</td>
                    <td>{{ $m->ref ?? '-' }}</td>
                    <td>{{ $m->no_batch }}</td>
                    <td>{{ $m->exp_date ? \Carbon\Carbon::parse($m->exp_date)->format('d-m-Y') : '-' }}</td>
                    <td class="right">{{ $m->qty_masuk > 0 ? $fmt($m->qty_masuk) : '' }}</td>
                    <td class="right">{{ $m->qty_keluar > 0 ? $fmt($m->qty_keluar) : '' }}</td>
                    <td class="right">{{ $fmt($saldo) }}</td>
                    <td>{{ $m->nama_lengkap ?? 'Sistem' }}</td>
                    <td>{{ $m->keterangan }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="6" class="right"><b>Jumlah</b></td>
                <td class="right"><b>{{ $fmt($totMasuk) }}</b></td>
                <td class="right"><b>{{ $fmt($totKeluar) }}</b></td>
                <td class="right"><b>{{ $fmt($saldo) }}</b></td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>

    <table class="ttd" style="margin-top: 25px;">
        <tr>
            <td style="width: 70%;"></td>
            <td>{{ $header->tigabelas ?? '' }}, {{ now()->format('d-m-Y') }}<br>Apoteker,</td>
        </tr>
        <tr><td></td><td style="height: 55px;"></td></tr>
        <tr><td></td><td>( {{ $header->empat ?? '................' }} )</td></tr>
    </table>

    <div class="no-print" style="margin-top: 15px;">
        <button onclick="window.print()">Cetak</button>
        <button onclick="window.close()">Tutup</button>
    </div>
</body>
</html>
