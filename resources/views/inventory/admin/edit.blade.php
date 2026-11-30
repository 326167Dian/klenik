@extends('inventory.layouts.app')

@section('header', 'Ubah Operator')

@section('content')
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">Form Ubah Data Operator</h3>
        </div>

        <form action="{{ route('inventory.admin.update', $admin->id_admin) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="username">Username</label>
                        <input type="text" name="username" id="username"
                            class="form-control @error('username') is-invalid @enderror" placeholder="Username"
                            value="{{ old('username', $admin->username) }}">
                        @error('username') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="password">Password</label>
                        <input type="text" name="password" id="password"
                            class="form-control @error('password') is-invalid @enderror" placeholder="Password">
                        <small class="text-muted">Apabila password tidak diubah, dikosongkan saja.</small>
                        @error('password') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="akses_level">Akses Level</label>
                        <select class="form-control" name="akses_level" id="akses_level">
                            <option value="pemilik" {{ old('akses_level', $admin->akses_level) == 'pemilik' ? 'selected' : '' }}>Pemilik</option>
                            <option value="apoteker" {{ old('akses_level', $admin->akses_level) == 'apoteker' ? 'selected' : '' }}>Apoteker</option>
                            <option value="dokter" {{ old('akses_level', $admin->akses_level) == 'dokter' ? 'selected' : '' }}>Dokter</option>
                            <option value="perawat" {{ old('akses_level', $admin->akses_level) == 'perawat' ? 'selected' : '' }}>Perawat</option>
                            <option value="petugas" {{ old('akses_level', $admin->akses_level) == 'petugas' ? 'selected' : '' }}>Petugas</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" id="nama_lengkap"
                            class="form-control @error('nama_lengkap') is-invalid @enderror" placeholder="Nama Lengkap"
                            value="{{ old('nama_lengkap', $admin->nama_lengkap) }}">
                        @error('nama_lengkap') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="no_telp">Telp/HP</label>
                        <input type="text" name="no_telp" id="no_telp"
                            class="form-control @error('no_telp') is-invalid @enderror" placeholder="No Telepon"
                            value="{{ old('no_telp', $admin->no_telp) }}">
                        @error('no_telp') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Blokir</label><br>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="blokir" id="blokir_y" value="Y" {{ $admin->blokir == 'Y' ? 'checked' : '' }}>
                            <label class="form-check-label" for="blokir_y">Y</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="blokir" id="blokir_n" value="N" {{ $admin->blokir == 'N' ? 'checked' : '' }}>
                            <label class="form-check-label" for="blokir_n">N</label>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="nama_bank">Nama Bank/E-wallet</label>
                        <input type="text" name="nama_bank" id="nama_bank"
                            class="form-control @error('nama_bank') is-invalid @enderror" placeholder="Contoh: BCA, DANA"
                            value="{{ old('nama_bank', $admin->nama_bank) }}">
                        @error('nama_bank') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="rekening_bank">No. Rekening</label>
                        <input type="text" name="rekening_bank" id="rekening_bank"
                            class="form-control @error('rekening_bank') is-invalid @enderror" placeholder="No. Rekening"
                            value="{{ old('rekening_bank', $admin->rekening_bank) }}">
                        @error('rekening_bank') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        <small class="text-muted">Dipakai di info transfer Slip Gaji.</small>
                    </div>
                </div>

                <hr>

                <div class="row">
                    @foreach ($groups as $groupName => $items)
                        <div class="col-md-3 form-group">
                            <label class="fw-bold">{{ $groupName }}</label>
                            @foreach ($items as $column => $label)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="{{ $column }}"
                                        id="{{ $column }}" value="Y" {{ $admin->{$column} == 'Y' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="{{ $column }}">{{ $label }}</label>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card-footer">
                <a href="{{ route('inventory.admin.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
@endsection
