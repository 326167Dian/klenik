@extends('inventory.layouts.app')

@section('header', $paket->exists ? 'Edit Paket BHP' : 'Tambah Paket BHP')

@section('content')
    <form action="{{ $paket->exists ? route('inventory.bhp.paket.update', $paket->id_paket_bhp) : route('inventory.bhp.paket.store') }}" method="POST">
        @csrf
        @if ($paket->exists)
            @method('PUT')
        @endif
        <div class="card card-primary">
            <div class="card-header"><h3 class="card-title">{{ $paket->exists ? 'Edit ' . $paket->nm_paket : 'Paket BHP Baru' }}</h3></div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <div class="row">
                    <div class="col-md-5 mb-3">
                        <label>Nama Paket / Tindakan</label>
                        <input type="text" name="nm_paket" maxlength="100" required class="form-control" value="{{ old('nm_paket', $paket->nm_paket) }}"
                            placeholder="mis. Rawat luka kecil">
                    </div>
                    <div class="col-md-5 mb-3">
                        <label>Keterangan</label>
                        <input type="text" name="keterangan" maxlength="255" class="form-control" value="{{ old('keterangan', $paket->keterangan) }}">
                    </div>
                    <div class="col-md-2 mb-3 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="aktif" value="1" id="aktif" @checked(old('aktif', $paket->aktif))>
                            <label class="form-check-label" for="aktif">Aktif</label>
                        </div>
                    </div>
                </div>

                <div class="position-relative mb-3">
                    <label>Tambah Barang</label>
                    <input type="text" id="cari" class="form-control" autocomplete="off" placeholder="Ketik minimal 2 huruf nama / kode barang...">
                    <div id="hasil" class="list-group position-absolute w-100 shadow" style="z-index: 1050; max-height: 300px; overflow-y: auto;"></div>
                </div>

                <table class="table table-sm table-bordered" id="tabel">
                    <thead><tr><th>Barang</th><th style="width: 140px">Qty</th><th>Satuan</th><th style="width: 50px"></th></tr></thead>
                    <tbody>
                        <tr class="kosong"><td colspan="4" class="text-center text-muted">Belum ada barang.</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                <a href="{{ route('inventory.bhp.paket.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Simpan Paket</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    @php
        $awal = $paket->exists
            ? $paket->detail->map(fn ($d) => [
                'kd_barang' => $d->kd_barang,
                'nm_barang' => $d->barang->nm_barang ?? $d->kd_barang,
                'sat_barang' => $d->barang->sat_barang ?? '',
                'qty' => $d->qty,
            ])->values()->all()
            : [];
    @endphp
    <script>
        (function () {
            const urlCari = @json(route('inventory.bhp.barang-search'));
            const awal = @json($awal);
            const input = document.getElementById('cari');
            const hasil = document.getElementById('hasil');
            const tbody = document.querySelector('#tabel tbody');
            let idx = 0, timer = null;
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            const cek = () => tbody.querySelector('.kosong').style.display = tbody.querySelectorAll('tr.item').length ? 'none' : '';

            function tambah(b, qty = '') {
                if (tbody.querySelector(`tr[data-kd="${CSS.escape(b.kd_barang)}"]`)) { alert(b.nm_barang + ' sudah ada.'); return; }
                const i = idx++;
                const tr = document.createElement('tr');
                tr.className = 'item';
                tr.dataset.kd = b.kd_barang;
                tr.innerHTML = `
                    <td>${esc(b.nm_barang)}<input type="hidden" name="items[${i}][kd_barang]" value="${esc(b.kd_barang)}"></td>
                    <td><input type="number" step="any" min="0.01" required name="items[${i}][qty]" value="${qty}" class="form-control form-control-sm qty"></td>
                    <td>${esc(b.sat_barang)}</td>
                    <td><button type="button" class="btn btn-danger btn-sm hapus">&times;</button></td>`;
                tr.querySelector('.hapus').addEventListener('click', () => { tr.remove(); cek(); });
                tbody.appendChild(tr);
                cek();
                if (qty === '') tr.querySelector('.qty').focus();
            }

            input.addEventListener('input', () => {
                clearTimeout(timer);
                const q = input.value.trim();
                if (q.length < 2) { hasil.innerHTML = ''; return; }
                timer = setTimeout(async () => {
                    const res = await fetch(`${urlCari}?q=${encodeURIComponent(q)}&lokasi=0`, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    hasil.innerHTML = data.length ? '' : '<div class="list-group-item text-muted">Tidak ditemukan</div>';
                    data.forEach(b => {
                        const a = document.createElement('a');
                        a.href = 'javascript:void(0)';
                        a.className = 'list-group-item list-group-item-action';
                        a.textContent = b.nm_barang + ' (' + b.sat_barang + ')';
                        a.addEventListener('click', () => { hasil.innerHTML = ''; input.value = ''; tambah(b); });
                        hasil.appendChild(a);
                    });
                }, 300);
            });
            document.addEventListener('click', e => { if (!hasil.contains(e.target) && e.target !== input) hasil.innerHTML = ''; });
            input.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
            awal.forEach(b => tambah(b, b.qty));
            cek();
        })();
    </script>
@endpush
