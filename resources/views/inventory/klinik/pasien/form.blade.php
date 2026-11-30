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
                        <input type="text" name="nik" maxlength="16" inputmode="numeric" class="form-control" value="{{ old('nik', $pasien->nik) }}">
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
                        <input type="date" name="tgl_lahir" class="form-control" value="{{ old('tgl_lahir', optional($pasien->tgl_lahir)->format('Y-m-d')) }}">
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
                        <label>No Kartu (BPJS / polis)</label>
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
