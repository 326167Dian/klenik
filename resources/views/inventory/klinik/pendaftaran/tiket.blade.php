<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Antrean {{ $k->kodeAntrian() }}</title>
    <style>
        @page { size: 58mm auto; margin: 2mm; }
        body { font-family: Arial, sans-serif; width: 54mm; margin: 0 auto; text-align: center; font-size: 9pt; }
        .klinik { font-weight: bold; font-size: 10pt; }
        .no { font-size: 32pt; font-weight: bold; margin: 2mm 0; letter-spacing: 2px; }
        .poli { font-size: 11pt; font-weight: bold; }
        hr { border: none; border-top: 1px dashed #000; }
        .kiri { text-align: left; font-size: 8pt; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="klinik">{{ $header->satu ?? 'KLINIK' }}</div>
    <div style="font-size: 7.5pt;">{{ $header->dua ?? '' }}</div>
    <hr>
    <div>NOMOR ANTREAN</div>
    <div class="no">{{ $k->kodeAntrian() }}</div>
    <div class="poli">{{ $k->poli->nm_poli }}</div>
    <div>{{ $k->dokter->nm_dokter ?? '' }}</div>
    <hr>
    <div class="kiri">
        RM : {{ $k->pasien->no_rm }}<br>
        Nama : {{ $k->pasien->nm_pasien }}<br>
        Penjamin : {{ $k->penjamin->nm_penjamin ?? '-' }}<br>
        Tanggal : {{ $k->tgl_kunjungan->format('d-m-Y') }} {{ $k->waktu_daftar->format('H:i') }}<br>
        Antrean di depan Anda : {{ $didepan }}
    </div>
    <hr>
    <div style="font-size: 7.5pt;">Mohon menunggu hingga nomor Anda dipanggil.</div>
    <div class="no-print" style="margin-top: 8px;"><button onclick="window.print()">Cetak</button> <button onclick="window.close()">Tutup</button></div>
</body>
</html>
