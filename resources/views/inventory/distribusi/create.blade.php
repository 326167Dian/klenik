@extends('inventory.layouts.app')

@section('header', 'Buat Permintaan Distribusi')

@section('content')
    <form action="{{ route('inventory.distribusi.store') }}" method="POST" id="form-distribusi">
        @csrf
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">Permintaan Distribusi Stok</h3>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        @foreach ($errors->all() as $e)
                            <div>{{ $e }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-2 mb-3">
                        <label>Tanggal</label>
                        <input type="date" name="tgl_distribusi" class="form-control"
                            value="{{ old('tgl_distribusi', now()->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Dari Lokasi (asal)</label>
                        <select name="id_lokasi_asal" id="asal" class="form-select">
                            @foreach ($lokasi as $l)
                                <option value="{{ $l->id_lokasi }}" @selected(old('id_lokasi_asal', $asalDefault) == $l->id_lokasi)>
                                    {{ $l->kd_lokasi }} - {{ $l->nm_lokasi }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Ke Lokasi (tujuan)</label>
                        <select name="id_lokasi_tujuan" class="form-select">
                            @foreach ($lokasi as $l)
                                <option value="{{ $l->id_lokasi }}" @selected(old('id_lokasi_tujuan', $tujuanDefault) == $l->id_lokasi)>
                                    {{ $l->kd_lokasi }} - {{ $l->nm_lokasi }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Catatan</label>
                        <input type="text" name="catatan" class="form-control" value="{{ old('catatan') }}"
                            placeholder="mis. stok depo menipis">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="mb-0">Pilih Barang <small class="text-muted">(hanya barang dengan stok &gt; 0)</small></label>
                    <span class="small text-muted"><b id="jml-pilih">0</b> barang dipilih</span>
                </div>

                <table class="table table-sm table-bordered" id="tabel-barang">
                    <thead>
                        <tr>
                            <th style="width: 36px"></th>
                            <th>Barang</th>
                            <th style="width: 120px" class="text-end">Stok Barang</th>
                            <th style="width: 90px">Satuan</th>
                            <th style="width: 140px">Qty Diminta</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($barangTersedia as $i => $b)
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input chk-pilih" data-idx="{{ $i }}">
                                </td>
                                <td>{{ $b->nm_barang }} <small class="text-muted">{{ $b->kd_barang }}</small></td>
                                <td class="text-end">{{ number_format((float) $b->stok_barang, 0, ',', '.') }}</td>
                                <td>{{ $b->sat_barang }}</td>
                                <td>
                                    <input type="hidden" class="inp-{{ $i }}" name="items[{{ $i }}][kd_barang]" value="{{ $b->kd_barang }}" disabled>
                                    <input type="number" step="any" min="0.01" class="form-control form-control-sm inp-{{ $i }}"
                                        name="items[{{ $i }}][qty]" disabled>
                                </td>
                                <td>
                                    <input type="text" maxlength="255" class="form-control form-control-sm inp-{{ $i }}"
                                        name="items[{{ $i }}][keterangan]" disabled>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex align-items-center gap-3 flex-wrap">
                <a href="{{ route('inventory.distribusi.index') }}" class="btn btn-secondary">Kembali</a>
                @if ($admin->isApoteker())
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="kirim_langsung" value="1" id="kirim_langsung"
                            @checked(old('kirim_langsung'))>
                        <label class="form-check-label" for="kirim_langsung">
                            <b>Kirim langsung</b> (tanpa permintaan, stok langsung dipindahkan sesuai qty)
                        </label>
                    </div>
                @endif
                <button type="submit" class="btn btn-primary" id="btn-simpan">Ajukan Permintaan</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        $(function () {
            const tabel = $('#tabel-barang').DataTable({
                order: [],
                columnDefs: [{ orderable: false, targets: [0, 4, 5] }],
            });
            const jmlPilih = document.getElementById('jml-pilih');

            function hitungPilih() {
                jmlPilih.textContent = document.querySelectorAll('.chk-pilih:checked').length;
            }

            $('#tabel-barang tbody').on('change', '.chk-pilih', function () {
                const idx = this.dataset.idx;
                const centang = this.checked;
                const inputs = document.querySelectorAll(`.inp-${idx}`);
                inputs.forEach(el => {
                    el.disabled = ! centang;
                    if (el.type === 'number') el.required = centang;
                });
                if (centang) {
                    const qty = document.querySelector(`input[type=number].inp-${idx}`);
                    qty?.focus();
                }
                hitungPilih();
            });

            document.getElementById('form-distribusi').addEventListener('submit', e => {
                // DataTables melepas baris yang tidak tampil (karena Search atau halaman lain)
                // dari <tbody>. Browser tidak ikut mengirim input di baris yang sedang lepas
                // dari dokumen saat submit, walau checkbox-nya tercentang -- sehingga barang
                // yang dicentang sebelum pindah halaman/Search bisa hilang. Tampilkan dulu
                // SEMUA baris (hapus filter Search, semua halaman) supaya seluruh baris yang
                // tercentang ikut terkirim.
                tabel.search('').page.len(-1).draw();

                if (! document.querySelectorAll('.chk-pilih:checked').length) {
                    e.preventDefault();
                    alert('Pilih (centang) minimal satu barang dulu.');
                }
            });

            const kl = document.getElementById('kirim_langsung');
            const btn = document.getElementById('btn-simpan');
            if (kl) {
                const ubah = () => btn.textContent = kl.checked ? 'Kirim Sekarang' : 'Ajukan Permintaan';
                kl.addEventListener('change', ubah);
                ubah();
                document.getElementById('form-distribusi').addEventListener('submit', e => {
                    if (kl.checked && !confirm('Kirim langsung? Stok akan segera dipindahkan dari lokasi asal ke tujuan (batch FEFO).')) {
                        e.preventDefault();
                    }
                });
            }
        });
    </script>
@endpush
