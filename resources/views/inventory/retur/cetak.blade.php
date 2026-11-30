@php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $r->no_retur }}</title>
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
        <div>{{ $header->dua ?? '' }} {{ $header->tiga ?? '' }} {{ $header->enam ?? '' }}</div>
        <hr>
        <h3>{{ $r->jenis === 'pbf' ? 'NOTA RETUR PEMBELIAN' : 'NOTA RETUR PENJUALAN' }}</h3>
    </div>

    <table style="margin-bottom: 10px;">
        <tr>
            <td style="width: 50%;">No Retur: <b>{{ $r->no_retur }}</b></td>
            <td>Tanggal: {{ $r->tgl_retur->format('d-m-Y') }}</td>
        </tr>
        @if ($r->jenis === 'pbf')
            <tr>
                <td>Kepada: <b>{{ $r->nm_supplier }}</b><br>{{ $supplier->alamat_supplier ?? '' }}</td>
                <td>Faktur Ref: {{ $r->no_faktur_ref ?: '-' }}<br>Penyelesaian: {{ \App\Models\Retur::PENYELESAIAN[$r->penyelesaian] ?? '-' }}</td>
            </tr>
        @else
            <tr>
                <td>Pasien: <b>{{ $r->nm_pelanggan ?: '-' }}</b></td>
                <td>Transaksi Asal: {{ $r->kd_trkasir_asal }}</td>
            </tr>
        @endif
        <tr>
            <td colspan="2">Alasan: {{ $r->alasan }} &nbsp; | &nbsp; Status: {{ $r->statusLabel() }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>No Batch</th>
                <th>ED</th>
                <th class="right">Qty</th>
                <th>Satuan</th>
                <th class="right">Harga</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($r->detail as $i => $d)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $d->nm_barang }}</td>
                    <td>{{ $d->no_batch }}</td>
                    <td>{{ $d->exp_date ? $d->exp_date->format('d-m-Y') : '-' }}</td>
                    <td class="right">{{ $fmt($d->qty) }}</td>
                    <td>{{ $d->satuan }}</td>
                    <td class="right">{{ number_format($d->harga, 0, ',', '.') }}</td>
                    <td class="right">{{ number_format($d->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="7" class="right"><b>Total</b></td>
                <td class="right"><b>{{ number_format($r->total, 0, ',', '.') }}</b></td>
            </tr>
        </tbody>
    </table>

    <table class="ttd" style="margin-top: 30px;">
        <tr>
            <td>{{ $r->jenis === 'pbf' ? 'Diterima oleh (PBF),' : 'Pasien,' }}</td>
            <td>Diajukan oleh,</td>
            <td>Apoteker,</td>
        </tr>
        <tr><td style="height: 60px;"></td><td></td><td></td></tr>
        <tr>
            <td>( ................................ )</td>
            <td>( {{ $r->pembuat->nama_lengkap ?? '................' }} )</td>
            <td>( {{ $r->pemroses->nama_lengkap ?? ($header->empat ?? '................') }} )</td>
        </tr>
    </table>

    <div class="no-print" style="margin-top: 20px;">
        <button onclick="window.print()">Cetak</button>
        <button onclick="window.close()">Tutup</button>
    </div>
</body>
</html>
