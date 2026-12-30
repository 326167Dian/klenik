@extends('inventory.layouts.app')

@section('header', 'Salin Buku Status')

@php $p = $k->pasien; @endphp

@push('css')
    <style>
        .ac-wrap { position: relative; }
        .ac-list { position: absolute; z-index: 1050; width: 100%; max-height: 300px; overflow-y: auto; }
    </style>
@endpush

@section('content')
    <div class="mb-3 d-flex flex-wrap gap-2">
        <a href="{{ route('inventory.pemeriksaan.salinan') }}" class="btn btn-sm btn-secondary">&laquo; Daftar</a>
        @if ($pem->exists && $pem->id_dokter && $admin->rekammedis === 'Y')
            <div class="dropdown">
                <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">Salin surat</button>
                <ul class="dropdown-menu">
                    @foreach (\App\Models\SuratMedis::JENIS as $j => [$lbl])<li><a class="dropdown-item" href="{{ route('inventory.rekam-medis.surat.form', ['kunjungan' => $k->id_kunjungan, 'jenis' => $j]) }}">{{ $lbl }}</a></li>@endforeach
                </ul>
            </div>
            <a href="{{ route('inventory.rekam-medis.show', $p->id_pasien) }}" class="btn btn-sm btn-outline-info">Rekam medis</a>
        @endif
        @if ($pem->id_admin_verif && $dokterSaya && $dokterSaya->id_dokter === $pem->id_dokter)
            <form method="POST" action="{{ route('inventory.pemeriksaan.salin-buka', $k->id_kunjungan) }}" onsubmit="return confirm('Buka kembali salinan ini supaya bisa dikoreksi?')">@csrf<button class="btn btn-sm btn-outline-danger">Buka kembali</button></form>
        @endif
    </div>
    @if ($terkunci)<div class="alert alert-info">{{ $terkunci }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger">@foreach (array_unique($errors->all()) as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <form method="POST" action="{{ route('inventory.pemeriksaan.salin-simpan', $k->id_kunjungan) }}" id="form-salin">
        @csrf
        <input type="hidden" name="aksi" id="aksi" value="draft">
        <fieldset @disabled($terkunci)>
            <div class="card">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-6"><span class="fs-5 fw-bold">{{ $p->nm_pasien }}</span><br>
                            <small class="text-muted">RM {{ $p->no_rm }} · {{ $p->umur($k->tgl_kunjungan) }} · {{ $k->tgl_kunjungan->format('d-m-Y') }} · {{ $k->poli->nm_poli ?? '-' }}</small></div>
                        <div class="col-md-6">
                            <label class="form-label small mb-0">Dokter yang memeriksa (sesuai buku status)</label>
                            @if ($dokterTerkunci)
                                <input class="form-control form-control-sm" value="{{ $pem->dokter->nm_dokter ?? '-' }}" disabled>
                                <small class="text-muted">Sudah ditetapkan kasir. Bila keliru, minta kasir memperbaikinya.</small>
                            @else
                                <select name="id_dokter" class="form-select form-select-sm" required>
                                    <option value="">-- pilih dokter --</option>
                                    @foreach ($dokter as $d)<option value="{{ $d->id_dokter }}" @selected(old('id_dokter', $pem->id_dokter ?? $k->id_dokter) == $d->id_dokter)>{{ $d->nm_dokter }}</option>@endforeach
                                </select>
                            @endif
                        </div>
                    </div>
                    @if ($p->alergi)<div class="alert alert-danger py-1 mt-2 mb-0"><b>ALERGI:</b> {{ $p->alergi }}</div>@endif
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title mb-0">Tanda Vital</h3></div>
                <div class="card-body"><div class="row g-2">
                    @foreach ([['td_sistol', 'Sistol', 'mmHg'], ['td_diastol', 'Diastol', 'mmHg'], ['nadi', 'Nadi', 'x/mnt'], ['rr', 'RR', 'x/mnt'], ['suhu', 'Suhu', '°C'],
                        ['spo2', 'SpO₂', '%'], ['bb', 'BB', 'kg'], ['tb', 'TB', 'cm'], ['lingkar_perut', 'L. Perut', 'cm']] as [$f, $l, $u])
                        <div class="col-4 col-md"><label class="small mb-0">{{ $l }} <span class="text-muted">{{ $u }}</span></label>
                            <input type="number" step="any" name="{{ $f }}" value="{{ old($f, $pem->$f) }}" class="form-control form-control-sm"></div>
                    @endforeach
                </div></div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title mb-0">SOAP <small class="text-muted">(tulis sesuai buku status, jangan ditambah sendiri)</small></h3></div>
                <div class="card-body"><div class="row g-2">
                    @foreach (['subjektif' => 'S — Keluhan / anamnesis', 'objektif' => 'O — Pemeriksaan fisik', 'asesmen' => 'A — Asesmen', 'plan' => 'P — Rencana / terapi'] as $f => $l)
                        <div class="col-md-6"><label class="small fw-bold">{{ $l }}</label><textarea name="{{ $f }}" rows="3" maxlength="5000" class="form-control form-control-sm">{{ old($f, $pem->$f) }}</textarea></div>
                    @endforeach
                    <div class="col-12"><label class="small fw-bold">Edukasi pasien</label><input name="edukasi" maxlength="2000" class="form-control form-control-sm" value="{{ old('edukasi', $pem->edukasi) }}"></div>
                </div></div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title mb-0">Diagnosa (ICD-10)</h3></div>
                <div class="card-body">
                    <div class="ac-wrap mb-2">
                        <input type="text" id="cari-icd" class="form-control form-control-sm" autocomplete="off" placeholder="Cari kode / nama diagnosa (mis. J06, hipertensi)">
                        <div id="hasil-icd" class="list-group ac-list shadow"></div>
                    </div>
                    <table class="table table-sm table-bordered mb-1">
                        <thead><tr><th style="width: 90px">Kode</th><th>Diagnosa</th><th style="width: 130px">Jenis</th><th style="width: 110px">Kasus</th><th style="width: 40px"></th></tr></thead>
                        <tbody id="tb-diagnosa"></tbody>
                    </table>
                    <small class="text-muted">Bila tulisan dokter tidak jelas atau kodenya meragukan, tanyakan ke dokter. Jangan ditebak.</small>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title mb-0">Tindakan &amp; Resep <small class="text-muted">(diinput kasir)</small></h3></div>
                <div class="card-body small">@if ($pem->exists) @include('inventory.klinik.salinan._isi', ['pem' => $pem]) @else <span class="text-muted">Belum diinput kasir.</span> @endif</div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title mb-0">Tindak Lanjut</h3></div>
                <div class="card-body"><div class="row g-2">
                    <div class="col-md-4"><select name="status_pulang" id="status_pulang" class="form-select form-select-sm">
                        @foreach (\App\Models\Pemeriksaan::STATUS_PULANG as $val => $label)<option value="{{ $val }}" @selected(old('status_pulang', $pem->status_pulang) === $val)>{{ $label }}</option>@endforeach
                    </select></div>
                    <div class="col-md-3" id="box-kontrol"><input type="date" name="tgl_kontrol" class="form-control form-control-sm" value="{{ old('tgl_kontrol', optional($pem->tgl_kontrol)->format('Y-m-d')) }}"></div>
                    <div class="col-md-5" id="box-rujuk"><input name="rujuk_ke" maxlength="150" class="form-control form-control-sm" placeholder="Rujuk ke (RS / poli spesialis)" value="{{ old('rujuk_ke', $pem->rujuk_ke) }}"></div>
                </div></div>
                @unless ($terkunci)
                    <div class="card-footer d-flex flex-wrap gap-2">
                        @unless ($pem->selesai)<button class="btn btn-outline-primary" data-aksi="draft">Simpan Draf</button>@endunless
                        <button class="btn btn-success" data-aksi="selesai">Selesai Disalin</button>
                    </div>
                @endunless
            </div>
        </fieldset>
    </form>
    @if ($pem->penyalin)
        <div class="small text-muted mt-2">Disalin {{ $pem->penyalin->nama_lengkap }}, {{ $pem->waktu_salin->format('d-m-Y H:i') }}{{ $pem->pemverifikasi ? ' · disetujui ' . $pem->pemverifikasi->nama_lengkap . ', ' . $pem->waktu_verif->format('d-m-Y H:i') : '' }}</div>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    const el = id => document.getElementById(id), tb = el('tb-diagnosa'), terkunci = @json((bool) $terkunci);
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let seq = 0, timer = null, urut = 0;

    function tambah(d) {
        if ([...tb.rows].some(r => r.dataset.kode === d.kode)) return;
        const i = seq++, tr = document.createElement('tr'), n = `diagnosa[${i}]`;
        const jenis = d.jenis || ([...tb.querySelectorAll('.jenis')].some(s => s.value === 'primer') ? 'sekunder' : 'primer');
        const opsi = (o, v) => Object.entries(o).map(([k, l]) => `<option value="${k}" ${k === v ? 'selected' : ''}>${l}</option>`).join('');
        tr.dataset.kode = d.kode;
        tr.innerHTML = `<td><b>${esc(d.kode)}</b><input type="hidden" name="${n}[kode]" value="${esc(d.kode)}"></td><td>${esc(d.nama)}</td>
            <td><select name="${n}[jenis]" class="form-select form-select-sm jenis">${opsi({ primer: 'Primer', sekunder: 'Sekunder' }, jenis)}</select></td>
            <td><select name="${n}[kasus]" class="form-select form-select-sm">${opsi({ baru: 'Baru', lama: 'Lama' }, d.kasus || 'baru')}</select></td>
            <td>${terkunci ? '' : '<button type="button" class="btn btn-sm btn-danger hapus">&times;</button>'}</td>`;
        tb.appendChild(tr);
    }
    tb.addEventListener('click', e => { if (e.target.classList.contains('hapus')) e.target.closest('tr').remove(); });

    const cari = el('cari-icd'), hasil = el('hasil-icd');
    cari.addEventListener('input', () => {
        clearTimeout(timer);
        const q = cari.value.trim(), no = ++urut;
        if (q.length < 2) { hasil.innerHTML = ''; return; }
        timer = setTimeout(async () => {
            const data = await fetch(@json(route('inventory.pemeriksaan.icd-search')) + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then(r => r.json()).catch(() => []);
            if (no !== urut) return;
            hasil.innerHTML = data.length ? '' : '<div class="list-group-item text-muted small">Tidak ditemukan</div>';
            data.forEach(d => {
                const b = document.createElement('button');
                b.type = 'button'; b.className = 'list-group-item list-group-item-action small';
                b.innerHTML = `<b>${esc(d.kode)}</b> ${esc(d.nama)}`;
                b.addEventListener('click', () => { hasil.innerHTML = ''; cari.value = ''; tambah(d); });
                hasil.appendChild(b);
            });
        }, 300);
    });
    document.addEventListener('click', e => { if (!hasil.contains(e.target) && e.target !== cari) hasil.innerHTML = ''; });

    const sp = el('status_pulang'), atur = () => {
        el('box-kontrol').style.display = sp.value === 'kontrol' ? '' : 'none';
        el('box-rujuk').style.display = sp.value === 'rujuk' ? '' : 'none';
    };
    sp.addEventListener('change', atur); atur();

    const form = el('form-salin');
    form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });
    form.querySelectorAll('[data-aksi]').forEach(b => b.addEventListener('click', () => { el('aksi').value = b.dataset.aksi; }));
    form.addEventListener('submit', e => {
        if (el('aksi').value === 'selesai' && ![...tb.querySelectorAll('.jenis')].some(s => s.value === 'primer')) {
            e.preventDefault(); alert('Isi satu diagnosa primer.'); return;
        }
        form.querySelectorAll('[data-aksi]').forEach(b => { b.disabled = true; });
    });
    @json($diagnosa).forEach(tambah);
})();
</script>
@endpush
