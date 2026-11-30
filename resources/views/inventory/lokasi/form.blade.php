@extends('inventory.layouts.app')

@section('header', $lokasi->exists ? 'Edit Lokasi' : 'Tambah Lokasi')

@section('content')
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">{{ $lokasi->exists ? 'Edit Lokasi ' . $lokasi->nm_lokasi : 'Form Tambah Lokasi' }}</h3>
        </div>
        <form action="{{ $lokasi->exists ? route('inventory.lokasi.update', $lokasi->id_lokasi) : route('inventory.lokasi.store') }}"
            method="POST">
            @csrf
            @if ($lokasi->exists)
                @method('PUT')
            @endif
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="kd_lokasi">Kode</label>
                        <input type="text" name="kd_lokasi" id="kd_lokasi" maxlength="10" placeholder="mis. IGD"
                            class="form-control text-uppercase @error('kd_lokasi') is-invalid @enderror"
                            value="{{ old('kd_lokasi', $lokasi->kd_lokasi) }}">
                        @error('kd_lokasi') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-5 mb-3">
                        <label for="nm_lokasi">Nama Lokasi</label>
                        <input type="text" name="nm_lokasi" id="nm_lokasi" placeholder="mis. Depo IGD"
                            class="form-control @error('nm_lokasi') is-invalid @enderror"
                            value="{{ old('nm_lokasi', $lokasi->nm_lokasi) }}">
                        @error('nm_lokasi') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="jenis">Jenis</label>
                        <select name="jenis" id="jenis" class="form-select @error('jenis') is-invalid @enderror">
                            @foreach (\App\Models\Lokasi::JENIS as $val => $label)
                                <option value="{{ $val }}" @selected(old('jenis', $lokasi->jenis) === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('jenis') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="mb-3">
                    <label for="keterangan">Keterangan</label>
                    <input type="text" name="keterangan" id="keterangan" class="form-control"
                        value="{{ old('keterangan', $lokasi->keterangan) }}">
                </div>

                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="default_masuk" value="1" id="default_masuk"
                        @checked(old('default_masuk', $lokasi->default_masuk))>
                    <label class="form-check-label" for="default_masuk">
                        Default <b>barang masuk</b> (penerimaan dari PBF otomatis masuk ke sini)
                    </label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="default_keluar" value="1" id="default_keluar"
                        @checked(old('default_keluar', $lokasi->default_keluar))>
                    <label class="form-check-label" for="default_keluar">
                        Default <b>barang keluar</b> (penjualan kasir &amp; penyerahan resep mengambil dari sini)
                    </label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input @error('aktif') is-invalid @enderror" type="checkbox" name="aktif"
                        value="1" id="aktif" @checked(old('aktif', $lokasi->aktif))>
                    <label class="form-check-label" for="aktif">Aktif</label>
                    @error('aktif') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                </div>
                <small class="text-muted">Hanya boleh satu lokasi default untuk masing-masing jenis; memilih di sini
                    otomatis melepas status default di lokasi lain.</small>
            </div>
            <div class="card-footer">
                <a href="{{ route('inventory.lokasi.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
@endsection
