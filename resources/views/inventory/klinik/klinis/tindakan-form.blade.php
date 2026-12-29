@extends('inventory.layouts.app')

@section('header', $t->exists ? 'Edit Tindakan' : 'Tambah Tindakan')

@section('content')
    <div class="card card-primary">
        <div class="card-header"><h3 class="card-title">{{ $t->exists ? 'Edit ' . $t->nm_tindakan : 'Tindakan Baru' }}</h3></div>
        <form action="{{ $t->exists ? route('inventory.klinis.tindakan-update', $t->id_tindakan) : route('inventory.klinis.tindakan-store') }}" method="POST">
            @csrf
            @if ($t->exists)
                @method('PUT')
            @endif
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <div class="row">
                    <div class="col-md-2 mb-3">
                        <label>Kode</label>
                        <input type="text" name="kd_tindakan" maxlength="20" required class="form-control text-uppercase" value="{{ old('kd_tindakan', $t->kd_tindakan) }}">
                    </div>
                    <div class="col-md-5 mb-3">
                        <label>Nama Tindakan</label>
                        <input type="text" name="nm_tindakan" maxlength="150" required class="form-control" value="{{ old('nm_tindakan', $t->nm_tindakan) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Kategori</label>
                        <select name="kategori" class="form-select">
                            @foreach (\App\Models\Tindakan::KATEGORI as $val => $label)
                                <option value="{{ $val }}" @selected(old('kategori', $t->kategori) === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label>Kode ICD-9-CM</label>
                        <input type="text" name="kode_icd9" maxlength="10" class="form-control" value="{{ old('kode_icd9', $t->kode_icd9) }}">
                    </div>
                    @foreach (\App\Models\Tindakan::KOMPONEN as $kolom => $label)
                        <div class="col-md-2 mb-3">
                            <label>{{ $label }} (Rp)</label>
                            <input type="number" min="0" step="any" name="{{ $kolom }}" required class="form-control komponen-tarif" value="{{ old($kolom, $t->{$kolom} ?? 0) }}">
                        </div>
                    @endforeach
                    <div class="col-md-2 mb-3">
                        <label>Tarif (Rp)</label>
                        <input type="text" id="tarif-total" class="form-control fw-bold" readonly>
                        <small class="text-muted">Jumlah semua jasa.</small>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Tipe</label>
                        <input type="text" name="tipe" maxlength="20" class="form-control text-uppercase" value="{{ old('tipe', $t->tipe ?? 'REGULER') }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Paket BHP (opsional)</label>
                        <select name="id_paket_bhp" class="form-select">
                            <option value="">-- tanpa paket --</option>
                            @foreach ($paket as $pk)
                                <option value="{{ $pk->id_paket_bhp }}" @selected(old('id_paket_bhp', $t->id_paket_bhp) == $pk->id_paket_bhp)>{{ $pk->nm_paket }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="aktif" value="1" id="aktif" @checked(old('aktif', $t->aktif))>
                            <label class="form-check-label" for="aktif">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <a href="{{ route('inventory.klinis.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const isian = document.querySelectorAll('.komponen-tarif');
            const total = document.getElementById('tarif-total');
            const hitung = () => {
                let n = 0;
                isian.forEach(i => n += parseFloat(i.value) || 0);
                total.value = n.toLocaleString('id-ID');
            };
            isian.forEach(i => i.addEventListener('input', hitung));
            hitung();
        })();
    </script>
@endsection
