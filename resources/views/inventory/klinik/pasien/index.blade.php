@extends('inventory.layouts.app')

@section('header', 'Data Pasien')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Data Pasien</h3>
            <div>
                <a class="btn btn-sm btn-success" href="{{ route('inventory.pendaftaran.create') }}"><i class="feather icon-user-plus"></i> Pendaftaran Kunjungan</a>
                <a class="btn btn-sm btn-primary" href="{{ route('inventory.pasien.create') }}"><i class="fas fa-plus"></i> Pasien Baru</a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-6">
                    <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Cari nama / No RM / NIK / no kartu / telepon">
                </div>
                <div class="col-md-2"><button class="btn btn-sm btn-secondary">Cari</button></div>
            </form>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped">
                    <thead>
                        <tr><th>No RM</th><th>Nama</th><th>JK</th><th>Umur</th><th>Telepon</th><th>Alamat</th><th>Penjamin</th><th class="text-end">Kunjungan</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($pasien as $p)
                            <tr>
                                <td><b>{{ $p->no_rm }}</b></td>
                                <td>{{ $p->nm_pasien }}@if ($p->alergi)<br><span class="badge bg-danger">Alergi: {{ $p->alergi }}</span>@endif</td>
                                <td>{{ $p->jk }}</td>
                                <td class="text-nowrap">{{ $p->umur() }}</td>
                                <td>{{ $p->tlp ?: '-' }}</td>
                                <td class="small">{{ $p->alamat ?: '-' }}</td>
                                <td class="small">{{ $p->penjamin->nm_penjamin ?? '-' }}{{ $p->no_kartu ? ' / ' . $p->no_kartu : '' }}</td>
                                <td class="text-end">{{ $p->kunjungan_count }}</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('inventory.pasien.show', $p->id_pasien) }}" class="btn btn-info btn-sm"><i class="feather icon-eye"></i></a>
                                    <a href="{{ route('inventory.pendaftaran.create', ['pasien' => $p->id_pasien]) }}" class="btn btn-success btn-sm" title="Daftarkan kunjungan">
                                        <i class="feather icon-log-in"></i> Daftar
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted">Belum ada pasien.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $pasien->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
