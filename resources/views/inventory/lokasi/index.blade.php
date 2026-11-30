@extends('inventory.layouts.app')

@section('header', 'Lokasi Stok')

@section('content')
    @if ($jmlSelisih > 0)
        <div class="alert alert-warning d-flex justify-content-between align-items-center">
            <span>
                <i class="feather icon-alert-triangle"></i>
                Ada <b>{{ number_format($jmlSelisih, 0, ',', '.') }}</b> item yang total stok per lokasinya belum sama
                dengan stok barang (akibat transaksi penerimaan/kasir).
            </span>
            <form action="{{ route('inventory.lokasi.sinkron') }}" method="POST"
                onsubmit="return confirm('Sinkronkan selisih stok ke lokasi default sekarang?')">
                @csrf
                <button type="submit" class="btn btn-sm btn-warning">
                    <i class="feather icon-refresh-cw"></i> Sinkronkan
                </button>
            </form>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Gudang, Depo &amp; Ruangan</h3>
        </div>
        <div class="card-body">
            <a class="btn btn-sm btn-primary mb-3" href="{{ route('inventory.lokasi.create') }}">
                <i class="fas fa-plus"></i> Tambah Lokasi
            </a>
            <table id="example1" class="table table-auto table-sm table-bordered table-striped w-100">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama Lokasi</th>
                        <th>Jenis</th>
                        <th>Default</th>
                        <th class="text-end">Jml Item</th>
                        <th class="text-end">Nilai Stok (HPP)</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lokasi as $i => $row)
                        @php $r = $rekap->get($row->id_lokasi); @endphp
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><b>{{ $row->kd_lokasi }}</b></td>
                            <td>
                                {{ $row->nm_lokasi }}
                                @if ($row->keterangan)
                                    <br><small class="text-muted">{{ $row->keterangan }}</small>
                                @endif
                            </td>
                            <td>{{ \App\Models\Lokasi::JENIS[$row->jenis] ?? $row->jenis }}</td>
                            <td>
                                @if ($row->default_masuk)
                                    <span class="badge bg-info">Barang Masuk</span>
                                @endif
                                @if ($row->default_keluar)
                                    <span class="badge bg-success">Penjualan/Resep</span>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($r->jml_item ?? 0, 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($r->nilai ?? 0, 0, ',', '.') }}</td>
                            <td>
                                @if ($row->aktif)
                                    <span class="badge bg-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ route('inventory.lokasi.stok', $row->id_lokasi) }}" class="btn btn-info btn-sm">
                                    <i class="feather icon-package"></i> Stok
                                </a>
                                <a href="{{ route('inventory.lokasi.edit', $row->id_lokasi) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="{{ route('inventory.lokasi.destroy', $row->id_lokasi) }}" method="POST"
                                    class="d-inline" onsubmit="return confirm('Hapus lokasi {{ $row->nm_lokasi }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fa fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
