@extends('inventory.layouts.app')

@section('header', $poli->exists ? 'Edit Poli' : 'Tambah Poli')

@section('content')
    <div class="card card-primary">
        <div class="card-header"><h3 class="card-title">{{ $poli->exists ? 'Edit ' . $poli->nm_poli : 'Poli Baru' }}</h3></div>
        <form action="{{ $poli->exists ? route('inventory.poli.poli-update', $poli->id_poli) : route('inventory.poli.poli-store') }}" method="POST">
            @csrf
            @if ($poli->exists)
                @method('PUT')
            @endif
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <div class="row">
                    <div class="col-md-2 mb-3">
                        <label>Kode</label>
                        <input type="text" name="kd_poli" maxlength="10" class="form-control text-uppercase" value="{{ old('kd_poli', $poli->kd_poli) }}" placeholder="mis. GIGI">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Nama Poli</label>
                        <input type="text" name="nm_poli" maxlength="100" class="form-control" value="{{ old('nm_poli', $poli->nm_poli) }}" placeholder="mis. Poli Gigi">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label>Huruf Antrean</label>
                        <input type="text" name="kode_antrian" maxlength="3" class="form-control text-uppercase" value="{{ old('kode_antrian', $poli->kode_antrian) }}">
                        <small class="text-muted">mis. A → A-001</small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Depo Farmasi Pelayan Resep</label>
                        <select name="id_lokasi_depo" class="form-select">
                            <option value="">-- pilih --</option>
                            @foreach ($depo as $l)
                                <option value="{{ $l->id_lokasi }}" @selected(old('id_lokasi_depo', $poli->id_lokasi_depo) == $l->id_lokasi)>{{ $l->kd_lokasi }} - {{ $l->nm_lokasi }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="aktif" value="1" id="aktif" @checked(old('aktif', $poli->aktif))>
                    <label class="form-check-label" for="aktif">Aktif</label>
                </div>
            </div>
            <div class="card-footer">
                <a href="{{ route('inventory.poli.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
@endsection
