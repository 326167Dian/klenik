@extends('inventory.layouts.app')

@section('header', 'Input Buku Status & Resep')

@php
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
    $ditanggung = (float) ($k->penjamin->ditanggung_persen ?? 0) > 0;
@endphp

@push('css')
    <style>
        .racikan-card { border: 1px dashed #6c757d; border-radius: 6px; padding: 10px; margin-bottom: 10px; }
        .ac-wrap { position: relative; }
        .ac-list { position: absolute; z-index: 1050; width: 100%; max-height: 300px; overflow-y: auto; }
        #form-salin table input { min-width: 70px; }
    </style>
@endpush

@section('content')
    <div class="mb-3"><a href="{{ route('inventory.kasir-klinik.index') }}" class="btn btn-sm btn-secondary">&laquo; Kembali</a></div>

    @if ($errors->any())
        <div class="alert alert-danger">@foreach (array_unique($errors->all()) as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <form method="POST" action="{{ route('inventory.kasir-klinik.salin-simpan', $k->id_kunjungan) }}" id="form-salin">
        @csrf
        <div class="card">
            <div class="card-body">
                <div class="row g-2 align-items-end">
                    <div class="col-md-5"><span class="fs-5 fw-bold">{{ $k->pasien->nm_pasien }}</span><br>
                        <small class="text-muted">RM {{ $k->pasien->no_rm }} · {{ $k->pasien->umur() }} · Antrean {{ $k->kodeAntrian() }} · {{ $k->poli->nm_poli ?? '-' }} · {{ $k->penjamin->nm_penjamin ?? 'UMUM' }}</small></div>
                    <div class="col-md-5">
                        <label class="form-label small mb-0">Dokter yang memeriksa (sesuai buku status)</label>
                        <select name="id_dokter" class="form-select form-select-sm" required>
                            <option value="">-- pilih dokter --</option>
                            @foreach ($dokter as $d)<option value="{{ $d->id_dokter }}" @selected(old('id_dokter', $idDokter) == $d->id_dokter)>{{ $d->nm_dokter }}</option>@endforeach
                        </select>
                    </div>
                </div>
                @if ($k->pasien->alergi)
                    <div class="alert alert-danger py-1 mt-2 mb-0"><b>ALERGI:</b> {{ $k->pasien->alergi }}</div>
                @endif
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title mb-0">Tindakan &amp; Jasa Dokter <small class="text-muted">(dari buku status)</small></h3></div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <select id="pilih-tindakan" class="form-select form-select-sm" style="max-width: 460px">
                        <option value="">-- pilih dari daftar tarif --</option>
                        @foreach ($tindakanList->groupBy('kategori') as $kat => $list)
                            <optgroup label="{{ \App\Models\Tindakan::KATEGORI[$kat] ?? $kat }}">
                                @foreach ($list as $t)<option value="{{ $t->id_tindakan }}" data-nm="{{ $t->nm_tindakan }}" data-tarif="{{ $t->tarif }}">{{ $t->nm_tindakan }} — Rp {{ $rp($t->tarif) }}</option>@endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="tambah-manual">+ Tulis sendiri (tidak ada di daftar)</button>
                </div>
                @if ($ditanggung)
                    <div class="alert alert-warning py-1 d-none" id="ingat-penjamin">Pasien ini ditanggung <b>{{ $k->penjamin->nm_penjamin }}</b>. Tarif yang diubah bisa membuat klaim ditolak bila berbeda dari tarif kerja sama.</div>
                @endif
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead><tr><th>Tindakan</th><th style="width: 90px">Qty</th><th style="width: 150px">Tarif (Rp)</th><th>Alasan bila diubah (opsional)</th><th class="text-end" style="width: 120px">Subtotal</th><th style="width: 40px"></th></tr></thead>
                        <tbody id="tb-tindakan"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title mb-0">Resep <small class="text-muted">(dari resep kertas) · stok {{ $k->poli->depo->nm_lokasi ?? 'depo' }}</small></h3></div>
            <div class="card-body">
                @if ($resepTerkunci)
                    <div class="alert alert-info mb-0">Resep {{ $resep->no_resep }} sudah {{ $resep->status === 'diserahkan' ? 'diserahkan ke pasien' : 'ditangani apoteker/dokter' }}, jadi obatnya tidak bisa diubah di sini. Tindakan masih bisa diubah.</div>
                @else
                    <div class="ac-wrap mb-2">
                        <input type="text" id="cari-obat" class="form-control form-control-sm" autocomplete="off" placeholder="Cari nama obat / zat aktif (min. 2 huruf)">
                        <div id="hasil-obat" class="list-group ac-list shadow"></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle">
                            <thead><tr><th>Obat</th><th style="width: 90px">Di resep</th><th style="width: 90px">Diberikan</th><th style="width: 120px">Signa</th><th style="width: 160px">Aturan</th><th class="text-end" style="width: 120px">Subtotal</th><th style="width: 40px"></th></tr></thead>
                            <tbody id="tb-obat"></tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h6 class="mb-0">Racikan</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="tambah-racikan">+ Tambah racikan</button>
                    </div>
                    <div id="daftar-racikan"></div>
                    <small class="text-muted">Bila stok kosong, isi "Diberikan" dengan 0. Obat itu tetap tercatat di resep tetapi tidak ditagih.</small>
                    <datalist id="signa-list">@foreach (['1x1', '2x1', '3x1', '4x1', '1x½', '2x½', '3x½', '3x1 cth', '3x½ cth', 'prn (bila perlu)', 'oles 2x sehari', 'oles 3x sehari'] as $s)<option value="{{ $s }}">@endforeach</datalist>
                    <datalist id="aturan-list">@foreach (['sesudah makan', 'sebelum makan', 'saat makan', 'bila demam', 'bila nyeri', 'bila sesak', 'dihabiskan', 'malam sebelum tidur', 'pagi hari'] as $s)<option value="{{ $s }}">@endforeach</datalist>
                @endif
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>Tindakan: <b id="t-tindakan"></b> · Obat: <b id="t-obat"></b> · <span class="fs-5">Total: <b id="t-total"></b></span></div>
                <button class="btn btn-success" id="btn-simpan">Simpan &amp; Lanjut ke Pembayaran</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const awal = @json($awal);
    const terkunci = @json((bool) $resepTerkunci);
    const obatTerkunci = {{ $resepTerkunci && in_array($resep->status, ['disiapkan', 'diserahkan'], true) ? (float) $resep->total : 0 }};
    const urlObat = @json(route('inventory.kasir-klinik.obat-search', $k->id_kunjungan));
    const bentuk = @json(\App\Models\ResepRacikan::BENTUK);
    const el = id => document.getElementById(id);
    const rp = n => 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
    const fmt = n => Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const angka = i => parseFloat(i.value) || 0;
    let seq = 0;

    function hitung() {
        let tind = 0, obat = obatTerkunci, berubah = false;
        document.querySelectorAll('#tb-tindakan tr').forEach(tr => {
            const tarif = tr.querySelector('.tarif'), s = angka(tr.querySelector('.qty')) * angka(tarif);
            tr.querySelector('.sub').textContent = rp(s);
            const beda = tr.dataset.standar === '' || Math.abs(angka(tarif) - parseFloat(tr.dataset.standar)) > 0.001;
            tarif.classList.toggle('border-warning', beda);
            berubah = berubah || beda;
            tind += s;
        });
        document.querySelectorAll('[data-harga]').forEach(tr => {
            const s = angka(tr.querySelector('.siap')) * parseFloat(tr.dataset.harga);
            tr.querySelector('.sub').textContent = rp(s);
            obat += s;
        });
        el('ingat-penjamin')?.classList.toggle('d-none', !berubah);
        el('t-tindakan').textContent = rp(tind); el('t-obat').textContent = rp(obat); el('t-total').textContent = rp(tind + obat);
    }

    function tambahTindakan(t) {
        const i = seq++, tr = document.createElement('tr'), dariDaftar = t.id_tindakan && t.standar != null;
        tr.dataset.standar = dariDaftar ? t.standar : '';
        tr.innerHTML = `<td>${dariDaftar
                ? `${esc(t.nm_tindakan)}<br><small class="text-muted">standar ${rp(t.standar)}</small><input type="hidden" name="tindakan[${i}][id_tindakan]" value="${esc(t.id_tindakan)}">`
                : `<input name="tindakan[${i}][nm_tindakan]" maxlength="150" required class="form-control form-control-sm" placeholder="Nama tindakan" value="${esc(t.nm_tindakan)}">`}</td>
            <td><input type="number" step="any" min="0.01" required name="tindakan[${i}][qty]" value="${esc(t.qty ?? 1)}" class="form-control form-control-sm text-end qty"></td>
            <td><input type="number" step="any" min="0" required name="tindakan[${i}][tarif]" value="${esc(t.tarif ?? '')}" class="form-control form-control-sm text-end tarif"></td>
            <td><input name="tindakan[${i}][alasan_tarif]" maxlength="255" value="${esc(t.alasan_tarif)}" class="form-control form-control-sm"></td>
            <td class="text-end sub"></td><td><button type="button" class="btn btn-sm btn-danger hapus">&times;</button></td>`;
        el('tb-tindakan').appendChild(tr);
        hitung();
        return tr;
    }
    el('pilih-tindakan').addEventListener('change', e => {
        const o = e.target.selectedOptions[0];
        if (!o.value) return;
        tambahTindakan({ id_tindakan: o.value, nm_tindakan: o.dataset.nm, tarif: o.dataset.tarif, standar: o.dataset.tarif }).querySelector('.tarif').select();
        e.target.value = '';
    });
    el('tambah-manual').addEventListener('click', () => tambahTindakan({}).querySelector('input').focus());

    // Baris obat (dipakai obat jadi & bahan racikan). "Diberikan" mengikuti "Di resep" (maks. stok) sampai diubah sendiri.
    function barisObat(d, nama, denganSigna) {
        const tr = document.createElement('tr');
        tr.dataset.harga = d.harga;
        tr.innerHTML = `<td>${esc(d.nm_barang)}${d.alergi ? ` <span class="badge bg-danger">ALERGI: ${esc(d.alergi)}</span>` : ''}
                <br><small class="${d.saldo > 0 ? 'text-success' : 'text-danger'}">stok ${fmt(d.saldo)} ${esc(d.satuan)} · ${rp(d.harga)}</small>
                <input type="hidden" name="${nama}[kd_barang]" value="${esc(d.kd_barang)}"></td>
            <td><input type="number" step="any" min="0.01" required name="${nama}[qty]" value="${esc(d.qty)}" class="form-control form-control-sm text-end minta"></td>
            <td><input type="number" step="any" min="0" required name="${nama}[qty_siap]" value="${esc(d.qty_siap)}" class="form-control form-control-sm text-end siap"></td>
            ${denganSigna ? `<td><input required maxlength="100" list="signa-list" name="${nama}[signa]" value="${esc(d.signa)}" class="form-control form-control-sm"></td>
            <td><input maxlength="100" list="aturan-list" name="${nama}[aturan]" value="${esc(d.aturan)}" class="form-control form-control-sm"></td>` : ''}
            <td class="text-end sub"></td><td><button type="button" class="btn btn-sm btn-danger hapus">&times;</button></td>`;
        const minta = tr.querySelector('.minta'), siap = tr.querySelector('.siap');
        let manual = d.qty_siap !== undefined;
        siap.addEventListener('input', () => manual = true);
        minta.addEventListener('input', () => { if (!manual) siap.value = Math.min(angka(minta), Math.max(0, d.saldo)); });
        return tr;
    }
    const tambahObat = d => { const tr = barisObat(d, `obat[${seq++}]`, true); el('tb-obat').appendChild(tr); hitung(); if (d.qty === undefined) tr.querySelector('.minta').focus(); };

    function autocomplete(input, list, onPick) {
        let timer = null, urut = 0;
        input.addEventListener('input', () => {
            clearTimeout(timer);
            const q = input.value.trim(), no = ++urut;
            if (q.length < 2) { list.innerHTML = ''; return; }
            timer = setTimeout(async () => {
                const data = await fetch(`${urlObat}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } }).then(r => r.json()).catch(() => []);
                if (no !== urut) return;
                list.innerHTML = data.length ? '' : '<div class="list-group-item text-muted small">Tidak ditemukan</div>';
                data.forEach(d => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'list-group-item list-group-item-action small';
                    b.innerHTML = `<b>${esc(d.nm_barang)}</b> <span class="text-muted">${esc(d.zataktif)}</span>${d.alergi ? ` <span class="badge bg-danger">ALERGI: ${esc(d.alergi)}</span>` : ''}
                        <span class="float-end ${d.saldo > 0 ? 'text-success' : 'text-danger'}">stok ${fmt(d.saldo)} · ${rp(d.harga)}</span>`;
                    b.addEventListener('click', () => { list.innerHTML = ''; input.value = ''; onPick(d); });
                    list.appendChild(b);
                });
            }, 300);
        });
        document.addEventListener('click', e => { if (!list.contains(e.target) && e.target !== input) list.innerHTML = ''; });
    }

    function tambahRacikan(r = {}) {
        const i = seq++, box = document.createElement('div'), n = `racikan[${i}]`;
        box.className = 'racikan-card';
        box.innerHTML = `<div class="row g-2 mb-2">
                <div class="col-md-3"><input required maxlength="100" name="${n}[nm_racikan]" value="${esc(r.nm_racikan || 'Racikan ' + (el('daftar-racikan').children.length + 1))}" class="form-control form-control-sm"></div>
                <div class="col-md-2"><select name="${n}[bentuk]" class="form-select form-select-sm">${Object.entries(bentuk).map(([k, v]) => `<option value="${k}" ${r.bentuk === k ? 'selected' : ''}>${v}</option>`).join('')}</select></div>
                <div class="col-md-2"><input type="number" min="1" max="999" required name="${n}[jumlah]" value="${esc(r.jumlah || 10)}" class="form-control form-control-sm" title="Jumlah bungkus/kapsul"></div>
                <div class="col-md-2"><input required maxlength="100" list="signa-list" name="${n}[signa]" value="${esc(r.signa)}" class="form-control form-control-sm" placeholder="Signa"></div>
                <div class="col-md-2"><input maxlength="100" list="aturan-list" name="${n}[aturan]" value="${esc(r.aturan)}" class="form-control form-control-sm" placeholder="Aturan"></div>
                <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-danger hapus-racikan">&times;</button></div></div>
            <div class="ac-wrap mb-1"><input class="form-control form-control-sm cari" autocomplete="off" placeholder="Cari bahan racikan..."><div class="list-group ac-list shadow hasil"></div></div>
            <table class="table table-sm mb-0"><thead><tr><th>Bahan</th><th style="width: 100px">Di resep</th><th style="width: 100px">Diberikan</th><th class="text-end" style="width: 120px">Subtotal</th><th style="width: 40px"></th></tr></thead><tbody></tbody></table>`;
        const bahan = d => { const tr = barisObat(d, `${n}[bahan][${seq++}]`, false); box.querySelector('tbody').appendChild(tr); hitung(); if (d.qty === undefined) tr.querySelector('.minta').focus(); };
        autocomplete(box.querySelector('.cari'), box.querySelector('.hasil'), bahan);
        (r.bahan || []).forEach(bahan);
        el('daftar-racikan').appendChild(box);
    }

    const form = el('form-salin');
    form.addEventListener('input', hitung);
    form.addEventListener('click', e => {
        const b = e.target.closest('.hapus, .hapus-racikan');
        if (b) { b.closest(b.classList.contains('hapus') ? 'tr' : '.racikan-card').remove(); hitung(); }
    });
    // Enter di kolom isian tidak boleh langsung menyimpan
    form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });
    form.addEventListener('submit', () => { el('btn-simpan').disabled = true; });

    awal.tindakan.forEach(tambahTindakan);
    if (!terkunci) {
        autocomplete(el('cari-obat'), el('hasil-obat'), tambahObat);
        el('tambah-racikan').addEventListener('click', () => tambahRacikan());
        awal.obat.forEach(tambahObat);
        awal.racikan.forEach(tambahRacikan);
    }
    hitung();
})();
</script>
@endpush
