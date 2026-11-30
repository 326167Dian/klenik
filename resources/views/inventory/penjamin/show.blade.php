@extends('inventory.layouts.app')

@section('header', 'Harga ' . $p->nm_penjamin)

@php
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
    $pct = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
@endphp

@section('content')
    {{-- Ringkasan --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">
                {{ $p->kd_penjamin }} &mdash; {{ $p->nm_penjamin }}
                <span class="badge bg-{{ $p->aktif ? 'success' : 'secondary' }} ms-2">{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</span>
            </h3>
            <div>
                <a href="{{ route('inventory.penjamin.edit', $p->id_penjamin) }}" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>
                <a href="{{ route('inventory.penjamin.cetak', $p->id_penjamin) }}" target="_blank" class="btn btn-sm btn-success">
                    <i class="feather icon-printer"></i> Cetak Daftar Harga
                </a>
                <a href="{{ route('inventory.penjamin.index') }}" class="btn btn-sm btn-light">Kembali</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><small class="text-muted d-block">Jenis</small>{{ \App\Models\Penjamin::JENIS[$p->jenis] }}</div>
                <div class="col-md-3"><small class="text-muted d-block">Rumus Default</small>
                    {{ \App\Models\Penjamin::DASAR[$p->dasar_harga] }} {{ $p->margin_persen >= 0 ? '+' : '' }}{{ $pct($p->margin_persen) }}%
                    {{ $p->pembulatan > 1 ? '(bulat ' . $rp($p->pembulatan) . ')' : '' }}
                </div>
                <div class="col-md-2"><small class="text-muted d-block">Ditanggung</small>{{ $pct($p->ditanggung_persen) }}%</div>
                <div class="col-md-4"><small class="text-muted d-block">Kontrak</small>
                    {{ $p->no_kontrak ?: '-' }}
                    @if ($p->kontrak_sampai)
                        <span class="{{ $p->kontrakHabis() ? 'text-danger fw-bold' : '' }}">s/d {{ $p->kontrak_sampai->format('d-m-Y') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Margin per jenis obat --}}
        <div class="col-lg-5" id="margin">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title mb-0">Margin per Jenis Obat</h3>
                </div>
                <form action="{{ route('inventory.penjamin.margin', $p->id_penjamin) }}" method="POST">
                    @csrf
                    <div class="card-body" style="max-height: 460px; overflow-y: auto;">
                        <small class="text-muted d-block mb-2">
                            Kosongkan untuk memakai margin default ({{ $pct($p->margin_persen) }}%).
                            Dasar: {{ \App\Models\Penjamin::DASAR[$p->dasar_harga] }}.
                        </small>
                        <table class="table table-sm table-bordered mb-0">
                            <thead>
                                <tr><th>Jenis Obat</th><th class="text-end">Item</th><th style="width: 130px">Margin %</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($jenisList as $j)
                                    <tr>
                                        <td>{{ $j->jenisobat !== '' ? $j->jenisobat : '(tanpa jenis)' }}</td>
                                        <td class="text-end">{{ $j->jml }}</td>
                                        <td>
                                            <input type="number" step="any" class="form-control form-control-sm text-end"
                                                name="margin[{{ $j->jenisobat }}]" value="{{ $margin[$j->jenisobat] ?? '' }}"
                                                placeholder="{{ $pct($p->margin_persen) }}">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Margin</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Harga khusus per barang --}}
        <div class="col-lg-7" id="khusus">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title mb-0">Harga Khusus per Barang</h3>
                </div>
                <div class="card-body">
                    <small class="text-muted d-block mb-2">
                        Harga khusus mengalahkan rumus margin. Cocok untuk harga e-katalog, PRB BPJS, atau harga kontrak asuransi.
                    </small>
                    <form action="{{ route('inventory.penjamin.harga-khusus', $p->id_penjamin) }}" method="POST" class="row g-2 mb-3">
                        @csrf
                        <div class="col-md-6 position-relative">
                            <input type="text" id="cari-barang" class="form-control form-control-sm" autocomplete="off"
                                placeholder="Cari barang (min. 2 huruf)">
                            <input type="hidden" name="kd_barang" id="kd_barang">
                            <div id="hasil-barang" class="list-group position-absolute w-100 shadow" style="z-index: 1050; max-height: 280px; overflow-y: auto;"></div>
                            <small class="text-muted" id="info-barang"></small>
                        </div>
                        <div class="col-md-2">
                            <input type="number" step="any" min="0" name="harga" id="harga-khusus" required class="form-control form-control-sm" placeholder="Harga">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="keterangan" maxlength="255" class="form-control form-control-sm" placeholder="Ket.">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Simpan</button>
                        </div>
                    </form>

                    <div style="max-height: 340px; overflow-y: auto;">
                        <table class="table table-sm table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th>Barang</th>
                                    <th class="text-end">HPP</th>
                                    <th class="text-end">Harga Umum</th>
                                    <th class="text-end">Harga Khusus</th>
                                    <th>Ket.</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($khusus as $k)
                                    <tr>
                                        <td>{{ $k->barang->nm_barang ?? $k->kd_barang }}</td>
                                        <td class="text-end">{{ $rp($k->barang->hrgsat_barang ?? 0) }}</td>
                                        <td class="text-end">{{ $rp($k->barang->hrgjual_barang ?? 0) }}</td>
                                        <td class="text-end fw-bold">{{ $rp($k->harga) }}</td>
                                        <td class="small">{{ $k->keterangan }}</td>
                                        <td>
                                            <form action="{{ route('inventory.penjamin.harga-khusus.hapus', [$p->id_penjamin, $k->id_harga_penjamin]) }}"
                                                method="POST" onsubmit="return confirm('Hapus harga khusus ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-danger btn-sm py-0">&times;</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted">Belum ada harga khusus.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Daftar harga --}}
    <div class="card" id="daftar">
        <div class="card-header">
            <h3 class="card-title mb-0">Daftar Harga Obat untuk {{ $p->nm_penjamin }}</h3>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3" action="{{ route('inventory.penjamin.show', $p->id_penjamin) }}#daftar">
                <div class="col-md-5">
                    <input type="text" name="q" value="{{ $cari }}" class="form-control form-control-sm" placeholder="Cari nama / kode barang">
                </div>
                <div class="col-md-3 d-flex align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="stok" value="1" id="stok" @checked(request('stok') === '1')>
                        <label class="form-check-label" for="stok">Hanya yang ada stok</label>
                    </div>
                </div>
                <div class="col-md-4"><button class="btn btn-sm btn-primary">Cari</button></div>
            </form>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Jenis</th>
                            <th class="text-end">HPP</th>
                            <th class="text-end">Harga Umum</th>
                            <th class="text-end">Harga {{ $p->kd_penjamin }}</th>
                            <th>Sumber</th>
                            <th class="text-end">Ditanggung</th>
                            <th class="text-end">Bayar Pasien</th>
                            <th class="text-end">Margin thd HPP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftar as $row)
                            @php
                                $b = $row['b']; $h = $row['h'];
                                $hpp = (float) $b->hrgsat_barang;
                                $mg = $hpp > 0 ? ($h['harga'] - $hpp) / $hpp * 100 : null;
                            @endphp
                            <tr>
                                <td>{{ $b->nm_barang }}<br><small class="text-muted">{{ $b->kd_barang }} &middot; stok {{ $pct($b->stok_barang) }} {{ $b->sat_barang }}</small></td>
                                <td class="small">{{ $b->jenisobat }}</td>
                                <td class="text-end">{{ $rp($hpp) }}</td>
                                <td class="text-end">{{ $rp($b->hrgjual_barang) }}</td>
                                <td class="text-end fw-bold">{{ $rp($h['harga']) }}</td>
                                <td class="small">
                                    <span class="badge {{ $h['sumber'] === 'khusus' ? 'bg-info text-white' : ($h['sumber'] === 'margin jenis' ? 'bg-primary text-white' : 'bg-light text-dark border') }}">{{ $h['sumber'] }}</span>
                                    @if ($h['margin'] !== null) {{ $pct($h['margin']) }}% @endif
                                </td>
                                <td class="text-end">{{ $rp($h['ditanggung']) }}</td>
                                <td class="text-end">{{ $rp($h['dibayar_pasien']) }}</td>
                                <td class="text-end {{ $mg !== null && $mg < 0 ? 'text-danger fw-bold' : '' }}">
                                    {{ $mg === null ? '-' : $pct(round($mg, 1)) . '%' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted">Tidak ada barang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $barang->fragment('daftar')->links('pagination::bootstrap-5') }}
            <small class="text-muted">Margin thd HPP berwarna merah = harga penjamin di bawah HPP (rugi).</small>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const url = @json(route('inventory.penjamin.barang-search', $p->id_penjamin));
            const input = document.getElementById('cari-barang');
            const hasil = document.getElementById('hasil-barang');
            let timer = null;
            const rp = n => Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

            input.addEventListener('input', () => {
                clearTimeout(timer);
                document.getElementById('kd_barang').value = '';
                const q = input.value.trim();
                if (q.length < 2) { hasil.innerHTML = ''; return; }
                timer = setTimeout(async () => {
                    const res = await fetch(`${url}?q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    hasil.innerHTML = data.length ? '' : '<div class="list-group-item text-muted">Tidak ditemukan</div>';
                    data.forEach(b => {
                        const a = document.createElement('a');
                        a.href = 'javascript:void(0)';
                        a.className = 'list-group-item list-group-item-action small';
                        a.innerHTML = `${esc(b.nm_barang)} <span class="text-muted">HPP ${rp(b.hpp)} &middot; Umum ${rp(b.harga_umum)} &middot; Rumus ${rp(b.harga_rumus)}</span>`;
                        a.addEventListener('click', () => {
                            hasil.innerHTML = '';
                            input.value = b.nm_barang;
                            document.getElementById('kd_barang').value = b.kd_barang;
                            document.getElementById('info-barang').textContent = `HPP ${rp(b.hpp)} · Umum ${rp(b.harga_umum)} · Rumus saat ini ${rp(b.harga_rumus)}`;
                            const h = document.getElementById('harga-khusus');
                            h.value = b.harga_rumus;
                            h.focus();
                            h.select();
                        });
                        hasil.appendChild(a);
                    });
                }, 300);
            });
            document.addEventListener('click', e => { if (!hasil.contains(e.target) && e.target !== input) hasil.innerHTML = ''; });
            input.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
        })();
    </script>
@endpush
