@extends('inventory.layouts.app')

@section('header', 'Rekam Medis Pasien')

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-6"><input name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama, No. RM, NIK, atau telepon" autofocus></div>
                <div class="col-md-2"><button class="btn btn-primary">Cari</button></div>
            </form>
            <div class="small text-muted mb-2">{{ $q === '' ? 'Menampilkan 50 pasien dengan kunjungan terakhir terbaru.' : $pasien->count() . ' pasien ditemukan.' }}</div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle">
                    <thead><tr><th>No. RM</th><th>Nama</th><th>JK / Umur</th><th>NIK</th><th>Alergi</th><th class="text-end">Kunjungan</th><th>Terakhir</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($pasien as $p)
                            <tr>
                                <td><b>{{ $p->no_rm }}</b></td>
                                <td>{{ $p->nm_pasien }}</td>
                                <td>{{ $p->jk }} · {{ $p->umur() }}</td>
                                <td>{{ $p->nik ?? '-' }}</td>
                                <td>@if ($p->alergi)<span class="badge bg-danger">{{ \Illuminate\Support\Str::limit($p->alergi, 30) }}</span>@else - @endif</td>
                                <td class="text-end">{{ $p->jml_kunjungan }}</td>
                                <td>{{ $p->kunjungan_terakhir ? \Carbon\Carbon::parse($p->kunjungan_terakhir)->format('d-m-Y') : '-' }}</td>
                                <td><a href="{{ route('inventory.rekam-medis.show', $p->id_pasien) }}" class="btn btn-sm btn-primary">Buka</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">Pasien tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
