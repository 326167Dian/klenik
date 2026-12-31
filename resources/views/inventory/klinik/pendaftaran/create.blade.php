@extends('inventory.layouts.app')

@section('header', 'Pendaftaran Kunjungan')

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <form action="{{ route('inventory.pendaftaran.store') }}" method="POST" id="form-daftar">
                @csrf
                <div class="card card-primary">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0">Daftarkan Pasien ke Poli</h3>
                        <a href="{{ route('inventory.pasien.create', ['kembali' => 'pendaftaran']) }}" class="btn btn-sm btn-success">
                            <i class="feather icon-user-plus"></i> Pasien Baru
                        </a>
                    </div>
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                        @endif

                        <div class="position-relative mb-3">
                            <label>1. Cari Pasien</label>
                            <input type="text" id="cari-pasien" class="form-control" autocomplete="off"
                                value="{{ $pasien->nm_pasien ?? '' }}"
                                placeholder="Ketik nama / No RM / NIK / no BPJS / telepon (min. 2 karakter)">
                            <input type="hidden" name="id_pasien" id="id_pasien" value="{{ old('id_pasien', $pasien->id_pasien ?? '') }}">
                            <div id="hasil-pasien" class="list-group position-absolute w-100 shadow" style="z-index: 1050; max-height: 340px; overflow-y: auto;"></div>
                        </div>
                        <div id="kartu-pasien" class="alert alert-light border {{ $pasien ? '' : 'd-none' }}">
                            @if ($pasien)
                                <b>{{ $pasien->nm_pasien }}</b> &middot; RM <b>{{ $pasien->no_rm }}</b> &middot; {{ $pasien->jk }} &middot; {{ $pasien->umur() }}
                                <br><small>{{ $pasien->alamat }} {{ $pasien->tlp ? '· ' . $pasien->tlp : '' }}</small>
                                @if ($pasien->alergi)<br><span class="badge bg-danger">ALERGI: {{ $pasien->alergi }}</span>@endif
                            @endif
                        </div>

                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label>2. Tanggal</label>
                                <input type="date" name="tgl_kunjungan" id="tgl" class="form-control" min="{{ now()->format('Y-m-d') }}"
                                    value="{{ old('tgl_kunjungan', now()->format('Y-m-d')) }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label>3. Poli</label>
                                <select name="id_poli" id="poli" class="form-select" required>
                                    @foreach ($poli as $p)
                                        <option value="{{ $p->id_poli }}" @selected(old('id_poli') == $p->id_poli)>{{ $p->nm_poli }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label>4. Dokter</label>
                                <select name="id_dokter" id="dokter" class="form-select">
                                    <option value="">-- memuat --</option>
                                </select>
                                <small class="text-muted" id="info-dokter"></small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label>5. Penjamin</label>
                                <select name="id_penjamin" id="penjamin" class="form-select">
                                    @foreach ($penjamin as $pj)
                                        <option value="{{ $pj->id_penjamin }}" @selected(old('id_penjamin', $pasien->id_penjamin ?? null) == $pj->id_penjamin)>{{ $pj->nm_penjamin }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label>No Kartu Penjamin (BPJS / polis)</label>
                                <input type="text" name="no_kartu" id="no_kartu" maxlength="50" class="form-control" value="{{ old('no_kartu', $pasien->no_kartu ?? '') }}">
                            </div>
                            <div class="col-12 mb-3">
                                <label>Keluhan Utama</label>
                                <textarea name="keluhan" maxlength="255" rows="3" class="form-control" placeholder="mis. demam 3 hari, batuk pilek sejak kemarin">{{ old('keluhan') }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><i class="feather icon-check"></i> Daftarkan &amp; Cetak Antrean</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Pendaftar Hari Ini</h3>
                    <a href="{{ route('inventory.antrean.index') }}" class="btn btn-sm btn-light">Antrean</a>
                </div>
                <div class="card-body p-2">
                    @forelse ($hariIni as $k)
                        <div class="d-flex justify-content-between border-bottom py-1 small">
                            <div>
                                <b>{{ $k->kodeAntrian() }}</b> {{ $k->pasien->nm_pasien }}
                                <br><span class="text-muted">{{ $k->poli->nm_poli }} &middot; {{ $k->dokter->nm_dokter ?? '-' }}</span>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-{{ $k->statusWarna() }}">{{ $k->statusLabel() }}</span><br>
                                <a href="{{ route('inventory.pendaftaran.tiket', $k->id_kunjungan) }}" target="_blank">tiket</a>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small p-2">Belum ada pendaftar hari ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const urlCari = @json(route('inventory.pasien.search'));
            const urlDokter = @json(route('inventory.pendaftaran.dokter-poli'));
            const input = document.getElementById('cari-pasien');
            const hasil = document.getElementById('hasil-pasien');
            const kartu = document.getElementById('kartu-pasien');
            const poli = document.getElementById('poli');
            const tgl = document.getElementById('tgl');
            const dokter = document.getElementById('dokter');
            const oldDokter = @json(old('id_dokter'));
            let timer = null;
            let items = [];
            let aktif = -1;
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

            function kosongkanHasil() {
                hasil.innerHTML = '';
                items = [];
                aktif = -1;
            }

            function sorot() {
                const els = hasil.querySelectorAll('.list-group-item-action');
                els.forEach((el, i) => el.classList.toggle('active', i === aktif));
                if (aktif >= 0 && els[aktif]) els[aktif].scrollIntoView({ block: 'nearest' });
            }

            function pilih(p) {
                document.getElementById('id_pasien').value = p.id_pasien;
                kartu.classList.remove('d-none');
                kartu.innerHTML = `<b>${esc(p.nm_pasien)}</b> &middot; RM <b>${esc(p.no_rm)}</b> &middot; ${esc(p.jk)} &middot; ${esc(p.umur)}
                    <br><small>${esc(p.alamat || '')} ${p.tlp ? '· ' + esc(p.tlp) : ''} ${p.kunjungan_terakhir ? '· terakhir berobat ' + esc(p.kunjungan_terakhir) : '· pasien baru'}</small>
                    ${p.alergi ? `<br><span class="badge bg-danger">ALERGI: ${esc(p.alergi)}</span>` : ''}`;
                if (p.id_penjamin) document.getElementById('penjamin').value = p.id_penjamin;
                document.getElementById('no_kartu').value = p.no_kartu || '';
                kosongkanHasil();
                input.value = p.nm_pasien;
            }

            async function muatDokter() {
                dokter.innerHTML = '<option value="">-- memuat --</option>';
                const res = await fetch(`${urlDokter}?poli=${poli.value}&tgl=${tgl.value}`, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                dokter.innerHTML = '<option value="">-- belum ditentukan --</option>';
                data.forEach(d => {
                    const o = document.createElement('option');
                    o.value = d.id_dokter;
                    o.disabled = d.penuh;
                    o.textContent = `${d.nm_dokter}${d.jam ? ' (' + d.jam + ')' : ''} — ${d.terdaftar}${d.kuota ? '/' + d.kuota : ''} pasien${d.penuh ? ' · PENUH' : ''}`;
                    dokter.appendChild(o);
                });
                const tersedia = data.filter(d => !d.penuh);
                if (oldDokter && data.some(d => String(d.id_dokter) === String(oldDokter))) dokter.value = oldDokter;
                else if (tersedia.length === 1) dokter.value = tersedia[0].id_dokter;
                document.getElementById('info-dokter').textContent = data.length ? '' : 'Tidak ada dokter terjadwal di poli ini pada tanggal tsb.';
            }

            input.addEventListener('input', () => {
                clearTimeout(timer);
                const q = input.value.trim();
                if (q.length < 2) { kosongkanHasil(); return; }
                timer = setTimeout(async () => {
                    const res = await fetch(`${urlCari}?q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    items = data;
                    aktif = -1;
                    hasil.innerHTML = data.length ? '' : `<div class="list-group-item text-muted">Tidak ditemukan. <a href="{{ route('inventory.pasien.create', ['kembali' => 'pendaftaran']) }}">Daftarkan pasien baru</a></div>`;
                    data.forEach((p, i) => {
                        const a = document.createElement('a');
                        a.href = 'javascript:void(0)';
                        a.className = 'list-group-item list-group-item-action';
                        a.innerHTML = `<b>${esc(p.nm_pasien)}</b> <small class="text-muted">RM ${esc(p.no_rm)} · ${esc(p.jk)} · ${esc(p.umur)} · ${esc(p.tgl_lahir || '')}</small>
                            <br><small>${esc(p.alamat || '')}</small> ${p.alergi ? '<span class="badge bg-danger">alergi</span>' : ''}`;
                        a.addEventListener('mouseenter', () => { aktif = i; sorot(); });
                        a.addEventListener('click', () => pilih(p));
                        hasil.appendChild(a);
                    });
                }, 300);
            });
            document.addEventListener('click', e => { if (!hasil.contains(e.target) && e.target !== input) kosongkanHasil(); });
            input.addEventListener('keydown', e => {
                if (e.key === 'ArrowDown') {
                    if (! items.length) return;
                    e.preventDefault();
                    aktif = (aktif + 1) % items.length;
                    sorot();
                } else if (e.key === 'ArrowUp') {
                    if (! items.length) return;
                    e.preventDefault();
                    aktif = (aktif - 1 + items.length) % items.length;
                    sorot();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (aktif >= 0 && items[aktif]) pilih(items[aktif]);
                    else if (items.length === 1) pilih(items[0]);
                } else if (e.key === 'Escape') {
                    kosongkanHasil();
                }
            });
            poli.addEventListener('change', muatDokter);
            tgl.addEventListener('change', muatDokter);
            document.getElementById('form-daftar').addEventListener('submit', e => {
                if (!document.getElementById('id_pasien').value) { e.preventDefault(); alert('Pilih pasien dulu.'); input.focus(); }
            });
            muatDokter();

            @if (session('cetak_tiket'))
                window.open(@json(route('inventory.pendaftaran.tiket', session('cetak_tiket'))), '_blank');
            @endif
        })();
    </script>
@endpush
