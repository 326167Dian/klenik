@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $p = $k->pasien;
    $pulang = ['pulang' => 'Pulang', 'kontrol' => 'Kontrol', 'rujuk' => 'Rujuk', 'rawat_inap' => 'Rawat inap'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Resume Medis {{ $p->no_rm }} {{ $k->no_kunjungan }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 18px; max-width: 780px; }
        h3 { margin: 4px 0 8px; text-align: center; }
        table { width: 100%; border-collapse: collapse; }
        .grid td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
        .grid td.l { width: 22%; background: #f3f3f3; font-weight: bold; }
        .ttd td { text-align: center; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    @include('inventory.klinik.rekammedis._kop')
    <h3>RESUME MEDIS RAWAT JALAN</h3>
    <table style="margin-bottom:8px;">
        <tr><td width="16%">Nama</td><td>: <b>{{ $p->nm_pasien }}</b></td><td width="16%">No. RM</td><td>: {{ $p->no_rm }}</td></tr>
        <tr><td>JK / Umur</td><td>: {{ $p->jk === 'L' ? 'Laki-laki' : 'Perempuan' }} / {{ $p->umur($k->tgl_kunjungan) }}</td><td>Tgl. Lahir</td><td>: {{ $p->tgl_lahir ? \Carbon\Carbon::parse($p->tgl_lahir)->format('d-m-Y') : '-' }}</td></tr>
        <tr><td>Tgl. Kunjungan</td><td>: {{ $k->tgl_kunjungan->format('d-m-Y') }} ({{ $k->no_kunjungan }})</td><td>Poli</td><td>: {{ $k->poli->nm_poli ?? '-' }}</td></tr>
        <tr><td>Penjamin</td><td>: {{ $k->penjamin->nm_penjamin ?? 'Umum' }} {{ $k->no_kartu ? '(' . $k->no_kartu . ')' : '' }}</td><td>Alergi</td><td>: <b>{{ $p->alergi ?: 'Tidak ada' }}</b></td></tr>
    </table>
    <table class="grid">
        <tr><td class="l">Keluhan / Anamnesa (S)</td><td>{!! nl2br(e($pem->subjektif ?? '-')) !!}</td></tr>
        <tr><td class="l">Tanda vital</td><td>TD {{ $pem->td() ?? '-' }} mmHg · Nadi {{ $pem->nadi ?? '-' }}/mnt · RR {{ $pem->rr ?? '-' }}/mnt · Suhu {{ $pem->suhu ?? '-' }} °C · SpO₂ {{ $pem->spo2 ?? '-' }}%<br>
            BB {{ $pem->bb ?? '-' }} kg · TB {{ $pem->tb ?? '-' }} cm{{ $pem->imt() ? ' · IMT ' . $pem->imt() : '' }}{{ $pem->lingkar_perut ? ' · LP ' . $pem->lingkar_perut . ' cm' : '' }}</td></tr>
        <tr><td class="l">Pemeriksaan fisik (O)</td><td>{!! nl2br(e($pem->objektif ?? '-')) !!}</td></tr>
        <tr><td class="l">Asesmen (A)</td><td>{!! nl2br(e($pem->asesmen ?? '-')) !!}</td></tr>
        <tr><td class="l">Diagnosa</td><td>
            @forelse ($pem->diagnosa as $d){{ $d->jenis === 'primer' ? 'Utama' : 'Sekunder' }}: {{ $d->kode_icd }} - {{ $d->nm_diagnosa }}<br>@empty - @endforelse
        </td></tr>
        <tr><td class="l">Tindakan</td><td>{{ $pem->tindakan->map(fn ($t) => $t->nm_tindakan . ' ×' . $fmt($t->qty))->implode(', ') ?: '-' }}</td></tr>
        <tr><td class="l">Terapi / Obat</td><td>
            @if ($pem->resep && $pem->resep->status !== 'batal')
                @foreach ($pem->resep->detail->whereNull('id_racikan') as $o)- {{ $o->nm_barang }} no {{ $fmt($o->qty) }} ({{ $o->signa }} {{ $o->aturan }})<br>@endforeach
                @foreach ($pem->resep->racikan as $rc)- {{ $rc->nm_racikan }} {{ $rc->jumlah }} {{ $rc->bentuk }}: {{ $pem->resep->detail->where('id_racikan', $rc->id_racikan)->map(fn ($o) => $o->nm_barang . ' ' . $fmt($o->qty))->implode(', ') }} ({{ $rc->signa }})<br>@endforeach
            @else - @endif
        </td></tr>
        <tr><td class="l">Rencana (P) / Edukasi</td><td>{!! nl2br(e($pem->plan ?? '-')) !!}@if ($pem->edukasi)<br><i>Edukasi:</i> {{ $pem->edukasi }}@endif</td></tr>
        <tr><td class="l">Tindak lanjut</td><td>{{ $pulang[$pem->status_pulang] ?? '-' }}
            {{ $pem->status_pulang === 'kontrol' && $pem->tgl_kontrol ? ' tanggal ' . \Carbon\Carbon::parse($pem->tgl_kontrol)->format('d-m-Y') : '' }}
            {{ $pem->status_pulang === 'rujuk' && $pem->rujuk_ke ? ' ke ' . $pem->rujuk_ke : '' }}</td></tr>
    </table>
    <table class="ttd" style="margin-top:18px;">
        <tr><td width="55%"></td><td>{{ $k->tgl_kunjungan->translatedFormat('d F Y') }}<br>Dokter Pemeriksa</td></tr>
        <tr><td></td><td style="height:60px;"></td></tr>
        <tr><td></td><td><b><u>{{ $pem->dokter->nm_dokter ?? $k->dokter->nm_dokter ?? '................' }}</u></b><br>SIP {{ $pem->dokter->no_sip ?? $k->dokter->no_sip ?? '-' }}</td></tr>
    </table>
    @if ($pem->penyalin)<p style="font-size:10px;margin-top:14px;">Disalin dari buku status oleh {{ $pem->penyalin->nama_lengkap }}, {{ $pem->waktu_salin->format('d-m-Y H:i') }}; {{ $pem->pemverifikasi ? 'disetujui ' . $pem->pemverifikasi->nama_lengkap . ', ' . $pem->waktu_verif->format('d-m-Y H:i') : 'belum disetujui dokter pemeriksa' }}.</p>@endif
    <p style="font-size:10px;margin-top:14px;">Dokumen ini bersifat RAHASIA dan hanya untuk kepentingan medis pasien.</p>
    <div class="no-print"><button onclick="window.print()">Cetak</button></div>
</body>
</html>
