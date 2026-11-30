<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Berobat {{ $p->no_rm }}</title>
    <style>
        @page { size: 85.6mm 54mm; margin: 0; }
        body { margin: 0; font-family: Arial, sans-serif; }
        .kartu { width: 85.6mm; height: 54mm; box-sizing: border-box; padding: 4mm 5mm; border: 1px solid #999; border-radius: 3mm; }
        .klinik { font-weight: bold; font-size: 11pt; border-bottom: 2px solid #2b6cb0; padding-bottom: 1mm; color: #2b6cb0; }
        .alamat { font-size: 6.5pt; color: #555; margin-bottom: 2mm; }
        .judul { font-size: 7pt; letter-spacing: 1px; color: #777; }
        .rm { font-size: 18pt; font-weight: bold; letter-spacing: 2px; margin: 1mm 0; }
        .nama { font-size: 10pt; font-weight: bold; text-transform: uppercase; }
        .info { font-size: 7.5pt; margin-top: 1mm; }
        .catatan { font-size: 6pt; color: #777; margin-top: 2mm; }
        @media print { .no-print { display: none; } .kartu { border: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="kartu">
        <div class="klinik">{{ $header->satu ?? 'KLINIK' }}</div>
        <div class="alamat">{{ $header->dua ?? '' }} {{ $header->tiga ?? '' }} {{ $header->enam ?? '' }}</div>
        <div class="judul">KARTU BEROBAT &middot; NO REKAM MEDIS</div>
        <div class="rm">{{ $p->no_rm }}</div>
        <div class="nama">{{ $p->nm_pasien }}</div>
        <div class="info">{{ $p->jk === 'L' ? 'Laki-laki' : 'Perempuan' }} &middot; Lahir {{ optional($p->tgl_lahir)->format('d-m-Y') ?: '-' }}</div>
        <div class="catatan">Bawa kartu ini setiap berobat.</div>
    </div>
    <div class="no-print" style="margin: 10px;"><button onclick="window.print()">Cetak</button> <button onclick="window.close()">Tutup</button></div>
</body>
</html>
