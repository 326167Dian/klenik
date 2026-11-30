@php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $r->no_resep }}</title>
    <style>
        @page { size: A5 portrait; margin: 10mm; }
        body { font-family: 'Times New Roman', serif; font-size: 12pt; margin: 0; }
        .kop { text-align: center; border-bottom: 2px solid #000; padding-bottom: 4px; }
        .kop h2 { margin: 0; font-size: 15pt; }
        .dokter { margin-top: 6px; font-size: 10.5pt; }
        .r { margin: 10px 0 0 0; }
        .r .rx { font-size: 18pt; font-weight: bold; font-style: italic; }
        .item { margin: 4px 0 8px 28px; }
        .signa { margin-left: 28px; font-style: italic; }
        .garis { border-bottom: 1px solid #000; width: 60%; margin: 2px 0 6px 28px; }
        .pro { margin-top: 18px; border-top: 1px dashed #000; padding-top: 6px; font-size: 11pt; }
        .alergi { color: #c00; font-weight: bold; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="kop">
        <h2>{{ $header->satu ?? 'KLINIK' }}</h2>
        <div style="font-size: 10pt;">{{ $header->dua ?? '' }} {{ $header->tiga ?? '' }} {{ $header->enam ?? '' }}</div>
    </div>
    <div class="dokter">
        <b>{{ $r->dokter->nm_dokter ?? '' }}</b> {{ $r->dokter->spesialisasi ? '(' . $r->dokter->spesialisasi . ')' : '' }}<br>
        SIP: {{ $r->dokter->no_sip ?? '-' }}
        <span style="float: right;">{{ $header->tigabelas ?? '' }}, {{ $r->tgl_resep->format('d-m-Y') }}</span>
    </div>
    <div style="font-size: 9.5pt; margin-top: 2px;">No. {{ $r->no_resep }} · {{ $k->poli->nm_poli }}</div>

    @foreach ($r->detail->whereNull('id_racikan') as $o)
        <div class="r"><span class="rx">R/</span></div>
        <div class="item">{{ $o->nm_barang }} &nbsp; No. {{ $fmt($o->qty) }} {{ $o->satuan }}</div>
        <div class="signa">S {{ $o->signa }} {{ $o->aturan ? '— ' . $o->aturan : '' }}</div>
        <div class="garis"></div>
    @endforeach

    @foreach ($r->racikan as $rc)
        <div class="r"><span class="rx">R/</span> <i>{{ $rc->nm_racikan }}</i></div>
        @foreach ($r->detail->where('id_racikan', $rc->id_racikan) as $b)
            <div class="item" style="margin-bottom: 2px;">{{ $b->nm_barang }} &nbsp; {{ $fmt($b->qty) }} {{ $b->satuan }}</div>
        @endforeach
        <div class="item">m.f. {{ \App\Models\ResepRacikan::BENTUK[$rc->bentuk] ?? $rc->bentuk }} dtd No. {{ $rc->jumlah }}</div>
        <div class="signa">S {{ $rc->signa }} {{ $rc->aturan ? '— ' . $rc->aturan : '' }}</div>
        <div class="garis"></div>
    @endforeach

    @if ($r->catatan_dokter)
        <div style="font-size: 10pt; margin-top: 6px;">Catatan: {{ $r->catatan_dokter }}</div>
    @endif

    <div class="pro">
        Pro : <b>{{ $k->pasien->nm_pasien }}</b> &nbsp; ({{ $k->pasien->jk }}, {{ $k->pasien->umur() }})
        &nbsp; RM {{ $k->pasien->no_rm }}<br>
        Penjamin: {{ $k->penjamin->nm_penjamin ?? 'Umum' }}
        @if ($pem->bb) &nbsp; BB {{ $pem->bb }} kg @endif
        @if ($k->pasien->alergi)<br><span class="alergi">ALERGI: {{ $k->pasien->alergi }}</span>@endif
    </div>

    <div class="no-print" style="margin-top: 16px;"><button onclick="window.print()">Cetak</button> <button onclick="window.close()">Tutup</button></div>
</body>
</html>
