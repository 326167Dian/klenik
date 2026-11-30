@extends('inventory.layouts.app')

@section('header', 'Poli & Dokter')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Poli / Unit Layanan</h3>
            <a class="btn btn-sm btn-primary" href="{{ route('inventory.poli.poli-create') }}"><i class="fas fa-plus"></i> Tambah Poli</a>
        </div>
        <div class="card-body">
            <table class="table table-sm table-bordered table-striped">
                <thead>
                    <tr><th>Kode</th><th>Nama Poli</th><th>Antrean</th><th>Depo Farmasi</th><th class="text-end">Dokter</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach ($poli as $p)
                        <tr>
                            <td><b>{{ $p->kd_poli }}</b></td>
                            <td>{{ $p->nm_poli }}</td>
                            <td>{{ $p->kode_antrian }}-001</td>
                            <td>{{ $p->depo->nm_lokasi ?? '-' }}</td>
                            <td class="text-end">{{ $p->dokter_count }}</td>
                            <td><span class="badge bg-{{ $p->aktif ? 'success' : 'secondary' }}">{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-nowrap">
                                <a href="{{ route('inventory.poli.poli-edit', $p->id_poli) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                <form action="{{ route('inventory.poli.poli-destroy', $p->id_poli) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Hapus poli {{ $p->nm_poli }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm"><i class="fa fa-trash"></i> Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Dokter &amp; Jadwal Praktik</h3>
            <a class="btn btn-sm btn-primary" href="{{ route('inventory.poli.dokter-create') }}"><i class="fas fa-plus"></i> Tambah Dokter</a>
        </div>
        <div class="card-body">
            <table id="example1" class="table table-auto table-sm table-bordered table-striped w-100">
                <thead>
                    <tr><th>Nama Dokter</th><th>Poli</th><th>SIP</th><th>Akun Login</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach ($dokter as $d)
                        <tr>
                            <td><b>{{ $d->nm_dokter }}</b>@if ($d->spesialisasi)<br><small class="text-muted">{{ $d->spesialisasi }}</small>@endif</td>
                            <td>{{ $d->poli->nm_poli ?? '-' }}</td>
                            <td class="small">
                                {{ $d->no_sip ?: '-' }}
                                @if ($d->sip_sampai)
                                    <br><span class="{{ $d->sipHabis() ? 'text-danger fw-bold' : 'text-muted' }}">s/d {{ $d->sip_sampai->format('d-m-Y') }}{{ $d->sipHabis() ? ' (habis)' : '' }}</span>
                                @endif
                            </td>
                            <td>{!! $d->akun ? e($d->akun->nama_lengkap) : '<span class="text-danger small">belum ditautkan</span>' !!}</td>
                            <td class="small">
                                @forelse ($d->jadwal as $j)
                                    <div>{{ \App\Models\Dokter::HARI[$j->hari] }} {{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }}
                                        <span class="text-muted">{{ $j->poli->kd_poli ?? '' }}{{ $j->kuota ? ' · kuota ' . $j->kuota : '' }}</span></div>
                                @empty
                                    <span class="text-muted">-</span>
                                @endforelse
                            </td>
                            <td><span class="badge bg-{{ $d->aktif ? 'success' : 'secondary' }}">{{ $d->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-nowrap">
                                <a href="{{ route('inventory.poli.dokter-edit', $d->id_dokter) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                <form action="{{ route('inventory.poli.dokter-destroy', $d->id_dokter) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Hapus dokter {{ $d->nm_dokter }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm"><i class="fa fa-trash"></i> Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <small class="text-muted">Supaya dokter bisa login dan menulis resep, buat akun di menu <b>Operator</b> dengan level <b>dokter</b>, lalu tautkan di sini.</small>
        </div>
    </div>
@endsection
