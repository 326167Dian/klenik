@extends('inventory.layouts.app')

@section('header', $pasien->exists ? 'Edit Pasien' : 'Pasien Baru')

@section('content')
    <form action="{{ $pasien->exists ? route('inventory.pasien.update', $pasien->id_pasien) : route('inventory.pasien.store') }}" method="POST">
        @csrf
        @if ($pasien->exists)
            @method('PUT')
        @endif
        <input type="hidden" name="kembali" value="{{ $kembaliKe }}">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">{{ $pasien->exists ? 'Edit Pasien RM ' . $pasien->no_rm : 'Data Pasien Baru (No RM dibuat otomatis)' }}</h3>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <h6 class="text-muted">Identitas</h6>
                <div class="row">
                    <div class="col-md-5 mb-3">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="nm_pasien" maxlength="100" required class="form-control" value="{{ old('nm_pasien', $pasien->nm_pasien) }}" autofocus>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>NIK</label>
                        <input type="text" name="nik" id="nik" maxlength="16" inputmode="numeric" class="form-control" value="{{ old('nik', $pasien->nik) }}" autocomplete="off">
                        <small class="text-muted" id="nik-status">Ketik NIK lalu Enter untuk cek pasien lama.</small>
                    </div>
                    <div class="col-12 d-none" id="nik-found">
                        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <b>NIK ini sudah terdaftar sebagai pasien.</b><br>
                                <span id="nik-found-info"></span>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="#" id="nik-found-lihat" class="btn btn-sm btn-outline-secondary">Lihat Data</a>
                                <a href="#" id="nik-found-pakai" class="btn btn-sm btn-primary">Gunakan pasien ini &rarr; Daftar Kunjungan</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label>Jenis Kelamin *</label>
                        <select name="jk" class="form-select">
                            <option value="L" @selected(old('jk', $pasien->jk) === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('jk', $pasien->jk) === 'P')>Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label>Gol. Darah</label>
                        <select name="gol_darah" class="form-select">
                            <option value="">-</option>
                            @foreach (['A', 'B', 'AB', 'O'] as $g)
                                <option value="{{ $g }}" @selected(old('gol_darah', $pasien->gol_darah) === $g)>{{ $g }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" maxlength="60" class="form-control" value="{{ old('tempat_lahir', $pasien->tempat_lahir) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Tanggal Lahir</label>
                        <input type="date" name="tgl_lahir" id="tgl_lahir" class="form-control" value="{{ old('tgl_lahir', optional($pasien->tgl_lahir)->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Umur (kalau lupa tanggal lahir)</label>
                        <div class="d-flex gap-1">
                            <input type="number" id="umur_tahun" class="form-control form-control-sm" placeholder="Thn" min="0" max="150">
                            <input type="number" id="umur_bulan" class="form-control form-control-sm" placeholder="Bln lahir" min="1" max="12">
                            <input type="number" id="umur_tanggal" class="form-control form-control-sm" placeholder="Tgl lahir" min="1" max="31">
                        </div>
                        <small class="text-muted" id="umur-hasil"></small>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Telepon / WA</label>
                        <input type="text" name="tlp" maxlength="30" class="form-control" value="{{ old('tlp', $pasien->tlp) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Pekerjaan</label>
                        <input type="text" name="pekerjaan" maxlength="60" class="form-control" value="{{ old('pekerjaan', $pasien->pekerjaan) }}">
                    </div>
                    <div class="col-md-8 mb-3">
                        <label>Alamat</label>
                        <input type="text" name="alamat" maxlength="255" class="form-control" value="{{ old('alamat', $pasien->alamat) }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Penanggung Jawab / Keluarga</label>
                        <input type="text" name="nm_penanggung" maxlength="100" class="form-control" value="{{ old('nm_penanggung', $pasien->nm_penanggung) }}">
                    </div>
                </div>

                <h6 class="text-muted mt-2">Klinis &amp; Penjamin</h6>
                <div class="row">
                    <div class="col-12 mb-3">
                        <label>Catatan</label>
                        <input type="text" name="catatan" maxlength="500" class="form-control" value="{{ old('catatan', $pasien->catatan) }}">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-5 mb-3">
                        <label class="text-danger">Riwayat Alergi Obat/Makanan</label>
                        <input type="text" name="alergi" maxlength="255" class="form-control" value="{{ old('alergi', $pasien->alergi) }}" placeholder="kosongkan bila tidak ada">
                        <small class="text-muted">Akan tampil sebagai peringatan merah di pendaftaran, pemeriksaan, dan farmasi.</small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Penjamin Default</label>
                        <select name="id_penjamin" class="form-select">
                            @foreach ($penjamin as $pj)
                                <option value="{{ $pj->id_penjamin }}" @selected(old('id_penjamin', $pasien->id_penjamin) == $pj->id_penjamin)>{{ $pj->nm_penjamin }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>No Kartu Penjamin (BPJS / polis)</label>
                        <input type="text" name="no_kartu" maxlength="50" class="form-control" value="{{ old('no_kartu', $pasien->no_kartu) }}">
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <a href="{{ $kembaliKe === 'pendaftaran' ? route('inventory.pendaftaran.create') : route('inventory.pasien.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">{{ $kembaliKe === 'pendaftaran' ? 'Simpan & Lanjut Daftar Kunjungan' : 'Simpan' }}</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    // Cek NIK ke data pasien yang sudah tersimpan (seperti pencarian NIK di eClinic):
    // Enter atau 16 digit -> cari; jika ada, tawarkan pakai pasien lama agar tidak dobel.
    (function () {
        const nik = document.getElementById('nik');
        if (! nik) return;
        const status = document.getElementById('nik-status');
        const box = document.getElementById('nik-found');
        const info = document.getElementById('nik-found-info');
        const lihat = document.getElementById('nik-found-lihat');
        const pakai = document.getElementById('nik-found-pakai');
        const searchUrl = @json(route('inventory.pasien.search'));
        const showUrl = @json(route('inventory.pasien.show', '__ID__'));
        const daftarUrl = @json(route('inventory.pendaftaran.create', ['pasien' => '__ID__']));
        const pasienIni = @json($pasien->exists ? $pasien->id_pasien : null);
        let terakhir = '';

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

        async function cek(pindahFokus) {
            const v = nik.value.replace(/\D/g, '');
            nik.value = v;
            if (v.length === 16 && v === terakhir && ! pindahFokus) return; // sudah dicek, hasil tetap
            box.classList.add('d-none');
            if (v.length !== 16) {
                terakhir = '';
                status.className = v.length ? 'text-danger' : 'text-muted';
                status.textContent = v.length ? 'NIK harus 16 digit (sekarang ' + v.length + ').' : 'Ketik NIK lalu Enter untuk cek pasien lama.';
                return;
            }
            terakhir = v;
            status.className = 'text-muted';
            status.textContent = 'Mengecek data pasien…';
            try {
                const res = await fetch(searchUrl + '?q=' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' } });
                const rows = res.ok ? await res.json() : [];
                const p = rows.find(r => r.nik === v && r.id_pasien !== pasienIni);
                if (p) {
                    info.innerHTML = 'RM <b>' + esc(p.no_rm) + '</b> · ' + esc(p.nm_pasien) + ' (' + (p.jk === 'P' ? 'P' : 'L') + (p.umur ? ', ' + esc(p.umur) : '') + ')'
                        + (p.tgl_lahir ? ' · Lahir ' + esc(p.tgl_lahir) : '')
                        + (p.alamat ? '<br>' + esc(p.alamat) : '')
                        + (p.kunjungan_terakhir ? '<br><small>Kunjungan terakhir: ' + esc(p.kunjungan_terakhir) + '</small>' : '');
                    lihat.href = showUrl.replace('__ID__', p.id_pasien);
                    pakai.href = daftarUrl.replace('__ID__', p.id_pasien);
                    box.classList.remove('d-none');
                    status.className = 'text-danger';
                    status.textContent = 'Sudah terdaftar — jangan buat pasien ganda.';
                    pakai.focus();
                } else {
                    status.className = 'text-success';
                    status.textContent = '✓ NIK belum terdaftar, lanjutkan isi data pasien baru.';
                    if (pindahFokus) document.querySelector('[name=jk]')?.focus();
                }
            } catch (e) {
                status.className = 'text-muted';
                status.textContent = 'Gagal mengecek NIK, silakan lanjutkan.';
            }
        }

        nik.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); cek(true); } });
        nik.addEventListener('input', () => { if (nik.value.replace(/\D/g, '').length === 16) cek(false); else { box.classList.add('d-none'); terakhir = ''; } });
        nik.addEventListener('blur', () => cek(false));
    })();

    // Sinkronisasi dua arah Tanggal Lahir <-> Umur (Tahun/Bulan/Tanggal lahir).
    // Banyak pasien lansia tidak ingat tanggal lahir pastinya, tapi ingat umurnya
    // sekarang + bulan & tanggal lahirnya (mis. "48 tahun, lahir bulan 4 tanggal 29") --
    // dari situ tahun lahirnya bisa dihitung balik.
    (function () {
        const tglLahir = document.getElementById('tgl_lahir');
        const umurTahun = document.getElementById('umur_tahun');
        const umurBulan = document.getElementById('umur_bulan');
        const umurTanggal = document.getElementById('umur_tanggal');
        const umurHasil = document.getElementById('umur-hasil');
        if (! tglLahir || ! umurTahun || ! umurBulan || ! umurTanggal) return;

        const namaBulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        function diffUmur(lahir, now) {
            let tahun = now.getFullYear() - lahir.getFullYear();
            let bulan = now.getMonth() - lahir.getMonth();
            let hari = now.getDate() - lahir.getDate();
            if (hari < 0) {
                bulan--;
                hari += new Date(now.getFullYear(), now.getMonth(), 0).getDate();
            }
            if (bulan < 0) {
                tahun--;
                bulan += 12;
            }
            return { tahun, bulan, hari };
        }

        function tampilkanHasil(lahir) {
            if (! umurHasil) return;
            const d = diffUmur(lahir, new Date());
            umurHasil.textContent = '= ' + lahir.getDate() + ' ' + namaBulan[lahir.getMonth() + 1] + ' ' + lahir.getFullYear()
                + ' (' + d.tahun + ' Th ' + d.bulan + ' Bl ' + d.hari + ' Hr)';
        }

        // Tanggal Lahir diisi langsung (tahu pastinya) -> isi ulang 3 kotak Umur.
        function dariTanggalLahir() {
            if (! tglLahir.value) {
                umurTahun.value = umurBulan.value = umurTanggal.value = '';
                if (umurHasil) umurHasil.textContent = '';
                return;
            }
            const lahir = new Date(tglLahir.value);
            if (isNaN(lahir)) return;
            const d = diffUmur(lahir, new Date());
            umurTahun.value = d.tahun;
            umurBulan.value = lahir.getMonth() + 1;
            umurTanggal.value = lahir.getDate();
            tampilkanHasil(lahir);
        }

        // 3 kotak Umur diisi (tidak tahu tanggal lahir pastinya) -> hitung balik Tanggal Lahir.
        // Bulan/Tanggal boleh kosong kalau pasien cuma ingat umurnya saja -- dianggap
        // lahir 1 Januari (perkiraan) supaya umur tetap tersimpan & tampil, bukan kosong.
        function dariUmur() {
            if (umurTahun.value.trim() === '') return;
            const tahun = parseInt(umurTahun.value, 10);
            if (! Number.isInteger(tahun) || tahun < 0) return;

            const bulanDiisi = umurBulan.value.trim() !== '';
            const tanggalDiisi = umurTanggal.value.trim() !== '';
            const bulan = bulanDiisi ? parseInt(umurBulan.value, 10) : 1;
            const tanggal = tanggalDiisi ? parseInt(umurTanggal.value, 10) : 1;
            if (bulan < 1 || bulan > 12 || tanggal < 1 || tanggal > 31) return;

            const now = new Date();
            const sudahUlangTahun = (now.getMonth() + 1 > bulan) || (now.getMonth() + 1 === bulan && now.getDate() >= tanggal);
            const tahunLahir = now.getFullYear() - tahun - (sudahUlangTahun ? 0 : 1);
            const lahir = new Date(tahunLahir, bulan - 1, tanggal);

            if (lahir.getMonth() !== bulan - 1 || lahir.getDate() !== tanggal) {
                if (umurHasil) umurHasil.textContent = 'Tanggal tidak valid untuk bulan tsb.';
                return;
            }

            const pad = n => String(n).padStart(2, '0');
            tglLahir.value = lahir.getFullYear() + '-' + pad(lahir.getMonth() + 1) + '-' + pad(lahir.getDate());

            if (umurHasil) {
                if (bulanDiisi && tanggalDiisi) {
                    tampilkanHasil(lahir);
                } else {
                    umurHasil.textContent = '≈ tahun lahir ' + lahir.getFullYear() + ' (perkiraan, bulan/tanggal lahir tidak diketahui)';
                }
            }
        }

        tglLahir.addEventListener('change', dariTanggalLahir);
        [umurTahun, umurBulan, umurTanggal].forEach(el => el.addEventListener('input', dariUmur));

        dariTanggalLahir();
    })();
</script>
@endpush
