@extends('inventory.layouts.app')

@section('header', 'Tindakan & Diagnosa')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Master Tindakan &amp; Tarif</h3>
            <a href="{{ route('inventory.klinis.tindakan-create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Tambah Tindakan</a>
        </div>
        <div class="card-body table-responsive">
            <table id="tabel-tindakan" class="table table-sm table-bordered table-striped">
                <thead>
                    <tr><th>Kode</th><th>Tindakan</th><th>Kategori</th><th class="text-end">Tarif</th>@foreach (\App\Models\Tindakan::KOMPONEN as $label)<th class="text-end">{{ $label }}</th>@endforeach<th>Paket BHP</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach ($tindakan as $t)
                        <tr class="{{ $t->aktif ? '' : 'text-muted' }}">
                            <td>{{ $t->kd_tindakan }}</td>
                            <td>{{ $t->nm_tindakan }}{{ $t->kode_icd9 ? ' (ICD-9 ' . $t->kode_icd9 . ')' : '' }}</td>
                            <td>{{ \App\Models\Tindakan::KATEGORI[$t->kategori] ?? $t->kategori }}</td>
                            <td class="text-end {{ $t->tarif <= 0 ? 'text-danger' : '' }}">{{ number_format($t->tarif, 0, ',', '.') }}</td>
                            @foreach (\App\Models\Tindakan::KOMPONEN as $kolom => $label)
                                <td class="text-end">{{ number_format($t->{$kolom} ?? 0, 0, ',', '.') }}</td>
                            @endforeach
                            <td class="small">{{ $t->paketBhp->nm_paket ?? '-' }}</td>
                            <td><span class="badge bg-{{ $t->aktif ? 'success' : 'secondary' }}">{{ $t->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-nowrap">
                                <a href="{{ route('inventory.klinis.tindakan-edit', $t->id_tindakan) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></a>
                                <form action="{{ route('inventory.klinis.tindakan-destroy', $t->id_tindakan) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Hapus tindakan {{ $t->nm_tindakan }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <small class="text-muted">Tarif = jumlah semua jasa. Yang masih Rp0 tampil merah — isi sesuai tarif klinik. Tarif dibekukan saat dokter mencatat tindakan.</small>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Diagnosa ICD-10 <small class="text-muted">({{ number_format($jmlIcd, 0, ',', '.') }} kode)</small></h3></div>
        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-lg-4">
                    <form method="GET" class="input-group input-group-sm">
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari kode / nama">
                        <button class="btn btn-secondary">Cari</button>
                    </form>
                </div>
                <div class="col-lg-4">
                    <form action="{{ route('inventory.klinis.icd-store') }}" method="POST" class="input-group input-group-sm">
                        @csrf
                        <input type="text" name="kode" required maxlength="10" class="form-control" style="max-width: 90px" placeholder="Kode">
                        <input type="text" name="nama" required maxlength="255" class="form-control" placeholder="Nama diagnosa">
                        <button class="btn btn-primary">Simpan</button>
                    </form>
                </div>
                <div class="col-lg-4">
                    <form action="{{ route('inventory.klinis.icd-import') }}" method="POST" enctype="multipart/form-data" class="input-group input-group-sm">
                        @csrf
                        <input type="file" name="file" accept=".csv,.txt" required class="form-control">
                        <button class="btn btn-success">Impor CSV</button>
                    </form>
                    <small class="text-muted">Format: <code>kode;nama</code> per baris (mis. <code>J06.9;ISPA tidak spesifik</code>). Kode yang sama akan diperbarui.</small>
                </div>
            </div>
            <table class="table table-sm table-bordered table-striped">
                <thead><tr><th style="width: 100px">Kode</th><th>Nama</th><th style="width: 100px">Status</th><th style="width: 90px"></th></tr></thead>
                <tbody>
                    @foreach ($icd as $d)
                        <tr class="{{ $d->aktif ? '' : 'text-muted' }}">
                            <td><b>{{ $d->kode }}</b></td>
                            <td>{{ $d->nama }}</td>
                            <td><span class="badge bg-{{ $d->aktif ? 'success' : 'secondary' }}">{{ $d->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td>
                                <form action="{{ route('inventory.klinis.icd-toggle', $d->kode) }}" method="POST">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-secondary">{{ $d->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $icd->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('#tabel-tindakan').DataTable({
            order: [],
            columnDefs: [{ orderable: false, targets: -1 }],
        });
    });
</script>
@endpush
