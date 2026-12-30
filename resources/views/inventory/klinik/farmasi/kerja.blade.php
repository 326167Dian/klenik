@extends('inventory.layouts.app')

@section('header', 'Kerja Apoteker')

@section('content')
    @php
        $n = fn ($x) => rtrim(rtrim(number_format((float) $x, 1, ',', '.'), '0'), ',');
        $saring = array_filter(['batas' => $batas, 'target' => $target, 'bulan' => $bulan, 'buffer' => $buffer ? 1 : null]);
        $label = ['pengadaan' => 'Perlu Diadakan', 'depo' => 'Isi Ulang Depo', 'resep' => 'Resep Tak Terlayani', 'kedaluwarsa' => 'Kedaluwarsa'];
    @endphp
    <div class="mb-3"><a href="{{ route('inventory.farmasi.index') }}" class="btn btn-sm btn-secondary">&laquo; Antrean Resep</a></div>

    @if ($menungguTelaah)
        <div class="alert alert-danger py-2"><b>{{ $menungguTelaah }}</b> resep menunggu telaah dan belum bisa dilayani. <a href="{{ route('inventory.farmasi.index', ['status' => 'aktif']) }}">Buka antrean</a></div>
    @endif
    @if ($belumTelaah)
        <div class="alert alert-warning py-2"><b>{{ $belumTelaah }}</b> resep salinan sudah dilayani tetapi belum ditelaah. <a href="{{ route('inventory.farmasi.index', ['status' => 'belum_telaah']) }}">Telaah sekarang</a></div>
    @endif
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <ul class="nav nav-tabs mb-3">
        @foreach ($label as $t => $l)
            <li class="nav-item"><a class="nav-link @if ($tab === $t) active @endif" href="{{ route('inventory.farmasi.kerja', $saring + ['tab' => $t]) }}">{{ $l }} <span class="badge bg-{{ $jumlah[$t] ? 'warning text-dark' : 'secondary' }}">{{ $jumlah[$t] }}</span></a></li>
        @endforeach
    </ul>

    <form method="GET" class="row g-2 align-items-end mb-3">
        <input type="hidden" name="tab" value="{{ $tab }}">
        @if (in_array($tab, ['pengadaan', 'depo']))
            <div class="col-auto"><label class="form-label small mb-0">Dianggap menipis bila cukup untuk</label>
                <div class="input-group input-group-sm"><input type="number" name="batas" min="1" max="60" value="{{ $batas }}" class="form-control"><span class="input-group-text">hari</span></div></div>
        @endif
        @if ($tab === 'pengadaan')
            <div class="col-auto"><label class="form-label small mb-0">Pesan untuk kebutuhan</label>
                <div class="input-group input-group-sm"><input type="number" name="target" min="1" max="180" value="{{ $target }}" class="form-control"><span class="input-group-text">hari</span></div></div>
            <div class="col-auto"><label class="form-label small mb-0">Supplier</label>
                <select name="supplier" class="form-select form-select-sm"><option value="">Semua</option>
                    @foreach ($supplier as $s)<option value="{{ $s->id_supplier }}" @selected($idSupplier === (int) $s->id_supplier)>{{ $s->nm_supplier }}</option>@endforeach
                </select></div>
            <div class="col-auto"><label class="small"><input type="checkbox" name="buffer" value="1" @checked($buffer)> Sertakan barang tanpa pemakaian yang di bawah stok buffer ({{ $tanpaPakai }})</label></div>
        @elseif ($tab === 'kedaluwarsa')
            <div class="col-auto"><label class="form-label small mb-0">Kedaluwarsa dalam</label>
                <div class="input-group input-group-sm"><input type="number" name="bulan" min="1" max="24" value="{{ $bulan }}" class="form-control"><span class="input-group-text">bulan</span></div></div>
        @endif
        @if ($tab !== 'resep')<div class="col-auto"><button class="btn btn-sm btn-secondary">Tampilkan</button></div>@endif
    </form>

    @if ($tab === 'pengadaan')
        <form method="POST" action="{{ route('inventory.farmasi.pesan') }}" id="form-pesan">
            @csrf
            <input type="hidden" name="id_supplier" value="{{ $idSupplier ?: '' }}">
            <div class="card"><div class="card-body">
                <p class="small text-muted mb-2">Kebutuhan dihitung dari penjualan, resep, BHP, dan resep yang tidak terlayani selama {{ $hariData }} hari terakhir. Angka saran hanya perkiraan; ubah sesuai pertimbangan Anda.</p>
                <div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-2">
                    <thead><tr>@if ($bolehPesan)<th><input type="checkbox" id="semua" title="Pilih semua yang ada sarannya"></th>@endif<th>Obat</th><th class="text-end">Stok layak</th><th class="text-end">Butuh / hari</th><th class="text-end">Cukup untuk</th><th class="text-end">Tak terlayani</th><th class="text-end">Sedang dipesan</th><th style="width: 130px">Saran pesan</th></tr></thead>
                    <tbody>
                        @forelse ($data as $r)
                            <tr>
                                @if ($bolehPesan)<td><input type="checkbox" name="pilih[]" value="{{ $r->kd_barang }}" class="pilih" data-saran="{{ $r->saran }}" @checked(in_array($r->kd_barang, old('pilih', [])))></td>@endif
                                <td><b>{{ $r->nm_barang }}</b> @if ($r->kosong)<span class="badge bg-danger">KOSONG</span>@endif
                                    <br><small class="text-muted">{{ $r->jenisobat }}{{ isset($pemasok[$r->id_barang]) ? ' · ' . $pemasok[$r->id_barang]->pluck('nm_supplier')->take(3)->implode(', ') : '' }}</small></td>
                                <td class="text-end">{{ $n($r->layak) }} {{ $r->satuan }}
                                    @if ($r->kedaluwarsa > 0)<br><small class="text-danger">+{{ $n($r->kedaluwarsa) }} kedaluwarsa</small>@endif
                                    @if ($r->stok < 0)<br><small class="text-danger">tercatat {{ $n($r->stok) }}</small>@endif
                                    @if ($r->buffer > 0)<br><small class="text-muted">buffer {{ $n($r->buffer) }}</small>@endif</td>
                                <td class="text-end">{{ $n($r->per_hari) }}</td>
                                <td class="text-end">{{ $r->sisa_hari === null ? '-' : $n($r->sisa_hari) . ' hari' }}</td>
                                <td class="text-end">{{ $r->tak_terlayani ? $n($r->tak_terlayani) : '-' }}</td>
                                <td class="text-end">{{ $r->dipesan ? $n($r->dipesan) : '-' }}@if ($r->draf)<br><small class="text-muted">draf {{ $n($r->draf) }}</small>@endif</td>
                                <td>@if ($bolehPesan)<input type="number" step="any" min="0" name="qty[{{ $r->kd_barang }}]" value="{{ old('qty.' . $r->kd_barang, $r->saran) }}" class="form-control form-control-sm text-end">@else<b>{{ $n($r->saran) }}</b>@endif
                                    @if ($r->konversi > 1)<small class="text-muted">1 {{ $r->sat_grosir }} = {{ $r->konversi }} {{ $r->satuan }}</small>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">Tidak ada obat yang perlu diadakan.</td></tr>
                        @endforelse
                    </tbody>
                </table></div>
                @if ($bolehPesan && $data->isNotEmpty())
                    <button class="btn btn-success" id="btn-pesan">Masukkan ke Draf Pesan Barang</button>
                    <small class="text-muted ms-2">Satu surat pesanan untuk satu supplier. Belum ada yang dipesan sampai Anda menyimpannya di Pesan Barang.</small>
                @elseif (! $bolehPesan)
                    <small class="text-muted">Untuk memesan langsung dari sini, akun Anda perlu menu Pesan Barang.</small>
                @endif
            </div></div>
        </form>
    @elseif ($tab === 'depo')
        <div class="card"><div class="card-body">
            <p class="small text-muted mb-2">Stok di depo menipis, tetapi gudang masih punya. Cukup didistribusikan, tidak perlu dibeli.</p>
            <div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-2">
                <thead><tr><th>Obat</th><th class="text-end">Stok depo</th><th class="text-end">Stok gudang</th><th class="text-end">Butuh / hari</th></tr></thead>
                <tbody>
                    @forelse ($data as $r)
                        <tr><td><b>{{ $r->nm_barang }}</b></td><td class="text-end {{ $r->depo <= 0 ? 'text-danger fw-bold' : '' }}">{{ $n($r->depo) }} {{ $r->satuan }}</td><td class="text-end">{{ $n($r->gudang) }}</td><td class="text-end">{{ $n($r->per_hari) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Stok depo aman.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            @if ($bolehDistribusi && $data->isNotEmpty())<a href="{{ route('inventory.distribusi.create') }}" class="btn btn-sm btn-success">Buat Distribusi</a>@endif
        </div></div>
    @elseif ($tab === 'resep')
        <div class="card"><div class="card-body">
            <p class="small text-muted mb-2">Obat yang diresepkan dalam 30 hari terakhir tetapi tidak diberikan penuh. Bisa menjadi dasar menambah obat atau mengusulkan pengganti ke dokter.</p>
            <div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-0">
                <thead><tr><th>Obat</th><th class="text-end">Jumlah resep</th><th class="text-end">Tidak diberikan</th><th>Terakhir</th><th class="text-end">Stok sekarang</th></tr></thead>
                <tbody>
                    @forelse ($data as $r)
                        @php $s = $stok[$r->kd_barang]->stok ?? 0; @endphp
                        <tr><td><b>{{ $r->nm_barang }}</b></td><td class="text-end">{{ $r->resep }}</td><td class="text-end">{{ $n($r->kurang) }} {{ $r->satuan }}</td><td>{{ \Carbon\Carbon::parse($r->terakhir)->format('d-m-Y') }}</td><td class="text-end {{ $s <= 0 ? 'text-danger fw-bold' : '' }}">{{ $n($s) }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Semua obat resep diberikan penuh.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </div></div>
    @else
        <div class="card"><div class="card-body">
            <p class="small text-muted mb-2">Sisa dihitung dari catatan batch, jadi cocokkan dengan fisik sebelum meretur atau memusnahkan. "Diperkirakan tersisa" adalah jumlah yang belum terpakai saat kedaluwarsa bila pemakaian tetap.</p>
            <div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-0">
                <thead><tr><th>Obat</th><th>Batch</th><th>Kedaluwarsa</th><th class="text-end">Sisa batch</th><th class="text-end">Diperkirakan tersisa</th></tr></thead>
                <tbody>
                    @forelse ($data as $r)
                        <tr class="{{ $r->hari < 0 ? 'table-danger' : ($r->hari <= 90 ? 'table-warning' : '') }}"><td><b>{{ $r->nm_barang }}</b></td><td>{{ $r->no_batch }}</td>
                            <td>{{ \Carbon\Carbon::parse($r->exp_date)->format('d-m-Y') }} <small>({{ $r->hari < 0 ? 'SUDAH LEWAT' : $r->hari . ' hari lagi' }})</small></td>
                            <td class="text-end">{{ $n($r->sisa) }} {{ $r->satuan }}</td><td class="text-end">{{ $n($r->tak_terpakai) }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Tidak ada batch yang mendekati kedaluwarsa.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </div></div>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('form-pesan'), semua = document.getElementById('semua');
    if (!form || !semua) return;
    const kotak = [...form.querySelectorAll('.pilih')];
    semua.addEventListener('change', () => kotak.forEach(k => { k.checked = semua.checked && parseFloat(k.dataset.saran) > 0; }));
    form.addEventListener('submit', e => {
        if (!kotak.some(k => k.checked)) { e.preventDefault(); alert('Centang minimal satu barang.'); return; }
        // hanya kirim baris yang dicentang (daftar panjang bisa melewati batas input PHP)
        kotak.forEach(k => { if (!k.checked) form.elements[`qty[${k.value}]`].disabled = true; });
        document.getElementById('btn-pesan').disabled = true;
    });
    window.addEventListener('pageshow', () => { [...form.elements].forEach(x => { x.disabled = false; }); });
})();
</script>
@endpush
