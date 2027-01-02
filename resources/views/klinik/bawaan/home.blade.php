{{-- Tampilan depan bawaan, dipakai klinik yang belum punya resources/views/klinik/<klinik>/home.blade.php --}}
@php
    $wa = $klinik['wa_klinik'] ? 'https://wa.me/' . $klinik['wa_klinik'] . '?text=' . rawurlencode('Halo ' . $klinik['nama'] . ', saya ingin bertanya tentang layanan klinik.') : null;
    $logo = $companySetting->logo ?? null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo />
    @if ($logo)<link rel="icon" href="{{ asset('storage/' . $logo) }}">@endif
    <style>
        :root{--utama:{{ $cfg['warna'] }};--teks:#1f2a27;--redup:#5d6865;--garis:#e3e6e4}
        *{box-sizing:border-box;margin:0}
        body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--teks);line-height:1.65;background:#fff}
        img{display:block;max-width:100%} a{color:var(--utama)}
        .w{max-width:1080px;margin:0 auto;padding:0 20px}
        header .w{display:flex;align-items:center;gap:14px;padding-top:14px;padding-bottom:14px}
        header{border-bottom:1px solid var(--garis)} header img{height:46px} header b{font-size:18px;flex:1}
        h1{font-size:clamp(30px,5vw,46px);line-height:1.15;color:var(--utama)} h2{font-size:26px;color:var(--utama);margin-bottom:18px} h3{font-size:17px}
        .depan{padding:64px 0;background:#f6f8f7} .depan p{margin:14px 0 26px;color:var(--redup);font-size:18px}
        .depan img{border-radius:14px;margin-top:34px;width:100%;max-height:440px;object-fit:cover}
        .tb{display:inline-block;background:var(--utama);color:#fff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:600;min-height:44px}
        section{padding:52px 0;border-top:1px solid var(--garis)}
        .k{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:24px} .k p,.k li{color:var(--redup);font-size:15px} .k ul{padding-left:18px}
        dl{display:grid;grid-template-columns:minmax(110px,180px) 1fr;gap:8px 20px} dt{font-weight:600} dd{margin:0;color:var(--redup)}
        footer{padding:26px 0;border-top:1px solid var(--garis);color:var(--redup);font-size:14px}
    </style>
</head>
<body>
<header><div class="w">
    @if ($logo)<img src="{{ asset('storage/' . $logo) }}" alt="">@endif
    <b>{{ $klinik['nama'] }}</b>
    @if ($ecommerceAktif)<a href="{{ url('/home-page') }}">Klinik Online</a>@endif
</div></header>

<div class="depan"><div class="w">
    <h1>{{ $klinik['nama'] }}</h1>
    <p>{{ $cfg['tagline'] }}</p>
    @if ($wa)<a class="tb" href="{{ $wa }}" target="_blank" rel="noopener">Hubungi lewat WhatsApp</a>@endif
    @if ($cfg['foto_depan'])<img src="{{ \App\Support\Tenant::gambar($cfg['foto_depan']) }}" alt="{{ $klinik['nama'] }}">@endif
</div></div>

@if ($cfg['layanan'])
<section><div class="w"><h2>Layanan</h2><div class="k">
    @foreach ($cfg['layanan'] as $s)<div><h3>{{ $s['judul'] }}</h3><p>{{ $s['teks'] ?? '' }}</p></div>@endforeach
</div></div></section>
@endif

@if ($dokter->isNotEmpty())
<section><div class="w"><h2>Dokter</h2><div class="k">
    @foreach ($dokter as $d)
        <div><h3>{{ $d['nama'] }}</h3><p>{{ $d['peran'] }}</p>
            @if ($d['jadwal'])<ul>@foreach ($d['jadwal'] as $j)<li>{{ $j }}</li>@endforeach</ul>@endif</div>
    @endforeach
</div></div></section>
@endif

@if ($klinik['alamat'] || $klinik['telepon'] || $cfg['jam_buka'])
<section><div class="w"><h2>Lokasi dan jam buka</h2><dl>
    @if ($klinik['alamat'])<dt>Alamat</dt><dd>{{ $klinik['alamat'] }}<br><a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($klinik['maps_query'] ?: $klinik['nama']) }}" target="_blank" rel="noopener">Buka di peta</a></dd>@endif
    @if ($klinik['telepon'])<dt>Telepon</dt><dd>{{ $klinik['telepon'] }}</dd>@endif
    @foreach ($cfg['jam_buka'] as [$label, $jam])<dt>{{ $label }}</dt><dd>{{ $jam }}</dd>@endforeach
</dl></div></section>
@endif

@if ($artikel->isNotEmpty())
<section><div class="w"><h2>Artikel</h2><div class="k">
    @foreach ($artikel as $a)<div><h3><a href="{{ url('/artikel/' . $a->slug) }}">{{ $a->title }}</a></h3></div>@endforeach
</div></div></section>
@endif

<footer><div class="w">© {{ date('Y') }} {{ $klinik['nama'] }} · <a href="{{ url('/staf') }}">Login Staf</a></div></footer>
</body>
</html>
