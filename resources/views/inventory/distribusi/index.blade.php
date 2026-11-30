@extends('inventory.layouts.app')

@section('header', 'Distribusi Stok')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">Distribusi Stok Antar Lokasi</h3>
            @if ($menunggu > 0)
                <a href="{{ route('inventory.distribusi.index', ['status' => 'diajukan', 'dari' => '2000-01-01', 'sampai' => now()->format('Y-m-d')]) }}"
                    class="badge bg-warning text-dark fs-6 text-decoration-none">
                    {{ $menunggu }} permintaan menunggu diproses
                </a>
            @endif
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label mb-0 small">Dari</label>
                    <input type="date" name="dari" value="{{ $dari }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-0 small">Sampai</label>
                    <input type="date" name="sampai" value="{{ $sampai }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-0 small">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Distribusi::STATUS as $val => [$label])
                            <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <button class="btn btn-sm btn-secondary"><i class="feather icon-filter"></i> Tampilkan</button>
                    <a class="btn btn-sm btn-primary" href="{{ route('inventory.distribusi.create') }}">
                        <i class="fas fa-plus"></i> Buat Permintaan
                    </a>
                </div>
            </form>

            <table id="example1" class="table table-auto table-sm table-bordered table-striped w-100">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No Distribusi</th>
                        <th>Tanggal</th>
                        <th>Dari</th>
                        <th>Ke</th>
                        <th class="text-end">Item</th>
                        <th>Dibuat oleh</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><b>{{ $row->no_distribusi }}</b></td>
                            <td>{{ $row->tgl_distribusi->format('d-m-Y') }}</td>
                            <td>{{ $row->asal->nm_lokasi ?? '-' }}</td>
                            <td>{{ $row->tujuan->nm_lokasi ?? '-' }}</td>
                            <td class="text-end">{{ $row->detail_count }}</td>
                            <td>{{ $row->pembuat->nama_lengkap ?? '-' }}</td>
                            <td><span class="badge bg-{{ $row->statusWarna() }}">{{ $row->statusLabel() }}</span></td>
                            <td>
                                <a href="{{ route('inventory.distribusi.show', $row->id_distribusi) }}" class="btn btn-info btn-sm">
                                    <i class="feather icon-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
