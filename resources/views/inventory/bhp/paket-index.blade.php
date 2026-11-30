@extends('inventory.layouts.app')

@section('header', 'Paket BHP')

@php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Paket BHP per Tindakan</h3>
            <a href="{{ route('inventory.bhp.index') }}" class="btn btn-sm btn-light">Kembali ke Pemakaian</a>
        </div>
        <div class="card-body">
            <p class="text-muted small mb-2">
                Paket = daftar BHP standar untuk satu tindakan (mis. <i>Rawat luka kecil</i>: kasa steril 2, NaCl 0,9% 1, plester 1).
                Saat mencatat pemakaian, pilih paket lalu qty bisa disesuaikan. Nanti paket ini akan dihubungkan ke master tindakan.
            </p>
            <a class="btn btn-sm btn-primary mb-3" href="{{ route('inventory.bhp.paket.create') }}"><i class="fas fa-plus"></i> Tambah Paket</a>
            <table id="example1" class="table table-auto table-sm table-bordered table-striped w-100">
                <thead>
                    <tr><th>No</th><th>Nama Paket</th><th>Isi</th><th class="text-end">Estimasi HPP</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach ($paket as $i => $pk)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><b>{{ $pk->nm_paket }}</b>@if ($pk->keterangan)<br><small class="text-muted">{{ $pk->keterangan }}</small>@endif</td>
                            <td class="small">
                                @foreach ($pk->detail as $d)
                                    <div>{{ $d->barang->nm_barang ?? $d->kd_barang }} &times; {{ $fmt($d->qty) }} {{ $d->barang->sat_barang ?? '' }}</div>
                                @endforeach
                            </td>
                            <td class="text-end">{{ number_format($pk->detail->sum(fn ($d) => $d->qty * ($d->barang->hrgsat_barang ?? 0)), 0, ',', '.') }}</td>
                            <td><span class="badge bg-{{ $pk->aktif ? 'success' : 'secondary' }}">{{ $pk->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-nowrap">
                                <a href="{{ route('inventory.bhp.paket.edit', $pk->id_paket_bhp) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                <form action="{{ route('inventory.bhp.paket.destroy', $pk->id_paket_bhp) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Hapus paket {{ $pk->nm_paket }}? Riwayat pemakaian tidak terpengaruh.')">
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
@endsection
