@extends('inventory.layouts.app')

@section('header', 'Pasien ' . $p->no_rm)

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">{{ $p->nm_pasien }} <small class="text-muted">RM {{ $p->no_rm }}</small></h3>
            <div>
                <a href="{{ route('inventory.pendaftaran.create', ['pasien' => $p->id_pasien]) }}" class="btn btn-sm btn-success"><i class="feather icon-log-in"></i> Daftarkan Kunjungan</a>
                <a href="{{ route('inventory.pasien.kartu', $p->id_pasien) }}" target="_blank" class="btn btn-sm btn-secondary"><i class="feather icon-credit-card"></i> Cetak Kartu</a>
                <a href="{{ route('inventory.pasien.edit', $p->id_pasien) }}" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>
                <a href="{{ route('inventory.pasien.index') }}" class="btn btn-sm btn-light">Kembali</a>
            </div>
        </div>
        <div class="card-body">
            @if ($p->alergi)
                <div class="alert alert-danger py-2"><i class="feather icon-alert-triangle"></i> <b>ALERGI:</b> {{ $p->alergi }}</div>
            @endif
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td style="width: 150px">NIK</td><td>: {{ $p->nik ?: '-' }}</td></tr>
                        <tr><td>Jenis Kelamin</td><td>: {{ $p->jk === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
                        <tr><td>TTL / Umur</td><td>: {{ $p->tempat_lahir ?: '-' }}, {{ optional($p->tgl_lahir)->format('d-m-Y') ?: '-' }} ({{ $p->umur() }})</td></tr>
                        <tr><td>Gol. Darah</td><td>: {{ $p->gol_darah ?: '-' }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td style="width: 150px">Telepon</td><td>: {{ $p->tlp ?: '-' }}</td></tr>
                        <tr><td>Alamat</td><td>: {{ $p->alamat ?: '-' }}</td></tr>
                        @if ($p->catatan)
                            <tr><td>Catatan</td><td>: {{ $p->catatan }}</td></tr>
                        @endif
                        <tr><td>Penanggung</td><td>: {{ $p->nm_penanggung ?: '-' }}</td></tr>
                        <tr><td>Penjamin</td><td>: {{ $p->penjamin->nm_penjamin ?? '-' }} {{ $p->no_kartu ? '(' . $p->no_kartu . ')' : '' }}</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Riwayat Kunjungan</h3></div>
        <div class="card-body">
            <table class="table table-sm table-bordered table-striped">
                <thead><tr><th>Tanggal</th><th>No Kunjungan</th><th>Poli</th><th>Dokter</th><th>Penjamin</th><th>Keluhan</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($p->kunjungan as $k)
                        <tr>
                            <td>{{ $k->tgl_kunjungan->format('d-m-Y') }}</td>
                            <td>{{ $k->no_kunjungan }}</td>
                            <td>{{ $k->poli->nm_poli ?? '-' }}</td>
                            <td>{{ $k->dokter->nm_dokter ?? '-' }}</td>
                            <td>{{ $k->penjamin->nm_penjamin ?? '-' }}</td>
                            <td class="small">{{ $k->keluhan ?: '-' }}</td>
                            <td><span class="badge bg-{{ $k->statusWarna() }}">{{ $k->statusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">Belum ada kunjungan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <small class="text-muted">Hasil pemeriksaan (SOAP, diagnosa, resep) akan tampil di sini setelah modul pemeriksaan dokter (tahap 2) selesai.</small>
        </div>
    </div>
@endsection
