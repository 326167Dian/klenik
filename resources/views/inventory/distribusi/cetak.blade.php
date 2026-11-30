@php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $d->no_distribusi }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        h2, h3 { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { border: 1px solid #000; padding: 4px 6px; }
        .right { text-align: right; }
        .ttd td { text-align: center; padding-top: 10px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div style="text-align:center; margin-bottom: 10px;">
        <h2>{{ $header->satu ?? '' }}</h2>
        <div>{{ $header->dua ?? '' }} {{ $header->tiga ?? '' }}</div>
        <hr>
        <h3>BUKTI DISTRIBUSI / MUTASI STOK</h3>
    </div>

    <table style="margin-bottom: 10px;">
        <tr>
            <td>No: <b>{{ $d->no_distribusi }}</b></td>
            <td>Tanggal: {{ $d->tgl_distribusi->format('d-m-Y') }}</td>
            <td>Status: {{ $d->statusLabel() }}</td>
        </tr>
        <tr>
            <td>Dari: <b>{{ $d->asal->nm_lokasi }}</b></td>
            <td>Ke: <b>{{ $d->tujuan->nm_lokasi }}</b></td>
            <td>Catatan: {{ $d->catatan ?: '-' }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>Satuan</th>
                <th class="right">Diminta</th>
                <th class="right">Dikirim</th>
                <th>No Batch</th>
                <th>ED</th>
                <th class="right">Qty Batch</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($d->detail as $i => $det)
                @php $batches = $det->batch->count() ? $det->batch : collect([null]); @endphp
                @foreach ($batches as $j => $b)
                    <tr>
                        @if ($j === 0)
                            <td rowspan="{{ $batches->count() }}">{{ $i + 1 }}</td>
                            <td rowspan="{{ $batches->count() }}">{{ $det->nm_barang }}</td>
                            <td rowspan="{{ $batches->count() }}">{{ $det->satuan }}</td>
                            <td rowspan="{{ $batches->count() }}" class="right">{{ $fmt($det->qty_minta) }}</td>
                            <td rowspan="{{ $batches->count() }}" class="right">
                                {{ in_array($d->status, ['dikirim', 'diterima']) ? $fmt($det->qty_kirim) : '' }}
                            </td>
                        @endif
                        <td>{{ $b->no_batch ?? '' }}</td>
                        <td>{{ $b && $b->exp_date ? $b->exp_date->format('d-m-Y') : '' }}</td>
                        <td class="right">{{ $b ? $fmt($b->qty) : '' }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <table class="ttd" style="margin-top: 30px;">
        <tr>
            <td>Diminta oleh,</td>
            <td>Diserahkan oleh (Apoteker),</td>
            <td>Diterima oleh,</td>
        </tr>
        <tr>
            <td style="height: 60px;"></td><td></td><td></td>
        </tr>
        <tr>
            <td>( {{ $d->pembuat->nama_lengkap ?? '................' }} )</td>
            <td>( {{ $d->pengirim->nama_lengkap ?? '................' }} )</td>
            <td>( {{ $d->penerima->nama_lengkap ?? '................' }} )</td>
        </tr>
    </table>

    <div class="no-print" style="margin-top: 20px;">
        <button onclick="window.print()">Cetak</button>
        <button onclick="window.close()">Tutup</button>
    </div>
</body>
</html>
