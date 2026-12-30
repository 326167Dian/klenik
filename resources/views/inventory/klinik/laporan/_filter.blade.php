{{-- $route, $extra (blade fields) --}}
<div class="no-print mb-3">
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link @if (request()->routeIs('inventory.lapklinik.kunjungan')) active @endif" href="{{ route('inventory.lapklinik.kunjungan', ['awal' => $awal, 'akhir' => $akhir]) }}">Kunjungan</a></li>
        <li class="nav-item"><a class="nav-link @if (request()->routeIs('inventory.lapklinik.penyakit')) active @endif" href="{{ route('inventory.lapklinik.penyakit', ['awal' => $awal, 'akhir' => $akhir]) }}">10 Besar Penyakit</a></li>
        <li class="nav-item"><a class="nav-link @if (request()->routeIs('inventory.lapklinik.pendapatan')) active @endif" href="{{ route('inventory.lapklinik.pendapatan', ['awal' => $awal, 'akhir' => $akhir]) }}">Pendapatan</a></li>
        @if (\App\Models\Fitur::isPenyalinanAktif() || request()->routeIs('inventory.lapklinik.selisih-tarif'))
            <li class="nav-item"><a class="nav-link @if (request()->routeIs('inventory.lapklinik.selisih-tarif')) active @endif" href="{{ route('inventory.lapklinik.selisih-tarif', ['awal' => $awal, 'akhir' => $akhir]) }}">Selisih Tarif</a></li>
        @endif
    </ul>
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-2"><label class="form-label small mb-0">Dari</label><input type="date" name="awal" value="{{ $awal }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small mb-0">Sampai</label><input type="date" name="akhir" value="{{ $akhir }}" class="form-control form-control-sm"></div>
        @isset($extra){!! $extra !!}@endisset
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-sm btn-secondary">Tampilkan</button>
            <a href="{{ request()->fullUrlWithQuery(['cetak' => 1]) }}" target="_blank" class="btn btn-sm btn-outline-primary">Cetak</a>
        </div>
    </form>
</div>
