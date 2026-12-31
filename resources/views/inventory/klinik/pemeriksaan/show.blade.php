@extends('inventory.layouts.app')

@section('header', 'Pemeriksaan ' . $k->pasien->nm_pasien)

@php
    $p = $k->pasien;
    $bisaEdit = $bisaDokter && ! $terkunci;
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
@endphp

@push('css')
    <style>
        .soap-label { font-weight: 600; font-size: .85rem; }
        .racikan-card { border: 1px dashed #6c757d; border-radius: 6px; padding: 10px; margin-bottom: 10px; background: #fafafa; }
        .ac-wrap { position: relative; }
        .ac-list { position: absolute; z-index: 1050; width: 100%; max-height: 300px; overflow-y: auto; }
        .riwayat-item { border-bottom: 1px solid #eee; padding: 6px 0; font-size: .85rem; }
    </style>
@endpush

@section('content')
    {{-- IDENTITAS --}}
    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="d-flex justify-content-between flex-wrap gap-2 align-items-center">
                <div>
                    <span class="fs-5 fw-bold">{{ $p->nm_pasien }}</span>
                    <span class="text-muted">RM {{ $p->no_rm }} · {{ $p->jk === 'L' ? 'Laki-laki' : 'Perempuan' }} · {{ $p->umur() }}
                        {{ $p->gol_darah ? '· Gol. ' . $p->gol_darah : '' }}</span>
                    <br><small>{{ $k->poli->nm_poli }} · antrean <b>{{ $k->kodeAntrian() }}</b> · {{ $k->dokter->nm_dokter ?? '-' }}
                        · Penjamin <b>{{ $k->penjamin->nm_penjamin ?? 'Umum' }}</b>{{ $k->no_kartu ? ' (' . $k->no_kartu . ')' : '' }}
                        · Depo {{ $k->poli->depo->nm_lokasi ?? '-' }}</small>
                </div>
                <div class="text-end">
                    <span class="badge bg-{{ $k->statusWarna() }} fs-6">{{ $k->statusLabel() }}</span>
                    @if ($pem->resep)
                        <span class="badge bg-{{ $pem->resep->statusWarna() }} fs-6">Resep: {{ $pem->resep->statusLabel() }}</span>
                        <a href="{{ route('inventory.pemeriksaan.cetak-resep', $k->id_kunjungan) }}" target="_blank" class="btn btn-sm btn-outline-secondary ms-1">
                            <i class="feather icon-printer"></i> Resep</a>
                    @endif
                    @php $adm = \Illuminate\Support\Facades\Auth::guard('admin')->user(); @endphp
                    @if ($adm->rekammedis === 'Y')
                        <a href="{{ route('inventory.rekam-medis.show', $p->id_pasien) }}" target="_blank" class="btn btn-sm btn-outline-info ms-1"><i class="feather icon-folder"></i> Rekam Medis</a>
                        <a href="{{ route('inventory.rekam-medis.resume', $k->id_kunjungan) }}" target="_blank" class="btn btn-sm btn-outline-secondary ms-1">Resume</a>
                        @if ($adm->isDokter())
                            <div class="btn-group ms-1">
                                <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">Surat</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @foreach (\App\Models\SuratMedis::JENIS as $j => [$lbl])
                                        <li><a class="dropdown-item" href="{{ route('inventory.rekam-medis.surat.form', ['kunjungan' => $k->id_kunjungan, 'jenis' => $j]) }}">{{ $lbl }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endif
                    <a href="{{ route('inventory.antrean.index') }}" class="btn btn-sm btn-light ms-1">Antrean</a>
                </div>
            </div>
            @if ($p->alergi)
                <div class="alert alert-danger py-1 mt-2 mb-0"><i class="feather icon-alert-triangle"></i> <b>ALERGI:</b> {{ $p->alergi }}</div>
            @endif
        </div>
    </div>

    @if ($terkunci)
        <div class="alert alert-warning">Resep sudah diproses farmasi ({{ $pem->resep->statusLabel() }}). Pemeriksaan hanya bisa dilihat.</div>
    @elseif (! $bisaDokter && \App\Models\Fitur::isPenyalinanAktif())
        <div class="alert alert-info py-2">
            Di halaman ini Anda mengisi <b>tanda-tanda vital</b>. Dokter menulis di buku status dan resep kertas.
            @if ($adm->hasModuleAccess('antrean') && in_array($k->status, ['dipanggil', 'diperiksa', 'kasir'], true))
                <div class="mt-2">@include('inventory.klinik.antrean._selesai', ['k' => $k])</div>
            @endif
            @if ($adm->bolehMenyalinRm())<div class="mt-2"><a href="{{ route('inventory.pemeriksaan.salin', $k->id_kunjungan) }}" class="btn btn-sm btn-outline-primary">Salin Buku Status</a></div>@endif
        </div>
    @elseif (! $bisaDokter)
        <div class="alert alert-info py-2">Anda bisa mengisi <b>tanda-tanda vital</b>. SOAP, diagnosa, dan resep hanya bisa diisi oleh akun <b>dokter</b>.</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <div class="row">
        <div class="col-xl-8">
            {{-- TTV --}}
            <div class="card">
                <div class="card-header py-2 d-flex justify-content-between">
                    <h3 class="card-title mb-0">Tanda-Tanda Vital</h3>
                    @if ($pem->waktu_ttv)
                        <small class="text-muted">diisi {{ $pem->petugasTtv->nama_lengkap ?? '-' }}, {{ $pem->waktu_ttv->format('H:i') }}</small>
                    @endif
                </div>
                <form action="{{ route('inventory.pemeriksaan.ttv', $k->id_kunjungan) }}" method="POST">
                    @csrf
                    <div class="card-body py-2">
                        <div class="row g-2">
                            @foreach ([
                                ['td_sistol', 'Sistol', 'mmHg'], ['td_diastol', 'Diastol', 'mmHg'], ['nadi', 'Nadi', 'x/mnt'], ['rr', 'RR', 'x/mnt'],
                                ['suhu', 'Suhu', '°C'], ['spo2', 'SpO₂', '%'], ['bb', 'BB', 'kg'], ['tb', 'TB', 'cm'], ['lingkar_perut', 'L. Perut', 'cm'],
                            ] as [$f, $l, $u])
                                <div class="col-4 col-md">
                                    <label class="small mb-0">{{ $l }} <span class="text-muted">{{ $u }}</span></label>
                                    <input type="number" step="any" name="{{ $f }}" value="{{ old($f, $pem->$f) }}" class="form-control form-control-sm" @disabled($terkunci)>
                                </div>
                            @endforeach
                        </div>
                        @if ($pem->imt())
                            <small class="text-muted">IMT: <b>{{ $pem->imt() }}</b></small>
                        @endif
                    </div>
                    @unless ($terkunci)
                        <div class="card-footer py-2"><button class="btn btn-sm btn-outline-primary">Simpan TTV</button></div>
                    @endunless
                </form>
            </div>

            {{-- FORM DOKTER --}}
            <form action="{{ route('inventory.pemeriksaan.simpan', $k->id_kunjungan) }}" method="POST" id="form-periksa">
                @csrf
                <input type="hidden" name="aksi" id="aksi" value="draft">
                <fieldset @disabled(! $bisaEdit)>
                    <div class="card">
                        <div class="card-header py-2"><h3 class="card-title mb-0">SOAP</h3></div>
                        <div class="card-body">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="soap-label">S — Subjektif (anamnesis)</label>
                                    <textarea name="subjektif" rows="3" class="form-control form-control-sm">{{ old('subjektif', $pem->subjektif) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="soap-label">O — Objektif (pemeriksaan fisik)</label>
                                    <textarea name="objektif" rows="3" class="form-control form-control-sm">{{ old('objektif', $pem->objektif) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="soap-label">A — Asesmen</label>
                                    <textarea name="asesmen" rows="2" class="form-control form-control-sm">{{ old('asesmen', $pem->asesmen) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="soap-label">P — Rencana / Plan</label>
                                    <textarea name="plan" rows="2" class="form-control form-control-sm">{{ old('plan', $pem->plan) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="soap-label">Edukasi pasien</label>
                                    <input type="text" name="edukasi" maxlength="2000" class="form-control form-control-sm" value="{{ old('edukasi', $pem->edukasi) }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- DIAGNOSA --}}
                    <div class="card">
                        <div class="card-header py-2"><h3 class="card-title mb-0">Diagnosa (ICD-10)</h3></div>
                        <div class="card-body">
                            <div class="ac-wrap mb-2">
                                <input type="text" id="cari-icd" class="form-control form-control-sm" autocomplete="off" placeholder="Cari kode / nama diagnosa (mis. J06, hipertensi)">
                                <div id="hasil-icd" class="list-group ac-list shadow"></div>
                            </div>
                            <table class="table table-sm table-bordered mb-0" id="tbl-diagnosa">
                                <thead><tr><th style="width: 90px">Kode</th><th>Diagnosa</th><th style="width: 130px">Jenis</th><th style="width: 110px">Kasus</th><th style="width: 40px"></th></tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TINDAKAN --}}
                    <div class="card">
                        <div class="card-header py-2"><h3 class="card-title mb-0">Tindakan</h3></div>
                        <div class="card-body">
                            <div class="input-group input-group-sm mb-2">
                                <select id="pilih-tindakan" class="form-select form-select-sm">
                                    <option value="">-- pilih tindakan --</option>
                                    @foreach ($tindakanList->groupBy('kategori') as $kat => $list)
                                        <optgroup label="{{ \App\Models\Tindakan::KATEGORI[$kat] ?? $kat }}">
                                            @foreach ($list as $t)
                                                <option value="{{ $t->id_tindakan }}" data-nm="{{ $t->nm_tindakan }}" data-tarif="{{ $t->tarif }}">{{ $t->nm_tindakan }} — Rp {{ $rp($t->tarif) }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-outline-primary" id="tambah-tindakan">Tambah</button>
                            </div>
                            <table class="table table-sm table-bordered mb-0" id="tbl-tindakan">
                                <thead><tr><th>Tindakan</th><th style="width: 90px">Qty</th><th class="text-end" style="width: 110px">Tarif</th><th>Keterangan</th><th style="width: 40px"></th></tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- RESEP --}}
                    <div class="card">
                        <div class="card-header py-2 d-flex justify-content-between">
                            <h3 class="card-title mb-0">e-Resep</h3>
                            <small class="text-muted">Stok dari {{ $k->poli->depo->nm_lokasi ?? 'depo' }} · harga {{ $k->penjamin->nm_penjamin ?? 'Umum' }}</small>
                        </div>
                        <div class="card-body">
                            <h6 class="mb-1">Obat jadi (non racik)</h6>
                            <div class="ac-wrap mb-2">
                                <input type="text" id="cari-obat" class="form-control form-control-sm" autocomplete="off" placeholder="Cari nama obat / zat aktif (min. 2 huruf)">
                                <div id="hasil-obat" class="list-group ac-list shadow"></div>
                            </div>
                            <table class="table table-sm table-bordered" id="tbl-obat">
                                <thead><tr><th>Obat</th><th style="width: 80px">Qty</th><th style="width: 110px">Signa</th><th style="width: 160px">Aturan</th><th class="text-end" style="width: 100px">Subtotal</th><th style="width: 40px"></th></tr></thead>
                                <tbody></tbody>
                            </table>

                            <div class="d-flex justify-content-between align-items-center mt-3 mb-1">
                                <h6 class="mb-0">Racikan</h6>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="tambah-racikan"><i class="fas fa-plus"></i> Tambah Racikan</button>
                            </div>
                            <div id="daftar-racikan"></div>

                            <div class="d-flex justify-content-between mt-2">
                                <input type="text" name="catatan_dokter" maxlength="255" class="form-control form-control-sm me-2" placeholder="Catatan untuk apoteker (opsional)"
                                    value="{{ old('catatan_dokter', $pem->resep->catatan_dokter ?? '') }}">
                                <div class="text-nowrap fw-bold">Total obat: Rp <span id="total-resep">0</span></div>
                            </div>
                            <datalist id="signa-list">
                                @foreach (['1x1', '2x1', '3x1', '4x1', '1x½', '2x½', '3x½', '3x1 cth', '3x½ cth', '3x2 puff', '2x1 tetes', 'prn (bila perlu)', 'oles 2x sehari', 'oles 3x sehari'] as $s)
                                    <option value="{{ $s }}">
                                @endforeach
                            </datalist>
                            <datalist id="aturan-list">
                                @foreach (['sesudah makan', 'sebelum makan', 'saat makan', 'bila demam', 'bila nyeri', 'bila sesak', 'dihabiskan', 'malam sebelum tidur', 'pagi hari'] as $s)
                                    <option value="{{ $s }}">
                                @endforeach
                            </datalist>
                        </div>
                    </div>

                    {{-- TINDAK LANJUT --}}
                    <div class="card">
                        <div class="card-header py-2"><h3 class="card-title mb-0">Tindak Lanjut</h3></div>
                        <div class="card-body">
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <select name="status_pulang" id="status_pulang" class="form-select form-select-sm">
                                        @foreach (\App\Models\Pemeriksaan::STATUS_PULANG as $val => $label)
                                            <option value="{{ $val }}" @selected(old('status_pulang', $pem->status_pulang) === $val)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3" id="box-kontrol">
                                    <input type="date" name="tgl_kontrol" class="form-control form-control-sm" value="{{ old('tgl_kontrol', optional($pem->tgl_kontrol)->format('Y-m-d')) }}">
                                </div>
                                <div class="col-md-5" id="box-rujuk">
                                    <input type="text" name="rujuk_ke" maxlength="150" class="form-control form-control-sm" placeholder="Rujuk ke (RS / poli spesialis)"
                                        value="{{ old('rujuk_ke', $pem->rujuk_ke) }}">
                                </div>
                            </div>
                        </div>
                        @if ($bisaEdit)
                            <div class="card-footer d-flex gap-2">
                                <button type="submit" class="btn btn-outline-primary" data-aksi="draft"><i class="feather icon-save"></i> Simpan Draft</button>
                                <button type="submit" class="btn btn-success" data-aksi="selesai"><i class="feather icon-check-circle"></i> Selesai Periksa &amp; Kirim Resep</button>
                            </div>
                        @endif
                    </div>
                </fieldset>
            </form>
        </div>

        {{-- RIWAYAT --}}
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header py-2 d-flex justify-content-between align-items-center"><h3 class="card-title mb-0">Riwayat Kunjungan</h3>
                    @if (\Illuminate\Support\Facades\Auth::guard('admin')->user()->rekammedis === 'Y')<a href="{{ route('inventory.rekam-medis.show', $p->id_pasien) }}" target="_blank" class="small">Lihat semua &raquo;</a>@endif
                </div>
                <div class="card-body py-2">
                    @forelse ($riwayat as $r)
                        <div class="riwayat-item">
                            <b>{{ $r->kunjungan->tgl_kunjungan->format('d-m-Y') }}</b> · {{ $r->kunjungan->poli->nm_poli ?? '' }} · {{ $r->dokter->nm_dokter ?? '-' }}
                            @if ($r->td()) <br><span class="text-muted">TD {{ $r->td() }} · Suhu {{ $r->suhu ?? '-' }} · BB {{ $r->bb ?? '-' }}</span> @endif
                            @foreach ($r->diagnosa as $d)
                                <br><span class="badge bg-{{ $d->jenis === 'primer' ? 'primary' : 'secondary' }}">{{ $d->kode_icd }}</span> {{ $d->nm_diagnosa }}
                            @endforeach
                            @if ($r->resep)
                                <div class="text-muted mt-1">
                                    @foreach ($r->resep->detail->whereNull('id_racikan') as $o)
                                        R/ {{ $o->nm_barang }} no {{ rtrim(rtrim(number_format($o->qty, 2, ',', '.'), '0'), ',') }} S {{ $o->signa }}<br>
                                    @endforeach
                                    @foreach ($r->resep->racikan as $rc)
                                        R/ {{ $rc->nm_racikan }} ({{ $rc->jumlah }} {{ $rc->bentuk }}) S {{ $rc->signa }}<br>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-muted small">Belum ada riwayat pemeriksaan sebelumnya.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const awal = @json($awal);
            const bisaEdit = @json($bisaEdit);
            const urlIcd = @json(route('inventory.pemeriksaan.icd-search'));
            const urlObat = @json(route('inventory.pemeriksaan.obat-search', $k->id_kunjungan));
            const fmt = n => Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            let seq = 0;
            const uid = () => seq++;

            // ---------- autocomplete umum ----------
            function autocomplete(input, list, url, render, onPick) {
                let timer = null;
                input.addEventListener('input', () => {
                    clearTimeout(timer);
                    const q = input.value.trim();
                    if (q.length < 2) { list.innerHTML = ''; return; }
                    timer = setTimeout(async () => {
                        const data = await fetch(`${url}${url.includes('?') ? '&' : '?'}q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } }).then(r => r.json());
                        list.innerHTML = data.length ? '' : '<div class="list-group-item text-muted small">Tidak ditemukan</div>';
                        data.forEach(d => {
                            const a = document.createElement('a');
                            a.href = 'javascript:void(0)';
                            a.className = 'list-group-item list-group-item-action small';
                            a.innerHTML = render(d);
                            a.addEventListener('click', () => { list.innerHTML = ''; input.value = ''; onPick(d); });
                            list.appendChild(a);
                        });
                    }, 300);
                });
                input.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
                document.addEventListener('click', e => { if (!list.contains(e.target) && e.target !== input) list.innerHTML = ''; });
            }

            const renderObat = d => `<div class="d-flex justify-content-between"><span><b>${esc(d.nm_barang)}</b>
                <span class="text-muted">${esc(d.zataktif || '')}</span>${d.alergi ? ' <span class="badge bg-danger">ALERGI: ' + esc(d.alergi) + '</span>' : ''}</span>
                <span class="${d.saldo > 0 ? 'text-success' : 'text-danger'} text-nowrap">stok ${fmt(d.saldo)} ${esc(d.satuan)} · Rp ${fmt(d.harga)}</span></div>`;

            function cekAlergi(d) {
                if (!d.alergi) return true;
                return confirm(`PERINGATAN ALERGI!\n\n${d.nm_barang} cocok dengan riwayat alergi pasien: "${d.alergi}".\n\nTetap resepkan?`);
            }

            // ---------- diagnosa ----------
            const tbDiag = document.querySelector('#tbl-diagnosa tbody');
            function tambahDiagnosa(d) {
                if (tbDiag.querySelector(`tr[data-kode="${CSS.escape(d.kode)}"]`)) return;
                const i = uid();
                const adaPrimer = tbDiag.querySelector('select.jenis option[value=primer]:checked');
                const jenis = d.jenis || (adaPrimer ? 'sekunder' : 'primer');
                const tr = document.createElement('tr');
                tr.dataset.kode = d.kode;
                tr.innerHTML = `<td><b>${esc(d.kode)}</b><input type="hidden" name="diagnosa[${i}][kode]" value="${esc(d.kode)}"></td>
                    <td>${esc(d.nama)}</td>
                    <td><select name="diagnosa[${i}][jenis]" class="form-select form-select-sm jenis">
                        <option value="primer" ${jenis === 'primer' ? 'selected' : ''}>Primer</option>
                        <option value="sekunder" ${jenis === 'sekunder' ? 'selected' : ''}>Sekunder</option></select></td>
                    <td><select name="diagnosa[${i}][kasus]" class="form-select form-select-sm">
                        <option value="baru" ${d.kasus !== 'lama' ? 'selected' : ''}>Baru</option>
                        <option value="lama" ${d.kasus === 'lama' ? 'selected' : ''}>Lama</option></select></td>
                    <td><button type="button" class="btn btn-sm btn-danger hapus">&times;</button></td>`;
                tr.querySelector('.hapus').addEventListener('click', () => tr.remove());
                tbDiag.appendChild(tr);
            }
            autocomplete(document.getElementById('cari-icd'), document.getElementById('hasil-icd'), urlIcd,
                d => `<b>${esc(d.kode)}</b> ${esc(d.nama)}`, tambahDiagnosa);

            // ---------- tindakan ----------
            const tbTind = document.querySelector('#tbl-tindakan tbody');
            function tambahTindakan(t) {
                const i = uid();
                const tr = document.createElement('tr');
                tr.innerHTML = `<td>${esc(t.nm)}<input type="hidden" name="tindakan[${i}][id_tindakan]" value="${t.id_tindakan}"></td>
                    <td><input type="number" step="any" min="0.01" name="tindakan[${i}][qty]" value="${t.qty || 1}" class="form-control form-control-sm"></td>
                    <td class="text-end">${fmt(t.tarif)}</td>
                    <td><input type="text" maxlength="255" name="tindakan[${i}][keterangan]" value="${esc(t.keterangan || '')}" class="form-control form-control-sm"></td>
                    <td><button type="button" class="btn btn-sm btn-danger hapus">&times;</button></td>`;
                tr.querySelector('.hapus').addEventListener('click', () => tr.remove());
                tbTind.appendChild(tr);
            }
            document.getElementById('tambah-tindakan').addEventListener('click', () => {
                const s = document.getElementById('pilih-tindakan');
                const o = s.options[s.selectedIndex];
                if (!s.value) return;
                tambahTindakan({ id_tindakan: s.value, nm: o.dataset.nm, tarif: o.dataset.tarif });
                s.value = '';
            });

            // ---------- obat non racik ----------
            const tbObat = document.querySelector('#tbl-obat tbody');
            function hitungTotal() {
                let t = 0;
                document.querySelectorAll('[data-harga]').forEach(tr => {
                    const q = parseFloat(tr.querySelector('.qty').value) || 0;
                    const sub = q * parseFloat(tr.dataset.harga || 0);
                    const el = tr.querySelector('.sub');
                    if (el) el.textContent = fmt(sub);
                    t += sub;
                });
                document.getElementById('total-resep').textContent = fmt(t);
            }
            function tambahObat(d) {
                const i = uid();
                const tr = document.createElement('tr');
                tr.dataset.harga = d.harga;
                const stok = d.saldo !== undefined ? `<br><small class="${d.saldo > 0 ? 'text-success' : 'text-danger'}">stok depo ${fmt(d.saldo)} ${esc(d.satuan)}</small>` : '';
                tr.innerHTML = `<td>${esc(d.nm_barang)}${d.alergi ? ' <span class="badge bg-danger">ALERGI</span>' : ''}${stok}
                        <input type="hidden" name="obat[${i}][kd_barang]" value="${esc(d.kd_barang)}"></td>
                    <td><input type="number" step="any" min="0.01" required name="obat[${i}][qty]" value="${d.qty ?? ''}" class="form-control form-control-sm qty"></td>
                    <td><input type="text" required maxlength="100" list="signa-list" name="obat[${i}][signa]" value="${esc(d.signa || '')}" class="form-control form-control-sm"></td>
                    <td><input type="text" maxlength="100" list="aturan-list" name="obat[${i}][aturan]" value="${esc(d.aturan || '')}" class="form-control form-control-sm"></td>
                    <td class="text-end sub">0</td>
                    <td><button type="button" class="btn btn-sm btn-danger hapus">&times;</button></td>`;
                tr.querySelector('.hapus').addEventListener('click', () => { tr.remove(); hitungTotal(); });
                tr.querySelector('.qty').addEventListener('input', hitungTotal);
                tbObat.appendChild(tr);
                hitungTotal();
                if (d.qty === undefined) tr.querySelector('.qty').focus();
            }
            autocomplete(document.getElementById('cari-obat'), document.getElementById('hasil-obat'), urlObat, renderObat,
                d => { if (cekAlergi(d)) tambahObat(d); });

            // ---------- racikan ----------
            const wadahRacikan = document.getElementById('daftar-racikan');
            const bentukOpsi = @json(\App\Models\ResepRacikan::BENTUK);
            function tambahRacikan(r = {}) {
                const i = uid();
                const box = document.createElement('div');
                box.className = 'racikan-card';
                box.innerHTML = `
                    <div class="row g-2 mb-2">
                        <div class="col-md-3"><input type="text" required maxlength="100" name="racikan[${i}][nm_racikan]" value="${esc(r.nm_racikan || 'Racikan ' + (wadahRacikan.children.length + 1))}" class="form-control form-control-sm" placeholder="Nama racikan"></div>
                        <div class="col-md-2"><select name="racikan[${i}][bentuk]" class="form-select form-select-sm">
                            ${Object.entries(bentukOpsi).map(([k, v]) => `<option value="${k}" ${r.bentuk === k ? 'selected' : ''}>${v}</option>`).join('')}</select></div>
                        <div class="col-md-2"><input type="number" min="1" required name="racikan[${i}][jumlah]" value="${r.jumlah || 10}" class="form-control form-control-sm" title="Jumlah bungkus/kapsul"></div>
                        <div class="col-md-2"><input type="text" required maxlength="100" list="signa-list" name="racikan[${i}][signa]" value="${esc(r.signa || '')}" class="form-control form-control-sm" placeholder="Signa"></div>
                        <div class="col-md-2"><input type="text" maxlength="100" list="aturan-list" name="racikan[${i}][aturan]" value="${esc(r.aturan || '')}" class="form-control form-control-sm" placeholder="Aturan"></div>
                        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-danger hapus-racikan">&times;</button></div>
                    </div>
                    <div class="ac-wrap mb-1"><input type="text" class="form-control form-control-sm cari-bahan" autocomplete="off" placeholder="Tambah bahan racikan..."><div class="list-group ac-list shadow hasil-bahan"></div></div>
                    <table class="table table-sm mb-0"><thead><tr><th>Bahan</th><th style="width: 110px">Qty total</th><th class="text-end" style="width: 100px">Subtotal</th><th style="width: 40px"></th></tr></thead><tbody></tbody></table>`;
                const tb = box.querySelector('tbody');
                function tambahBahan(d) {
                    const j = uid();
                    const tr = document.createElement('tr');
                    tr.dataset.harga = d.harga;
                    tr.innerHTML = `<td>${esc(d.nm_barang)}${d.alergi ? ' <span class="badge bg-danger">ALERGI</span>' : ''}
                            <input type="hidden" name="racikan[${i}][bahan][${j}][kd_barang]" value="${esc(d.kd_barang)}"></td>
                        <td><input type="number" step="any" min="0.01" required name="racikan[${i}][bahan][${j}][qty]" value="${d.qty ?? ''}" class="form-control form-control-sm qty"></td>
                        <td class="text-end sub">0</td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger">&times;</button></td>`;
                    tr.querySelector('button').addEventListener('click', () => { tr.remove(); hitungTotal(); });
                    tr.querySelector('.qty').addEventListener('input', hitungTotal);
                    tb.appendChild(tr);
                    hitungTotal();
                }
                autocomplete(box.querySelector('.cari-bahan'), box.querySelector('.hasil-bahan'), urlObat, renderObat,
                    d => { if (cekAlergi(d)) tambahBahan(d); });
                box.querySelector('.hapus-racikan').addEventListener('click', () => { box.remove(); hitungTotal(); });
                (r.bahan || []).forEach(tambahBahan);
                wadahRacikan.appendChild(box);
            }
            document.getElementById('tambah-racikan').addEventListener('click', () => tambahRacikan());

            // ---------- tindak lanjut ----------
            const sp = document.getElementById('status_pulang');
            const atur = () => {
                document.getElementById('box-kontrol').style.display = sp.value === 'kontrol' ? '' : 'none';
                document.getElementById('box-rujuk').style.display = sp.value === 'rujuk' ? '' : 'none';
            };
            sp.addEventListener('change', atur);
            atur();

            // ---------- submit ----------
            const form = document.getElementById('form-periksa');
            form.querySelectorAll('button[data-aksi]').forEach(b => b.addEventListener('click', () => document.getElementById('aksi').value = b.dataset.aksi));
            form.addEventListener('submit', e => {
                if (document.getElementById('aksi').value !== 'selesai') return;
                if (!tbDiag.querySelector('select.jenis option[value=primer]:checked')) {
                    e.preventDefault();
                    alert('Isi minimal satu diagnosa primer.');
                    return;
                }
                const nObat = tbObat.children.length + wadahRacikan.children.length;
                if (!confirm(nObat ? `Selesaikan pemeriksaan dan kirim resep (${nObat} item) ke farmasi?` : 'Selesaikan pemeriksaan tanpa resep? Pasien diarahkan ke kasir.')) e.preventDefault();
            });

            // ---------- isi ulang draft ----------
            awal.diagnosa.forEach(d => tambahDiagnosa(d));
            awal.tindakan.forEach(t => tambahTindakan(t));
            awal.obat.forEach(o => tambahObat(o));
            awal.racikan.forEach(r => tambahRacikan(r));
            hitungTotal();

            if (!bisaEdit) {
                document.querySelectorAll('#form-periksa .hapus, #form-periksa .hapus-racikan, #form-periksa .btn-outline-danger, #tambah-racikan, #tambah-tindakan')
                    .forEach(b => b.style.display = 'none');
                ['cari-icd', 'cari-obat'].forEach(id => document.getElementById(id).style.display = 'none');
                document.querySelectorAll('.cari-bahan').forEach(el => el.style.display = 'none');
            }
        })();
    </script>
@endpush
