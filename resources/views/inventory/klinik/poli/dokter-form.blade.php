@extends('inventory.layouts.app')

@section('header', $dokter->exists ? 'Edit Dokter' : 'Tambah Dokter')

@section('content')
    <form action="{{ $dokter->exists ? route('inventory.poli.dokter-update', $dokter->id_dokter) : route('inventory.poli.dokter-store') }}" method="POST">
        @csrf
        @if ($dokter->exists)
            @method('PUT')
        @endif
        <div class="card card-primary">
            <div class="card-header"><h3 class="card-title">{{ $dokter->exists ? 'Edit ' . $dokter->nm_dokter : 'Dokter Baru' }}</h3></div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <div class="row">
                    <div class="col-md-5 mb-3">
                        <label>Nama Dokter (dengan gelar)</label>
                        <input type="text" name="nm_dokter" maxlength="100" required class="form-control" value="{{ old('nm_dokter', $dokter->nm_dokter) }}" placeholder="dr. Nama Dokter">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Spesialisasi</label>
                        <input type="text" name="spesialisasi" maxlength="100" class="form-control" value="{{ old('spesialisasi', $dokter->spesialisasi) }}" placeholder="Umum / Gigi / Sp.A ...">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Poli Utama</label>
                        <select name="id_poli" class="form-select">
                            <option value="">-- pilih --</option>
                            @foreach ($poli as $p)
                                <option value="{{ $p->id_poli }}" @selected(old('id_poli', $dokter->id_poli) == $p->id_poli)>{{ $p->nm_poli }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>No SIP</label>
                        <input type="text" name="no_sip" maxlength="100" class="form-control" value="{{ old('no_sip', $dokter->no_sip) }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label>SIP berlaku s/d</label>
                        <input type="date" name="sip_sampai" class="form-control" value="{{ old('sip_sampai', optional($dokter->sip_sampai)->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>No STR</label>
                        <input type="text" name="no_str" maxlength="100" class="form-control" value="{{ old('no_str', $dokter->no_str) }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label>Telepon</label>
                        <input type="text" name="tlp" maxlength="30" class="form-control" value="{{ old('tlp', $dokter->tlp) }}">
                    </div>
                    <div class="col-md-2 mb-3 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="aktif" value="1" id="aktif" @checked(old('aktif', $dokter->aktif))>
                            <label class="form-check-label" for="aktif">Aktif</label>
                        </div>
                    </div>
                    <div class="col-md-5 mb-3">
                        <label>Akun Login (level dokter / pemilik)</label>
                        <select name="id_admin" class="form-select">
                            <option value="">-- belum ditautkan --</option>
                            @foreach ($akun as $a)
                                <option value="{{ $a->id_admin }}" @selected(old('id_admin', $dokter->id_admin) == $a->id_admin)>{{ $a->nama_lengkap }} ({{ $a->username }}){{ $a->akses_level === 'pemilik' ? ' - pemilik' : '' }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted">Akun ber-level <b>dokter</b>, atau <b>pemilik</b> bila pemilik klinik juga dokter (dobel fungsi). Hanya yang belum dipakai dokter lain. Buat akunnya di menu Operator.</small>
                    </div>
                </div>

                <h6 class="mt-2">Jadwal Praktik</h6>
                <table class="table table-sm table-bordered" id="tabel-jadwal">
                    <thead><tr><th>Poli</th><th>Hari</th><th>Jam Mulai</th><th>Jam Selesai</th><th>Kuota (0 = bebas)</th><th style="width: 50px"></th></tr></thead>
                    <tbody></tbody>
                </table>
                <button type="button" class="btn btn-sm btn-outline-primary" id="tambah-jadwal"><i class="fas fa-plus"></i> Tambah Jadwal</button>
                <small class="text-muted d-block mt-1">Kalau sebuah poli belum punya jadwal sama sekali, semua dokter poli itu muncul di pendaftaran setiap hari.</small>
            </div>
            <div class="card-footer">
                <a href="{{ route('inventory.poli.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    @php
        $jadwalAwal = old('jadwal', $dokter->exists ? $dokter->jadwal->map(fn ($j) => [
            'id_poli' => $j->id_poli, 'hari' => $j->hari,
            'jam_mulai' => substr($j->jam_mulai, 0, 5), 'jam_selesai' => substr($j->jam_selesai, 0, 5), 'kuota' => $j->kuota,
        ])->values()->all() : []);
        $opsiPoli = $poli->map(fn ($p) => ['id' => $p->id_poli, 'nm' => $p->nm_poli])->values()->all();
    @endphp
    <script>
        (function () {
            const poli = @json($opsiPoli);
            const hari = @json(\App\Models\Dokter::HARI);
            const awal = @json(array_values($jadwalAwal));
            const poliUtama = document.querySelector('select[name=id_poli]');
            const tbody = document.querySelector('#tabel-jadwal tbody');
            let idx = 0;

            function baris(j = {}) {
                const i = idx++;
                const tr = document.createElement('tr');
                const pilihPoli = poli.map(p => `<option value="${p.id}" ${String(p.id) === String(j.id_poli ?? poliUtama.value) ? 'selected' : ''}>${p.nm}</option>`).join('');
                const pilihHari = Object.entries(hari).map(([k, v]) => `<option value="${k}" ${String(k) === String(j.hari ?? 1) ? 'selected' : ''}>${v}</option>`).join('');
                tr.innerHTML = `
                    <td><select name="jadwal[${i}][id_poli]" class="form-select form-select-sm">${pilihPoli}</select></td>
                    <td><select name="jadwal[${i}][hari]" class="form-select form-select-sm">${pilihHari}</select></td>
                    <td><input type="time" name="jadwal[${i}][jam_mulai]" value="${j.jam_mulai ?? '08:00'}" required class="form-control form-control-sm"></td>
                    <td><input type="time" name="jadwal[${i}][jam_selesai]" value="${j.jam_selesai ?? '12:00'}" required class="form-control form-control-sm"></td>
                    <td><input type="number" min="0" name="jadwal[${i}][kuota]" value="${j.kuota ?? 0}" class="form-control form-control-sm"></td>
                    <td><button type="button" class="btn btn-danger btn-sm">&times;</button></td>`;
                tr.querySelector('button').addEventListener('click', () => tr.remove());
                tbody.appendChild(tr);
            }

            document.getElementById('tambah-jadwal').addEventListener('click', () => baris());
            awal.forEach(j => baris(j));
        })();
    </script>
@endpush
