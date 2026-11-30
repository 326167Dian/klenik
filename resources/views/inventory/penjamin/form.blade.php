@extends('inventory.layouts.app')

@section('header', $p->exists ? 'Edit Penjamin' : 'Tambah Penjamin')

@section('content')
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">{{ $p->exists ? 'Edit ' . $p->nm_penjamin : 'Form Tambah Penjamin' }}</h3>
        </div>
        <form action="{{ $p->exists ? route('inventory.penjamin.update', $p->id_penjamin) : route('inventory.penjamin.store') }}" method="POST">
            @csrf
            @if ($p->exists)
                @method('PUT')
            @endif
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        @foreach ($errors->all() as $e)
                            <div>{{ $e }}</div>
                        @endforeach
                    </div>
                @endif
                @php $umum = $p->kd_penjamin === 'UMUM'; @endphp

                <h6 class="text-muted">Identitas</h6>
                <div class="row">
                    <div class="col-md-2 mb-3">
                        <label>Kode</label>
                        <input type="text" name="kd_penjamin" maxlength="15" class="form-control text-uppercase"
                            value="{{ old('kd_penjamin', $p->kd_penjamin) }}" @readonly($umum) placeholder="mis. ADMEDIKA">
                    </div>
                    <div class="col-md-5 mb-3">
                        <label>Nama Penjamin</label>
                        <input type="text" name="nm_penjamin" class="form-control" value="{{ old('nm_penjamin', $p->nm_penjamin) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Jenis</label>
                        <select name="jenis" class="form-select">
                            @foreach (\App\Models\Penjamin::JENIS as $val => $label)
                                <option value="{{ $val }}" @selected(old('jenis', $p->jenis) === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="aktif" value="1" id="aktif"
                                @checked(old('aktif', $p->aktif)) @disabled($umum)>
                            <label class="form-check-label" for="aktif">Aktif</label>
                        </div>
                    </div>
                </div>

                <h6 class="text-muted mt-2">Aturan Harga Obat</h6>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label>Dasar Harga</label>
                        <select name="dasar_harga" class="form-select" id="dasar">
                            @foreach (\App\Models\Penjamin::DASAR as $val => $label)
                                <option value="{{ $val }}" @selected(old('dasar_harga', $p->dasar_harga) === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Margin Default (%)</label>
                        <input type="number" step="any" name="margin_persen" class="form-control" id="margin"
                            value="{{ old('margin_persen', $p->margin_persen ?? 0) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Pembulatan ke atas (Rp)</label>
                        <select name="pembulatan" class="form-select" id="bulat">
                            @foreach ([1 => 'Tidak dibulatkan', 50 => '50', 100 => '100', 500 => '500', 1000 => '1.000'] as $val => $label)
                                <option value="{{ $val }}" @selected((int) old('pembulatan', $p->pembulatan) === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Ditanggung Penjamin (%)</label>
                        <input type="number" step="any" min="0" max="100" name="ditanggung_persen" class="form-control"
                            value="{{ old('ditanggung_persen', $p->ditanggung_persen ?? 0) }}">
                    </div>
                </div>
                <div class="alert alert-light border small py-2" id="contoh"></div>

                <h6 class="text-muted mt-2">Kontrak</h6>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label>No Kontrak / PKS</label>
                        <input type="text" name="no_kontrak" class="form-control" value="{{ old('no_kontrak', $p->no_kontrak) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Berlaku s/d</label>
                        <input type="date" name="kontrak_sampai" class="form-control"
                            value="{{ old('kontrak_sampai', optional($p->kontrak_sampai)->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-5 mb-3">
                        <label>Kontak (PIC / telp / email)</label>
                        <input type="text" name="kontak" class="form-control" value="{{ old('kontak', $p->kontak) }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label>Keterangan</label>
                    <input type="text" name="keterangan" class="form-control" value="{{ old('keterangan', $p->keterangan) }}">
                </div>
            </div>
            <div class="card-footer">
                <a href="{{ $p->exists ? route('inventory.penjamin.show', $p->id_penjamin) : route('inventory.penjamin.index') }}"
                    class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const label = { harga_jual: 'harga jual reguler', hpp: 'HPP', hna: 'HNA' };
            const el = id => document.getElementById(id);
            function contoh() {
                const dasar = 10000, m = parseFloat(el('margin').value) || 0, b = parseInt(el('bulat').value) || 1;
                let h = dasar * (1 + m / 100);
                h = b > 1 ? Math.ceil(Math.round(h * 10000) / 10000 / b) * b : Math.round(h * 100) / 100;
                el('contoh').innerHTML = `Contoh: ${label[el('dasar').value]} Rp 10.000 &rarr; harga penjamin <b>Rp ${h.toLocaleString('id-ID')}</b>.
                    Margin per jenis obat dan harga khusus per barang bisa diatur setelah disimpan.`;
            }
            ['dasar', 'margin', 'bulat'].forEach(id => el(id).addEventListener('input', contoh));
            contoh();
        })();
    </script>
@endpush
