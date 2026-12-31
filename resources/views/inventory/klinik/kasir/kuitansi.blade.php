{{-- Kuitansi global untuk pasien (tanpa rincian); rinciannya di detail-pembayaran.blade.php --}}
@php $rp = fn ($n) => number_format((float) $n, 0, ',', '.'); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $t->no_tagihan }}</title>
    <style>
        * { box-sizing: border-box; }
        @page { margin: 10mm; }
        body { font-family: Arial, sans-serif; font-size: 12pt; margin: 0; padding: 4mm; color: #000; }
        .kuitansi { display: flex; width: 100%; max-width: 188mm; height: 76mm; border: 1mm solid #000; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .strip { width: 33mm; flex: none; border-right: 1mm solid #000; padding: 3mm 2mm; }
        .strip > div { writing-mode: vertical-rl; transform: rotate(180deg); width: 100%; height: 100%; display: flex; align-items: center; gap: 3mm; }
        .strip img { width: 18mm; height: 18mm; object-fit: contain; flex: none; transform: rotate(90deg); }
        .strip .nm { font-weight: bold; font-size: 11pt; line-height: 1.15; }
        .strip .almt { font-size: 7pt; line-height: 1.3; margin-right: 1mm; }
        .isi { flex: 1; padding: 6mm 4mm 5mm 6mm; display: flex; flex-direction: column; justify-content: space-between; min-width: 0; }
        td { padding: .6mm 0; vertical-align: top; }
        td.l { width: 40mm; white-space: nowrap; }
        td.t { width: 4mm; }
        .abu { background: #dcdcdc; }
        table { width: 100%; border-collapse: collapse; }
        td.abu { padding-left: 1mm; }
        .bawah { display: flex; justify-content: space-between; align-items: flex-end; }
        .jumlah { font-size: 20pt; padding: 1mm 2mm; min-width: 62mm; }
        .ttd { width: 62mm; text-align: center; }
        .ttd .ruang { height: 17mm; }
        .batal { color: #c00; font-weight: bold; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body onload="window.print()">
    <div class="kuitansi">
        <div class="strip"><div>
            @if ($header?->logo_url)<img src="{{ $header->logo_url }}" alt="" onerror="this.remove()">@endif
            <div>
                <div class="nm">{{ $header->satu ?? '' }}</div>
                <div class="almt">{{ $header->dua ?? '' }}<br>{{ $header->tiga ?? '' }}@if (preg_match('/\d{5}/', preg_replace('/\D/', '', $header->enam ?? '')))<br>{{ preg_match('/[a-z]/i', $header->enam) ? '' : 'Telp. ' }}{{ $header->enam }}@endif</div>
            </div>
        </div></div>
        <div class="isi">
            <table>
                <tr><td class="l">No Transaksi</td><td class="t">:</td><td>{{ $t->no_tagihan }} @if ($t->status === 'batal')<span class="batal">(DIBATALKAN)</span>@endif</td></tr>
                <tr><td class="l">Telah Terima dari</td><td class="t">:</td><td>{{ $t->pasien->nm_pasien ?? '-' }}</td></tr>
                <tr><td class="l">Uang Sejumlah</td><td class="t">:</td><td class="abu">{{ \App\Support\Terbilang::buat($t->dibayar_pasien) }} Rupiah</td></tr>
                <tr><td colspan="3" style="height: 2mm;"></td></tr>
                <tr><td class="l">Untuk Pembayaran</td><td class="t">:</td><td>{{ $t->untukPembayaran() }}
                    @if ($t->ditanggung > 0)<br><small>Total Rp {{ $rp($t->total) }}, ditanggung {{ $t->penjamin->nm_penjamin ?? 'penjamin' }} Rp {{ $rp($t->ditanggung) }}</small>@endif</td></tr>
            </table>
            <div class="bawah">
                <div class="jumlah abu">Rp. {{ $rp($t->dibayar_pasien) }},-</div>
                <div class="ttd">{{ trim($header->tigabelas ?? '') !== '' ? $header->tigabelas . ', ' : '' }}{{ $t->tgl_bayar->locale('id')->translatedFormat('j F Y') }}
                    <div class="ruang"></div>{{ $t->kasir->nama_lengkap ?? '' }}</div>
            </div>
        </div>
    </div>
    <div class="no-print" style="margin-top: 5mm;">
        <button onclick="window.print()">Cetak</button>
        <a href="{{ route('inventory.kasir-klinik.detail-pembayaran', $t->id_tagihan) }}" style="margin-left: 4mm;">Detail Pembayaran</a>
    </div>
</body>
</html>
