@extends('inventory.layouts.app')

@section('header', 'Retur dari Pasien')

@section('content')
    <form action="{{ route('inventory.retur.store-pasien') }}" method="POST" id="form-retur">
        @csrf
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">Pengajuan Retur Obat dari Pasien</h3>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        @foreach ($errors->all() as $e)
                            <div>{{ $e }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-2 mb-3">
                        <label>Tanggal</label>
                        <input type="date" name="tgl_retur" class="form-control" value="{{ old('tgl_retur', now()->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4 mb-3 position-relative">
                        <label>Transaksi Penjualan Asal</label>
                        <input type="text" id="cari-trx" class="form-control" autocomplete="off"
                            placeholder="Ketik no transaksi / nama pasien (90 hari terakhir)">
                        <input type="hidden" name="kd_trkasir_asal" id="kd_trkasir_asal" value="{{ old('kd_trkasir_asal') }}">
                        <div id="hasil-trx" class="list-group position-absolute w-100 shadow" style="z-index: 1050; max-height: 300px; overflow-y: auto;"></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Kembalikan ke Lokasi</label>
                        <select name="id_lokasi" class="form-select">
                            @foreach ($lokasi as $l)
                                <option value="{{ $l->id_lokasi }}" @selected(old('id_lokasi', $lokasiDefault) == $l->id_lokasi)>
                                    {{ $l->kd_lokasi }} - {{ $l->nm_lokasi }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Alasan Retur</label>
                        <input type="text" name="alasan" class="form-control" list="daftar-alasan" required maxlength="255"
                            value="{{ old('alasan') }}" placeholder="pilih atau ketik alasan">
                        <datalist id="daftar-alasan">
                            @foreach (\App\Models\Retur::ALASAN as $a)
                                <option value="{{ $a }}">
                            @endforeach
                        </datalist>
                    </div>
                </div>

                <div id="info-trx" class="alert alert-light border d-none"></div>

                <table class="table table-sm table-bordered" id="tabel">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Batch / ED</th>
                            <th class="text-end">Qty Dibeli</th>
                            <th class="text-end">Bisa Diretur</th>
                            <th class="text-end">Harga Net</th>
                            <th style="width: 130px">Qty Retur</th>
                            <th class="text-end" style="width: 130px">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="7" class="text-center text-muted">Pilih transaksi penjualan terlebih dahulu.</td></tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="6" class="text-end">Total Uang Dikembalikan</th>
                            <th class="text-end" id="total">0</th>
                        </tr>
                    </tfoot>
                </table>
                <small class="text-muted">
                    Harga net = harga yang benar-benar dibayar pasien (sudah termasuk diskon per item).
                    Obat yang dikembalikan masuk lagi ke stok lokasi yang dipilih dengan batch yang sama.
                </small>
            </div>
            <div class="card-footer">
                <a href="{{ route('inventory.retur.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Ajukan Retur</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            const urlCari = @json(route('inventory.retur.penjualan-cari'));
            const urlDetail = @json(route('inventory.retur.penjualan-detail'));
            const input = document.getElementById('cari-trx');
            const hasil = document.getElementById('hasil-trx');
            const hidden = document.getElementById('kd_trkasir_asal');
            const info = document.getElementById('info-trx');
            const tbody = document.querySelector('#tabel tbody');
            let timer = null;
            const fmt = n => Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            const tgl = d => d ? String(d).substring(0, 10).split('-').reverse().join('-') : '-';

            function hitung() {
                let total = 0;
                tbody.querySelectorAll('tr.item').forEach(tr => {
                    const q = parseFloat(tr.querySelector('.qty').value) || 0;
                    const h = parseFloat(tr.dataset.harga) || 0;
                    tr.querySelector('.sub').textContent = fmt(q * h);
                    total += q * h;
                });
                document.getElementById('total').textContent = fmt(total);
            }

            async function muat(kd) {
                const res = await fetch(`${urlDetail}?kd=${encodeURIComponent(kd)}`, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) { alert('Transaksi tidak ditemukan.'); return; }
                const data = await res.json();
                hidden.value = kd;
                input.value = kd;
                info.classList.remove('d-none');
                info.innerHTML = `<b>${esc(data.header.kd_trkasir)}</b> &middot; ${tgl(data.header.tgl_trkasir)} &middot;
                    Pasien: <b>${esc(data.header.nm_pelanggan || '-')}</b> &middot; Total: Rp ${fmt(data.header.ttl_trkasir)}
                    &middot; Kasir: ${esc(data.header.petugas)}`;
                tbody.innerHTML = '';
                if (!data.items.length) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Tidak ada item.</td></tr>';
                }
                data.items.forEach(it => {
                    const tr = document.createElement('tr');
                    tr.className = 'item';
                    tr.dataset.harga = it.harga;
                    tr.innerHTML = `
                        <td>${esc(it.nm_barang)}<br><small class="text-muted">${esc(it.kd_barang)}</small></td>
                        <td class="small">${esc(it.no_batch || '-')} / ${tgl(it.exp_date)}</td>
                        <td class="text-end">${fmt(it.qty_jual)} ${esc(it.satuan)}</td>
                        <td class="text-end ${it.sisa <= 0 ? 'text-muted' : ''}">${fmt(it.sisa)}</td>
                        <td class="text-end">${fmt(it.harga)}</td>
                        <td><input type="number" step="any" min="0" max="${it.sisa}" ${it.sisa <= 0 ? 'disabled' : ''}
                            name="qty[${it.id_dtrkasir}]" class="form-control form-control-sm qty" value="0"></td>
                        <td class="text-end sub">0</td>`;
                    tr.querySelector('.qty').addEventListener('input', hitung);
                    tbody.appendChild(tr);
                });
                hitung();
            }

            input.addEventListener('input', () => {
                clearTimeout(timer);
                const q = input.value.trim();
                timer = setTimeout(async () => {
                    const res = await fetch(`${urlCari}?q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    hasil.innerHTML = data.length ? '' : '<div class="list-group-item text-muted">Tidak ditemukan</div>';
                    data.forEach(t => {
                        const a = document.createElement('a');
                        a.href = 'javascript:void(0)';
                        a.className = 'list-group-item list-group-item-action';
                        a.innerHTML = `<b>${esc(t.kd_trkasir)}</b> <small>${tgl(t.tgl_trkasir)}</small><br>
                            <small>${esc(t.nm_pelanggan || '-')} &middot; Rp ${fmt(t.ttl_trkasir)}</small>`;
                        a.addEventListener('click', () => { hasil.innerHTML = ''; muat(t.kd_trkasir); });
                        hasil.appendChild(a);
                    });
                }, 300);
            });
            input.addEventListener('focus', () => input.dispatchEvent(new Event('input')));
            input.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
            document.addEventListener('click', e => { if (!hasil.contains(e.target) && e.target !== input) hasil.innerHTML = ''; });

            if (hidden.value) { muat(hidden.value); }
        })();
    </script>
@endpush
