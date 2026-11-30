@extends('inventory.layouts.app')

@section('header', 'Retur ke PBF')

@section('content')
    <form action="{{ route('inventory.retur.store-pbf') }}" method="POST" id="form-retur">
        @csrf
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">Pengajuan Retur Barang ke PBF / Supplier</h3>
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
                    <div class="col-md-4 mb-3">
                        <label>PBF / Supplier</label>
                        <select name="id_supplier" class="form-select" required>
                            <option value="">-- pilih --</option>
                            @foreach ($supplier as $s)
                                <option value="{{ $s->id_supplier }}" @selected(old('id_supplier') == $s->id_supplier)>{{ $s->nm_supplier }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Ambil dari Lokasi</label>
                        <select name="id_lokasi" id="lokasi" class="form-select">
                            @foreach ($lokasi as $l)
                                <option value="{{ $l->id_lokasi }}" @selected(old('id_lokasi', $lokasiDefault) == $l->id_lokasi)>
                                    {{ $l->kd_lokasi }} - {{ $l->nm_lokasi }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>No Faktur Pembelian (opsional)</label>
                        <input type="text" name="no_faktur_ref" class="form-control" value="{{ old('no_faktur_ref') }}" maxlength="100">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Penyelesaian</label>
                        <select name="penyelesaian" class="form-select">
                            @foreach (\App\Models\Retur::PENYELESAIAN as $val => $label)
                                <option value="{{ $val }}" @selected(old('penyelesaian', 'potong_hutang') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8 mb-3">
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

                <div class="position-relative mb-3">
                    <label>Tambah Barang (per batch)</label>
                    <input type="text" id="cari" class="form-control" autocomplete="off"
                        placeholder="Ketik minimal 2 huruf nama barang / kode / no batch...">
                    <div id="hasil" class="list-group position-absolute w-100 shadow" style="z-index: 1050; max-height: 320px; overflow-y: auto;"></div>
                </div>

                <table class="table table-sm table-bordered" id="tabel">
                    <thead>
                        <tr>
                            <th style="width: 40px">No</th>
                            <th>Barang</th>
                            <th>Batch / ED</th>
                            <th class="text-end" style="width: 100px">Stok Batch</th>
                            <th style="width: 120px">Qty Retur</th>
                            <th style="width: 140px">Harga Satuan</th>
                            <th class="text-end" style="width: 130px">Subtotal</th>
                            <th style="width: 50px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="kosong"><td colspan="8" class="text-center text-muted">Belum ada barang.</td></tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="6" class="text-end">Total Nilai Retur</th>
                            <th class="text-end" id="total">0</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
                <small class="text-muted">Harga satuan otomatis diisi HPP barang; sesuaikan dengan harga di faktur PBF bila berbeda.</small>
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
            const url = @json(route('inventory.retur.stok-search'));
            const input = document.getElementById('cari');
            const hasil = document.getElementById('hasil');
            const tbody = document.querySelector('#tabel tbody');
            const lokasi = document.getElementById('lokasi');
            let idx = 0, timer = null;
            const fmt = n => Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            const tgl = d => d ? d.split('-').reverse().join('-') : '-';

            function hitung() {
                let total = 0;
                tbody.querySelectorAll('tr.item').forEach((tr, i) => {
                    tr.querySelector('.no').textContent = i + 1;
                    const q = parseFloat(tr.querySelector('.qty').value) || 0;
                    const h = parseFloat(tr.querySelector('.harga').value) || 0;
                    tr.querySelector('.sub').textContent = fmt(q * h);
                    total += q * h;
                });
                document.getElementById('total').textContent = fmt(total);
                tbody.querySelector('.kosong').style.display = tbody.querySelectorAll('tr.item').length ? 'none' : '';
            }

            function tambah(b) {
                const key = b.kd_barang + '|' + b.no_batch;
                if (tbody.querySelector(`tr[data-key="${CSS.escape(key)}"]`)) { alert('Batch ini sudah ada di daftar.'); return; }
                const i = idx++;
                const tr = document.createElement('tr');
                tr.className = 'item';
                tr.dataset.key = key;
                tr.innerHTML = `
                    <td class="no"></td>
                    <td>${esc(b.nm_barang)}<br><small class="text-muted">${esc(b.kd_barang)}</small>
                        <input type="hidden" name="items[${i}][kd_barang]" value="${esc(b.kd_barang)}">
                        <input type="hidden" name="items[${i}][no_batch]" value="${esc(b.no_batch)}"></td>
                    <td>${esc(b.no_batch)} / ${tgl(b.exp_date)}</td>
                    <td class="text-end">${fmt(b.qty)} ${esc(b.sat_barang)}</td>
                    <td><input type="number" step="any" min="0.01" max="${b.qty}" required name="items[${i}][qty]" class="form-control form-control-sm qty"></td>
                    <td><input type="number" step="any" min="0" required name="items[${i}][harga]" value="${b.harga}" class="form-control form-control-sm harga"></td>
                    <td class="text-end sub">0</td>
                    <td><button type="button" class="btn btn-danger btn-sm hapus">&times;</button></td>`;
                tr.querySelector('.hapus').addEventListener('click', () => { tr.remove(); hitung(); });
                tr.querySelectorAll('input').forEach(el => el.addEventListener('input', hitung));
                tbody.appendChild(tr);
                hitung();
                tr.querySelector('.qty').focus();
            }

            input.addEventListener('input', () => {
                clearTimeout(timer);
                const q = input.value.trim();
                if (q.length < 2) { hasil.innerHTML = ''; return; }
                timer = setTimeout(async () => {
                    const res = await fetch(`${url}?q=${encodeURIComponent(q)}&lokasi=${lokasi.value}`, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    hasil.innerHTML = data.length ? '' : '<div class="list-group-item text-muted">Tidak ada stok yang cocok di lokasi ini</div>';
                    data.forEach(b => {
                        const a = document.createElement('a');
                        a.href = 'javascript:void(0)';
                        a.className = 'list-group-item list-group-item-action d-flex justify-content-between';
                        a.innerHTML = `<span>${esc(b.nm_barang)} <small class="text-muted">batch ${esc(b.no_batch)} / ED ${tgl(b.exp_date)}</small></span>
                                       <span class="text-success">${fmt(b.qty)} ${esc(b.sat_barang)}</span>`;
                        a.addEventListener('click', () => { hasil.innerHTML = ''; input.value = ''; tambah(b); });
                        hasil.appendChild(a);
                    });
                }, 300);
            });
            document.addEventListener('click', e => { if (!hasil.contains(e.target) && e.target !== input) hasil.innerHTML = ''; });
            input.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
            lokasi.addEventListener('change', () => {
                if (tbody.querySelectorAll('tr.item').length && confirm('Lokasi diganti. Kosongkan daftar barang?')) {
                    tbody.querySelectorAll('tr.item').forEach(tr => tr.remove());
                    hitung();
                }
            });
            hitung();
        })();
    </script>
@endpush
