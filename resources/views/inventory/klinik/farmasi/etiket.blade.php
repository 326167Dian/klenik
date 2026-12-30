@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $label = [];
    foreach ($r->detail->whereNull('id_racikan') as $d) {
        if (($d->qty_siap ?? $d->qty) <= 0) continue;
        $ed = $d->batch()->orderBy('exp_date')->value('exp_date');
        $label[] = ['nama' => $d->nm_barang, 'jumlah' => $fmt($d->qty_siap ?? $d->qty) . ' ' . $d->satuan,
            'signa' => $d->signa, 'aturan' => $d->aturan, 'ed' => $ed, 'luar' => preg_match('/oles|salep|krim|cream|tetes mata|tetes telinga/i', $d->signa . ' ' . $d->nm_barang)];
    }
    foreach ($r->racikan as $rc) {
        $label[] = ['nama' => $rc->nm_racikan . ' (' . (\App\Models\ResepRacikan::BENTUK[$rc->bentuk] ?? $rc->bentuk) . ')', 'jumlah' => $rc->jumlah . ' ' . $rc->bentuk,
            'signa' => $rc->signa, 'aturan' => $rc->aturan, 'ed' => null, 'luar' => $rc->bentuk === 'salep'];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Etiket {{ $r->no_resep }}</title>
    <style>
        @page { size: A4; margin: 8mm; }
        body { font-family: Arial, sans-serif; margin: 0; }
        .grid { display: flex; flex-wrap: wrap; gap: 4mm; }
        .etiket { width: 62mm; height: 40mm; box-sizing: border-box; border: 1px solid #000; border-radius: 2mm; padding: 2mm 3mm; font-size: 8pt; position: relative; page-break-inside: avoid; }
        .etiket.putih { border-top: 4mm solid #fff; }
        .etiket.biru { border-top: 4mm solid #1d4ed8; }
        .kop { font-weight: bold; font-size: 8.5pt; border-bottom: 1px solid #000; padding-bottom: .5mm; }
        .baris { display: flex; justify-content: space-between; font-size: 7pt; }
        .nama-pasien { font-weight: bold; font-size: 13pt; text-align: center; margin-top: 1mm; }
        .nama-pasien .umur { font-weight: normal; font-size: 7.5pt; }
        .signa { font-size: 9.5pt; font-weight: bold; text-align: center; margin: 1mm 0 0; }
        .aturan { text-align: center; font-size: 8pt; }
        .obat { font-size: 7.5pt; position: absolute; bottom: 2mm; left: 3mm; right: 3mm; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="grid">
        @foreach ($label as $l)
            <div class="etiket {{ $l['luar'] ? 'biru' : 'putih' }}">
                <div class="kop">{{ $header->satu ?? 'KLINIK' }}</div>
                <div class="baris"><span>{{ $r->no_resep }}</span><span>{{ ($r->waktu_siap ?? now())->format('d-m-Y') }}</span></div>
                <div class="nama-pasien">{{ $r->pasien->nm_pasien }} <span class="umur">({{ $r->pasien->umur() }})</span></div>
                <div class="signa">{{ $l['signa'] }}</div>
                <div class="aturan">{{ $l['aturan'] ?: ($l['luar'] ? 'OBAT LUAR' : '') }}</div>
                <div class="obat">{{ $l['nama'] }} · {{ $l['jumlah'] }}{{ $l['ed'] ? ' · ED ' . \Carbon\Carbon::parse($l['ed'])->format('m/Y') : '' }}</div>
            </div>
        @endforeach
    </div>
    <p class="no-print" style="font-size: 10pt;">Etiket putih = obat dalam, biru = obat luar (dideteksi dari signa/nama: oles, salep, krim, tetes mata/telinga).
        <button onclick="window.print()">Cetak</button> <button onclick="window.close()">Tutup</button></p>
</body>
</html>
