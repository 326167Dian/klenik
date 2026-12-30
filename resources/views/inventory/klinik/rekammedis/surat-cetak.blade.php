@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $p = $s->pasien;
    $tgl = fn ($d) => $d ? \Carbon\Carbon::parse($d)->translatedFormat('d F Y') : '-';
    $diag = $pem ? $pem->diagnosa->map(fn ($d) => $d->kode_icd . ' - ' . $d->nm_diagnosa)->implode('; ') : '';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $s->no_surat }}</title>
    <style>
        body { font-family: "Times New Roman", serif; font-size: 13px; margin: 24px; max-width: 760px; line-height: 1.5; }
        h3 { margin: 0; text-align: center; text-decoration: underline; }
        .no { text-align: center; margin-bottom: 14px; }
        table { border-collapse: collapse; }
        .id td { padding: 1px 6px 1px 0; vertical-align: top; }
        .grid { width: 100%; } .grid td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
        .grid td.l { width: 25%; background: #f3f3f3; }
        .batal { color: red; text-align: center; font-weight: bold; font-size: 16px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    @include('inventory.klinik.rekammedis._kop')
    @if ($s->status === 'batal')<div class="batal">DIBATALKAN — {{ $s->alasan_batal }}</div>@endif
    @if ($s->id_admin_salin)<div style="text-align:center;border:1px solid #000;margin:0 auto 10px;padding:2px 10px;width:max-content;font-weight:bold;">SALINAN ARSIP</div>@endif
    <h3>{{ strtoupper($s->namaJenis()) }}</h3>
    <div class="no">No. {{ $s->no_surat }}{{ $s->no_surat_kertas ? ' (surat asli no. ' . $s->no_surat_kertas . ')' : '' }}</div>

    @if ($s->jenis === 'rujukan')
        <p>Kepada Yth.<br>Dokter {{ $s->poli_tujuan ? 'Poli ' . $s->poli_tujuan : '' }}<br><b>{{ $s->tujuan }}</b><br>di tempat</p>
        <p>Dengan hormat, mohon pemeriksaan dan penanganan lebih lanjut terhadap pasien:</p>
    @else
        <p>Yang bertanda tangan di bawah ini, dokter pada {{ $header->satu ?? 'klinik' }}, menerangkan bahwa:</p>
    @endif

    <table class="id" style="margin-left:20px;">
        <tr><td>Nama</td><td>: <b>{{ $p->nm_pasien }}</b></td></tr>
        <tr><td>Jenis kelamin / Umur</td><td>: {{ $p->jk === 'L' ? 'Laki-laki' : 'Perempuan' }} / {{ $p->umur($s->tgl_surat) }}</td></tr>
        <tr><td>Tempat, tgl. lahir</td><td>: {{ $p->tempat_lahir ?? '-' }}, {{ $tgl($p->tgl_lahir) }}</td></tr>
        <tr><td>Pekerjaan</td><td>: {{ $p->pekerjaan ?? '-' }}</td></tr>
        <tr><td>Alamat</td><td>: {{ $p->alamat ?? '-' }}</td></tr>
        <tr><td>No. RM</td><td>: {{ $p->no_rm }}{{ $s->kunjungan->no_kartu ? ' · No. kartu ' . $s->kunjungan->no_kartu : '' }}</td></tr>
    </table>

    @if ($s->jenis === 'sakit')
        <p>Berdasarkan hasil pemeriksaan pada tanggal {{ $tgl($s->kunjungan->tgl_kunjungan) }}, yang bersangkutan dalam keadaan <b>sakit</b>
            @if ($s->tampil_diagnosa && $diag) ({{ $diag }}) @endif
            dan perlu beristirahat selama @php $angka = [1 => 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh']; @endphp<b>{{ $s->lama_hari }}{{ isset($angka[$s->lama_hari]) ? ' (' . $angka[$s->lama_hari] . ')' : '' }} hari</b>,
            terhitung mulai tanggal <b>{{ $tgl($s->tgl_mulai) }}</b> sampai dengan <b>{{ $tgl($s->tgl_selesai) }}</b>.</p>
    @elseif ($s->jenis === 'sehat')
        <p>Berdasarkan hasil pemeriksaan pada tanggal {{ $tgl($s->kunjungan->tgl_kunjungan) }} dengan hasil:
            tekanan darah {{ $pem?->td() ?? '-' }} mmHg, nadi {{ $pem->nadi ?? '-' }}/menit, suhu {{ $pem->suhu ?? '-' }} °C,
            berat badan {{ $pem->bb ?? '-' }} kg, tinggi badan {{ $pem->tb ?? '-' }} cm{{ $pem?->imt() ? ', IMT ' . $pem->imt() : '' }},
            yang bersangkutan dinyatakan dalam keadaan <b>SEHAT</b>.</p>
        <p>Surat keterangan ini dipergunakan untuk keperluan: <b>{{ $s->keperluan }}</b>.</p>
    @else
        <table class="grid" style="margin-top:8px;">
            <tr><td class="l">Anamnesa</td><td>{!! nl2br(e($pem->subjektif ?? '-')) !!}</td></tr>
            <tr><td class="l">Pemeriksaan</td><td>TD {{ $pem?->td() ?? '-' }} · Nadi {{ $pem->nadi ?? '-' }} · RR {{ $pem->rr ?? '-' }} · Suhu {{ $pem->suhu ?? '-' }} °C · SpO₂ {{ $pem->spo2 ?? '-' }}%<br>{!! nl2br(e($pem->objektif ?? '')) !!}</td></tr>
            <tr><td class="l">Diagnosa sementara</td><td>{{ $diag ?: '-' }}</td></tr>
            <tr><td class="l">Terapi yang telah diberikan</td><td>
                @if ($pem && $pem->resep && $pem->resep->status !== 'batal')
                    @foreach ($pem->resep->detail->whereNull('id_racikan') as $o){{ $o->nm_barang }} ({{ $o->signa }}); @endforeach
                    @foreach ($pem->resep->racikan as $rc){{ $rc->nm_racikan }} ({{ $rc->signa }}); @endforeach
                @else - @endif
            </td></tr>
            <tr><td class="l">Alasan dirujuk</td><td>{!! nl2br(e($s->alasan_rujuk)) !!}</td></tr>
            <tr><td class="l">Alergi</td><td><b>{{ $p->alergi ?: 'Tidak ada' }}</b></td></tr>
        </table>
        <p>Atas perhatian dan kerja samanya kami ucapkan terima kasih.</p>
    @endif

    @if ($s->catatan)<p>Catatan: {!! nl2br(e($s->catatan)) !!}</p>@endif
    @if ($s->jenis !== 'rujukan')<p>Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>@endif

    <table style="width:100%;margin-top:16px;">
        <tr><td width="55%"></td><td style="text-align:center;">{{ $tgl($s->tgl_surat) }}<br>Dokter Pemeriksa,</td></tr>
        <tr><td></td><td style="height:70px;text-align:center;vertical-align:middle;">@if ($s->id_admin_salin)<i>(tanda tangan ada di surat asli)</i>@endif</td></tr>
        <tr><td></td><td style="text-align:center;"><b><u>{{ $s->dokter->nm_dokter }}</u></b><br>SIP {{ $s->dokter->no_sip ?? '-' }}</td></tr>
    </table>
    @if ($s->id_admin_salin)<p style="font-size:11px;">Salinan untuk arsip rekam medis, disalin dari surat kertas oleh {{ $s->penyalin->nama_lengkap ?? '-' }} pada {{ $s->created_at->format('d-m-Y H:i') }}. Tidak menggantikan surat asli.</p>@endif
    <div class="no-print"><button onclick="window.print()">Cetak</button></div>
</body>
</html>
