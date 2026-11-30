@php $rp = fn ($n) => number_format((float) $n, 0, ',', '.'); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $b->no_bayar }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 16px; max-width: 760px; }
        h2, h3 { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { border: 1px solid #000; padding: 3px 6px; }
        .grid th { background: #eee; }
        .right { text-align: right; }
        .ttd td { text-align: center; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div style="text-align:center;margin-bottom:8px;">
        <h2>{{ $header->satu ?? '' }}</h2>
        <div>{{ $header->dua ?? '' }} {{ $header->tiga ?? '' }}</div>
        <hr>
        <h3>SLIP PEMBAYARAN JASA MEDIS @if ($b->status === 'batal')<span style="color:red">(DIBATALKAN)</span>@endif</h3>
    </div>
    <table style="margin-bottom:8px;">
        <tr><td width="18%">No.</td><td>: <b>{{ $b->no_bayar }}</b></td><td width="18%">Tanggal bayar</td><td>: {{ $b->tgl_bayar->format('d-m-Y H:i') }}</td></tr>
        <tr><td>Dokter</td><td>: {{ $b->dokter->nm_dokter ?? '-' }}</td><td>Periode layanan</td><td>: {{ $b->tgl_awal->format('d-m-Y') }} s/d {{ $b->tgl_akhir->format('d-m-Y') }}</td></tr>
        <tr><td>No. SIP</td><td>: {{ $b->dokter->no_sip ?? '-' }}</td><td>Cara bayar</td><td>: {{ $b->carabayar }}</td></tr>
    </table>
    <table class="grid">
        <thead><tr><th width="5%">No</th><th>Tanggal</th><th>No Tagihan</th><th>Pasien</th><th width="18%">Jasa medis</th></tr></thead>
        <tbody>
            @foreach ($b->detail as $d)
                <tr><td class="right">{{ $loop->iteration }}</td><td>{{ $d->tagihan?->tgl_bayar?->format('d-m-Y') }}</td><td>{{ $d->tagihan->no_tagihan ?? '-' }}</td><td>{{ $d->tagihan->pasien->nm_pasien ?? '-' }}</td><td class="right">{{ $rp($d->nilai) }}</td></tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><th colspan="4" class="right">Total jasa medis ({{ $b->jml_tagihan }} pasien)</th><th class="right">{{ $rp($b->total_jasa) }}</th></tr>
            @if ($b->potongan > 0)<tr><td colspan="4" class="right">Potongan {{ $b->ket_potongan ? '(' . $b->ket_potongan . ')' : '' }}</td><td class="right">- {{ $rp($b->potongan) }}</td></tr>@endif
            <tr><th colspan="4" class="right">DIBAYARKAN</th><th class="right">{{ $rp($b->dibayar) }}</th></tr>
        </tfoot>
    </table>
    @if ($b->keterangan)<p>Keterangan: {{ $b->keterangan }}</p>@endif
    @if ($b->status === 'batal')<p style="color:red">Dibatalkan: {{ $b->alasan_batal }}</p>@endif
    <table class="ttd" style="margin-top:20px;">
        <tr><td width="50%">Penerima</td><td>Yang membayarkan</td></tr>
        <tr><td style="height:55px;"></td><td></td></tr>
        <tr><td>( {{ $b->dokter->nm_dokter ?? '................' }} )</td><td>( {{ $b->petugas->nama_lengkap ?? '................' }} )</td></tr>
    </table>
    <div class="no-print" style="margin-top:12px;"><button onclick="window.print()">Cetak</button></div>
</body>
</html>
