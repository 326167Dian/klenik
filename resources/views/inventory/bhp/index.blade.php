@extends('inventory.layouts.app')

@section('header', 'Pemakaian BHP/Alkes')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">Pemakaian BHP / Alkes per Tindakan &amp; Ruangan</h3>
            <div>
                <a href="{{ route('inventory.bhp.paket.index') }}" class="btn btn-sm btn-outline-primary"><i class="feather icon-layers"></i> Paket BHP</a>
                <a href="{{ route('inventory.bhp.rekap') }}" class="btn btn-sm btn-outline-success"><i class="feather icon-bar-chart-2"></i> Rekap</a>
            </div>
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
                <div class="col-md-3">
                    <label class="form-label mb-0 small">Lokasi / Ruangan</label>
                    <select name="lokasi" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach ($lokasi as $l)
                            <option value="{{ $l->id_lokasi }}" @selected($idLokasi == $l->id_lokasi)>{{ $l->kd_lokasi }} - {{ $l->nm_lokasi }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <button class="btn btn-sm btn-secondary"><i class="feather icon-filter"></i> Tampilkan</button>
                    <a class="btn btn-sm btn-primary" href="{{ route('inventory.bhp.create') }}"><i class="fas fa-plus"></i> Catat Pemakaian</a>
                </div>
            </form>

            <table id="example1" class="table table-auto table-sm table-bordered table-striped w-100">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No Pemakaian</th>
                        <th>Waktu</th>
                        <th>Ruangan</th>
                        <th>Tindakan</th>
                        <th>Pasien</th>
                        <th class="text-end">Item</th>
                        <th class="text-end">Total HPP</th>
                        <th>Petugas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data as $i => $row)
                        <tr class="{{ $row->status === 'batal' ? 'text-muted' : '' }}">
                            <td>{{ $i + 1 }}</td>
                            <td><b>{{ $row->no_pemakaian }}</b></td>
                            <td class="text-nowrap">{{ $row->tgl_pemakaian->format('d-m-Y H:i') }}</td>
                            <td>{{ $row->lokasi->nm_lokasi ?? '-' }}</td>
                            <td>{{ $row->nm_tindakan ?: '-' }}</td>
                            <td>{{ $row->nm_pasien ?: '-' }}{!! $row->no_rm ? '<br><small class="text-muted">RM ' . e($row->no_rm) . '</small>' : '' !!}</td>
                            <td class="text-end">{{ $row->detail_count }}</td>
                            <td class="text-end">{{ number_format($row->total_hpp, 0, ',', '.') }}</td>
                            <td>{{ $row->petugas->nama_lengkap ?? '-' }}</td>
                            <td><span class="badge bg-{{ $row->status === 'selesai' ? 'success' : 'secondary' }}">{{ ucfirst($row->status) }}</span></td>
                            <td><a href="{{ route('inventory.bhp.show', $row->id_pemakaian_bhp) }}" class="btn btn-info btn-sm"><i class="feather icon-eye"></i> Detail</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
