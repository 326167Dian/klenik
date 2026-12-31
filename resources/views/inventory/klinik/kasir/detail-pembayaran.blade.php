@php $rp = fn ($n) => number_format((float) $n, 0, ',', '.'); $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Detail Pembayaran {{ $t->no_tagihan }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 16px; max-width: 760px; }
        h2, h3 { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { border: 1px solid #000; padding: 3px 6px; }
        .grid th { background: #eee; }
        .kop { display: grid; grid-template-columns: 90px 1fr 90px; align-items: center; gap: 8px; }
        .kop .logo { text-align: right; }
        .kop img { max-width: 90px; max-height: 64px; object-fit: contain; }
        .right { text-align: right; }
        .ttd td { text-align: center; padding-top: 6px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div style="text-align: center; margin-bottom: 8px;">
        {{-- kolom kiri kosong selebar logo supaya nama klinik tetap di tengah --}}
        <div class="kop">
            <div></div>
            <div>
                <h2>{{ $header->satu ?? '' }}</h2>
                <div>{{ $header->dua ?? '' }} {{ $header->tiga ?? '' }}</div>
            </div>
            <div class="logo">@if ($header?->logo_url)<img src="{{ $header->logo_url }}" alt="" onerror="this.remove()">@endif</div>
        </div>
        <hr>
        <h3>DETAIL PEMBAYARAN</h3>
    </div>
    <table style="margin-bottom: 8px;">
        <tr><td width="18%">No. Kuitansi</td><td>: <b>{{ $t->no_tagihan }}</b></td><td width="18%">Tanggal</td><td>: {{ $t->tgl_bayar->format('d-m-Y H:i') }}</td></tr>
        <tr><td>Pasien</td><td>: {{ $t->pasien->nm_pasien }} (RM {{ $t->pasien->no_rm }})</td><td>Poli / Dokter</td><td>: {{ $t->kunjungan->poli->nm_poli ?? '-' }} / {{ $t->kunjungan->dokter->nm_dokter ?? '-' }}</td></tr>
        <tr><td>Penjamin</td><td>: {{ $t->penjamin->nm_penjamin ?? 'UMUM' }}</td><td>No. Kunjungan</td><td>: {{ $t->kunjungan->no_kunjungan ?? '-' }}</td></tr>
    </table>
    <table class="grid">
        <thead><tr><th width="5%">No</th><th>Uraian</th><th width="10%">Qty</th><th width="16%">Harga</th><th width="18%">Jumlah</th></tr></thead>
        <tbody>
            @foreach (['tindakan' => 'Jasa / Tindakan', 'lain' => 'Biaya Lain', 'obat' => 'Obat & BHP'] as $jenis => $judul)
                @php $rows = $t->detail->where('jenis', $jenis); @endphp
                @continue($rows->isEmpty())
                <tr><td colspan="5"><b>{{ $judul }}</b></td></tr>
                @foreach ($rows as $d)
                    <tr><td class="right">{{ $loop->iteration }}</td><td>{{ $d->uraian }}</td><td class="right">{{ $fmt($d->qty) }}</td><td class="right">{{ $rp($d->harga) }}</td><td class="right">{{ $rp($d->subtotal) }}</td></tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            @if ($t->diskon > 0)<tr><td colspan="4" class="right">Diskon</td><td class="right">- {{ $rp($t->diskon) }}</td></tr>@endif
            <tr><th colspan="4" class="right">TOTAL</th><th class="right">{{ $rp($t->total) }}</th></tr>
            @if ($t->ditanggung > 0)<tr><td colspan="4" class="right">Ditanggung {{ $t->penjamin->nm_penjamin ?? 'penjamin' }} ({{ $fmt($t->ditanggung_persen) }}%)</td><td class="right">{{ $rp($t->ditanggung) }}</td></tr>@endif
            <tr><th colspan="4" class="right">DIBAYAR PASIEN ({{ $t->carabayar->nm_carabayar ?? '-' }})</th><th class="right">{{ $rp($t->dibayar_pasien) }}</th></tr>
            @if ($t->kembalian > 0)<tr><td colspan="4" class="right">Uang diterima / Kembalian</td><td class="right">{{ $rp($t->bayar) }} / {{ $rp($t->kembalian) }}</td></tr>@endif
        </tfoot>
    </table>
    <table class="ttd" style="margin-top: 20px;">
        <tr><td width="50%">Pasien / Keluarga</td><td>Kasir</td></tr>
        <tr><td style="height: 50px;"></td><td></td></tr>
        <tr><td>( {{ $t->pasien->nm_pasien }} )</td><td>( {{ $t->kasir->nama_lengkap ?? '................' }} )</td></tr>
    </table>
    <div class="no-print" style="margin-top: 12px;"><button onclick="window.print()">Cetak</button></div>
</body>
</html>
