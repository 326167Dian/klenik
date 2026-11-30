@extends('inventory.layouts.app')

@section('header', 'Catat Pemakaian BHP')

@section('content')
    <form action="{{ route('inventory.bhp.store') }}" method="POST" id="form-bhp">
        @csrf
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">Pemakaian BHP / Alkes</h3>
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
                        <input type="date" name="tgl_pemakaian" class="form-control" value="{{ old('tgl_pemakaian', now()->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Ruangan / Lokasi</label>
                        <select name="id_lokasi" id="lokasi" class="form-select">
                            @foreach ($lokasi as $l)
                                <option value="{{ $l->id_lokasi }}" @selected(old('id_lokasi', $lokasiDefault) == $l->id_lokasi)>
                                    {{ $l->kd_lokasi }} - {{ $l->nm_lokasi }} ({{ \App\Models\Lokasi::JENIS[$l->jenis] ?? $l->jenis }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Paket BHP (opsional)</label>
                        <select name="id_paket_bhp" id="paket" class="form-select">
                            <option value="">-- tanpa paket --</option>
                            @foreach ($paket as $pk)
                                <option value="{{ $pk->id_paket_bhp }}" @selected(old('id_paket_bhp') == $pk->id_paket_bhp)>{{ $pk->nm_paket }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Nama Tindakan</label>
                        <input type="text" name="nm_tindakan" id="nm_tindakan" maxlength="150" class="form-control"
                            value="{{ old('nm_tindakan') }}" placeholder="otomatis dari paket bila kosong">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label>No RM</label>
                        <input type="text" name="no_rm" maxlength="30" class="form-control" value="{{ old('no_rm') }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Nama Pasien</label>
                        <input type="text" name="nm_pasien" maxlength="100" class="form-control" value="{{ old('nm_pasien') }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Keterangan</label>
                        <input type="text" name="keterangan" maxlength="255" class="form-control" value="{{ old('keterangan') }}">
                    </div>
                </div>

                <div class="position-relative mb-3">
                    <label>Tambah Barang</label>
                    <input type="text" id="cari" class="form-control" autocomplete="off" placeholder="Ketik minimal 2 huruf nama / kode barang...">
                    <div id="hasil" class="list-group position-absolute w-100 shadow" style="z-index: 1050; max-height: 320px; overflow-y: auto;"></div>
                </div>

                <table class="table table-sm table-bordered" id="tabel">
                    <thead>
                        <tr>
                            <th style="width: 40px">No</th>
                            <th>Barang</th>
                            <th class="text-end" style="width: 130px">Stok Ruangan</th>
                            <th style="width: 130px">Qty Pakai</th>
                            <th>Satuan</th>
                            <th class="text-end" style="width: 120px">HPP</th>
                            <th class="text-end" style="width: 130px">Subtotal</th>
                            <th style="width: 50px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="kosong"><td colspan="8" class="text-center text-muted">Belum ada barang. Pilih paket atau cari barang.</td></tr>
                    </tbody>
                    <tfoot>
                        <tr><th colspan="6" class="text-end">Total HPP</th><th class="text-end" id="total">0</th><th></th></tr>
                    </tfoot>
                </table>
                <small class="text-muted">Stok diambil dari ruangan yang dipilih dengan urutan ED terdekat (FEFO). Kalau stok ruangan kurang,
                    minta distribusi dari gudang/depo dulu.</small>
            </div>
            <div class="card-footer">
                <a href="{{ route('inventory.bhp.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Simpan Pemakaian</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            const urlCari = @json(route('inventory.bhp.barang-search'));
            const urlPaket = @json(route('inventory.bhp.paket.items', ['paket' => '__ID__']));
            const input = document.getElementById('cari');
            const hasil = document.getElementById('hasil');
            const tbody = document.querySelector('#tabel tbody');
            const lokasi = document.getElementById('lokasi');
            const paket = document.getElementById('paket');
            let idx = 0, timer = null;
            const fmt = n => Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

            function hitung() {
                let total = 0;
                tbody.querySelectorAll('tr.item').forEach((tr, i) => {
                    tr.querySelector('.no').textContent = i + 1;
                    const q = parseFloat(tr.querySelector('.qty').value) || 0;
                    const sub = q * parseFloat(tr.dataset.hpp || 0);
                    tr.querySelector('.sub').textContent = fmt(sub);
                    const stok = parseFloat(tr.dataset.saldo || 0);
                    tr.querySelector('.stok').classList.toggle('text-danger', q > stok);
                    tr.querySelector('.stok').classList.toggle('fw-bold', q > stok);
                    total += sub;
                });
                document.getElementById('total').textContent = fmt(total);
                tbody.querySelector('.kosong').style.display = tbody.querySelectorAll('tr.item').length ? 'none' : '';
            }

            function tambah(b, qty = '') {
                let tr = tbody.querySelector(`tr[data-kd="${CSS.escape(b.kd_barang)}"]`);
                if (tr) {
                    const q = tr.querySelector('.qty');
                    q.value = (parseFloat(q.value) || 0) + (parseFloat(qty) || 0) || q.value;
                    hitung();
                    return;
                }
                const i = idx++;
                tr = document.createElement('tr');
                tr.className = 'item';
                tr.dataset.kd = b.kd_barang;
                tr.dataset.hpp = b.hpp;
                tr.dataset.saldo = b.saldo;
                tr.innerHTML = `
                    <td class="no"></td>
                    <td>${esc(b.nm_barang)}<br><small class="text-muted">${esc(b.kd_barang)}</small>
                        <input type="hidden" name="items[${i}][kd_barang]" value="${esc(b.kd_barang)}"></td>
                    <td class="text-end stok">${fmt(b.saldo)}</td>
                    <td><input type="number" step="any" min="0.01" required name="items[${i}][qty]" value="${qty}" class="form-control form-control-sm qty"></td>
                    <td>${esc(b.sat_barang)}</td>
                    <td class="text-end">${fmt(b.hpp)}</td>
                    <td class="text-end sub">0</td>
                    <td><button type="button" class="btn btn-danger btn-sm hapus">&times;</button></td>`;
                tr.querySelector('.hapus').addEventListener('click', () => { tr.remove(); hitung(); });
                tr.querySelector('.qty').addEventListener('input', hitung);
                tbody.appendChild(tr);
                hitung();
                if (qty === '') tr.querySelector('.qty').focus();
            }

            paket.addEventListener('change', async () => {
                if (!paket.value) return;
                const res = await fetch(urlPaket.replace('__ID__', paket.value) + '?lokasi=' + lokasi.value, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                data.forEach(b => tambah(b, b.qty));
                const nm = document.getElementById('nm_tindakan');
                if (!nm.value) nm.value = paket.options[paket.selectedIndex].text;
            });

            input.addEventListener('input', () => {
                clearTimeout(timer);
                const q = input.value.trim();
                if (q.length < 2) { hasil.innerHTML = ''; return; }
                timer = setTimeout(async () => {
                    const res = await fetch(`${urlCari}?q=${encodeURIComponent(q)}&lokasi=${lokasi.value}`, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    hasil.innerHTML = data.length ? '' : '<div class="list-group-item text-muted">Tidak ditemukan</div>';
                    data.forEach(b => {
                        const a = document.createElement('a');
                        a.href = 'javascript:void(0)';
                        a.className = 'list-group-item list-group-item-action d-flex justify-content-between';
                        a.innerHTML = `<span>${esc(b.nm_barang)}</span><span class="${b.saldo > 0 ? 'text-success' : 'text-danger'}">stok ruangan: ${fmt(b.saldo)} ${esc(b.sat_barang)}</span>`;
                        a.addEventListener('click', () => { hasil.innerHTML = ''; input.value = ''; tambah(b); });
                        hasil.appendChild(a);
                    });
                }, 300);
            });
            document.addEventListener('click', e => { if (!hasil.contains(e.target) && e.target !== input) hasil.innerHTML = ''; });
            input.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
            lokasi.addEventListener('change', () => {
                if (tbody.querySelectorAll('tr.item').length && confirm('Ruangan diganti. Kosongkan daftar barang (stok ruangan berbeda)?')) {
                    tbody.querySelectorAll('tr.item').forEach(tr => tr.remove());
                    paket.value = '';
                    hitung();
                }
            });
            hitung();
        })();
    </script>
@endpush
