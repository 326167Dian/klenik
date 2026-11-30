@extends('inventory.layouts.app')

@section('header', 'Buat Permintaan Distribusi')

@section('content')
    <form action="{{ route('inventory.distribusi.store') }}" method="POST" id="form-distribusi">
        @csrf
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">Permintaan Distribusi Stok</h3>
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
                        <input type="date" name="tgl_distribusi" class="form-control"
                            value="{{ old('tgl_distribusi', now()->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Dari Lokasi (asal)</label>
                        <select name="id_lokasi_asal" id="asal" class="form-select">
                            @foreach ($lokasi as $l)
                                <option value="{{ $l->id_lokasi }}" @selected(old('id_lokasi_asal', $asalDefault) == $l->id_lokasi)>
                                    {{ $l->kd_lokasi }} - {{ $l->nm_lokasi }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Ke Lokasi (tujuan)</label>
                        <select name="id_lokasi_tujuan" class="form-select">
                            @foreach ($lokasi as $l)
                                <option value="{{ $l->id_lokasi }}" @selected(old('id_lokasi_tujuan', $tujuanDefault) == $l->id_lokasi)>
                                    {{ $l->kd_lokasi }} - {{ $l->nm_lokasi }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Catatan</label>
                        <input type="text" name="catatan" class="form-control" value="{{ old('catatan') }}"
                            placeholder="mis. stok depo menipis">
                    </div>
                </div>

                <div class="position-relative mb-3">
                    <label>Tambah Barang</label>
                    <input type="text" id="cari-barang" class="form-control" autocomplete="off"
                        placeholder="Ketik minimal 2 huruf nama / kode barang...">
                    <div id="hasil-cari" class="list-group position-absolute w-100 shadow" style="z-index: 1050; max-height: 320px; overflow-y: auto;"></div>
                </div>

                <table class="table table-sm table-bordered" id="tabel-item">
                    <thead>
                        <tr>
                            <th style="width: 40px">No</th>
                            <th>Barang</th>
                            <th style="width: 120px" class="text-end">Stok di Asal</th>
                            <th style="width: 140px">Qty Diminta</th>
                            <th style="width: 90px">Satuan</th>
                            <th>Keterangan</th>
                            <th style="width: 50px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="baris-kosong">
                            <td colspan="7" class="text-center text-muted">Belum ada barang.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex align-items-center gap-3 flex-wrap">
                <a href="{{ route('inventory.distribusi.index') }}" class="btn btn-secondary">Kembali</a>
                @if ($admin->isApoteker())
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="kirim_langsung" value="1" id="kirim_langsung"
                            @checked(old('kirim_langsung'))>
                        <label class="form-check-label" for="kirim_langsung">
                            <b>Kirim langsung</b> (tanpa permintaan, stok langsung dipindahkan sesuai qty)
                        </label>
                    </div>
                @endif
                <button type="submit" class="btn btn-primary" id="btn-simpan">Ajukan Permintaan</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            const urlCari = @json(route('inventory.distribusi.barang-search'));
            const input = document.getElementById('cari-barang');
            const hasil = document.getElementById('hasil-cari');
            const tbody = document.querySelector('#tabel-item tbody');
            const asal = document.getElementById('asal');
            let idx = 0, timer = null;

            const fmt = n => Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

            function nomori() {
                const rows = tbody.querySelectorAll('tr.item');
                rows.forEach((tr, i) => tr.querySelector('.no').textContent = i + 1);
                tbody.querySelector('.baris-kosong').style.display = rows.length ? 'none' : '';
            }

            function tambah(b) {
                if (tbody.querySelector(`tr[data-kd="${CSS.escape(b.kd_barang)}"]`)) {
                    alert(b.nm_barang + ' sudah ada di daftar.');
                    return;
                }
                const i = idx++;
                const tr = document.createElement('tr');
                tr.className = 'item';
                tr.dataset.kd = b.kd_barang;
                tr.innerHTML = `
                    <td class="no"></td>
                    <td>${esc(b.nm_barang)}<br><small class="text-muted">${esc(b.kd_barang)}</small>
                        <input type="hidden" name="items[${i}][kd_barang]" value="${esc(b.kd_barang)}"></td>
                    <td class="text-end ${b.saldo <= 0 ? 'text-danger' : ''}">${fmt(b.saldo)}</td>
                    <td><input type="number" step="any" min="0.01" required name="items[${i}][qty]" class="form-control form-control-sm"></td>
                    <td>${esc(b.sat_barang)}</td>
                    <td><input type="text" maxlength="255" name="items[${i}][keterangan]" class="form-control form-control-sm"></td>
                    <td><button type="button" class="btn btn-danger btn-sm hapus">&times;</button></td>`;
                tr.querySelector('.hapus').addEventListener('click', () => { tr.remove(); nomori(); });
                tbody.appendChild(tr);
                nomori();
                tr.querySelector('input[type=number]').focus();
            }

            input.addEventListener('input', () => {
                clearTimeout(timer);
                const q = input.value.trim();
                if (q.length < 2) { hasil.innerHTML = ''; return; }
                timer = setTimeout(async () => {
                    const res = await fetch(`${urlCari}?q=${encodeURIComponent(q)}&asal=${asal.value}`, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    hasil.innerHTML = data.length ? '' : '<div class="list-group-item text-muted">Tidak ditemukan</div>';
                    data.forEach(b => {
                        const a = document.createElement('a');
                        a.href = 'javascript:void(0)';
                        a.className = 'list-group-item list-group-item-action d-flex justify-content-between';
                        a.innerHTML = `<span>${esc(b.nm_barang)}</span><span class="${b.saldo > 0 ? 'text-success' : 'text-danger'}">stok asal: ${fmt(b.saldo)} ${esc(b.sat_barang)}</span>`;
                        a.addEventListener('click', () => { hasil.innerHTML = ''; input.value = ''; tambah(b); });
                        hasil.appendChild(a);
                    });
                }, 300);
            });

            document.addEventListener('click', e => { if (!hasil.contains(e.target) && e.target !== input) hasil.innerHTML = ''; });
            input.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
            asal.addEventListener('change', () => {
                if (tbody.querySelectorAll('tr.item').length) {
                    alert('Lokasi asal diganti. Kolom "Stok di Asal" pada barang yang sudah dipilih masih menunjukkan lokasi sebelumnya; saldo final dicek saat diproses apoteker.');
                }
            });
            const kl = document.getElementById('kirim_langsung');
            const btn = document.getElementById('btn-simpan');
            if (kl) {
                const ubah = () => btn.textContent = kl.checked ? 'Kirim Sekarang' : 'Ajukan Permintaan';
                kl.addEventListener('change', ubah);
                ubah();
                document.getElementById('form-distribusi').addEventListener('submit', e => {
                    if (kl.checked && !confirm('Kirim langsung? Stok akan segera dipindahkan dari lokasi asal ke tujuan (batch FEFO).')) {
                        e.preventDefault();
                    }
                });
            }
            nomori();
        })();
    </script>
@endpush
