@php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $p->no_pemakaian }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        h2, h3 { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { border: 1px solid #000; padding: 4px 6px; }
        .grid th { background: #eee; }
        .right { text-align: right; }
        .ttd td { text-align: center; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div style="text-align: center; margin-bottom: 10px;">
        <h2>{{ $header->satu ?? '' }}</h2>
        <div>{{ $header->dua ?? '' }} {{ $header->tiga ?? '' }}</div>
        <hr>
        <h3>BUKTI PEMAKAIAN BHP / ALKES</h3>
    </div>
    <table style="margin-bottom: 10px;">
        <tr><td style="width: 50%;">No: <b>{{ $p->no_pemakaian }}</b></td><td>Waktu: {{ $p->tgl_pemakaian->format('d-m-Y H:i') }}</td></tr>
        <tr><td>Ruangan: <b>{{ $p->lokasi->nm_lokasi }}</b></td><td>Tindakan: {{ $p->nm_tindakan ?: '-' }}</td></tr>
        <tr><td>Pasien: {{ $p->nm_pasien ?: '-' }} {{ $p->no_rm ? '/ RM ' . $p->no_rm : '' }}</td><td>Status: {{ ucfirst($p->status) }}</td></tr>
    </table>
    <table class="grid">
        <thead>
            <tr><th>No</th><th>Nama Barang</th><th>No Batch</th><th>ED</th><th class="right">Qty</th><th>Satuan</th><th class="right">HPP</th><th class="right">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($p->detail as $i => $d)
                <tr>
                    <td>{{ $i + 1 }}</td><td>{{ $d->nm_barang }}</td><td>{{ $d->no_batch }}</td>
                    <td>{{ $d->exp_date ? $d->exp_date->format('d-m-Y') : '-' }}</td>
                    <td class="right">{{ $fmt($d->qty) }}</td><td>{{ $d->satuan }}</td>
                    <td class="right">{{ number_format($d->hpp, 0, ',', '.') }}</td>
                    <td class="right">{{ number_format($d->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr><td colspan="7" class="right"><b>Total</b></td><td class="right"><b>{{ number_format($p->total_hpp, 0, ',', '.') }}</b></td></tr>
        </tbody>
    </table>
    <table class="ttd" style="margin-top: 30px;">
        <tr><td>Petugas Ruangan,</td><td>Mengetahui (Apoteker),</td></tr>
        <tr><td style="height: 60px;"></td><td></td></tr>
        <tr><td>( {{ $p->petugas->nama_lengkap ?? '................' }} )</td><td>( {{ $header->empat ?? '................' }} )</td></tr>
    </table>
    <div class="no-print" style="margin-top: 20px;"><button onclick="window.print()">Cetak</button> <button onclick="window.close()">Tutup</button></div>
</body>
</html>
