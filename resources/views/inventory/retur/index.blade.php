@extends('inventory.layouts.app')

@section('header', 'Retur Barang')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">Retur ke PBF &amp; Retur dari Pasien</h3>
            @if ($menunggu > 0)
                <a href="{{ route('inventory.retur.index', ['status' => 'diajukan', 'dari' => '2000-01-01', 'sampai' => now()->format('Y-m-d')]) }}"
                    class="badge bg-warning text-dark fs-6 text-decoration-none">
                    {{ $menunggu }} retur menunggu diproses apoteker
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
                    <label class="form-label mb-0 small">Jenis</label>
                    <select name="jenis" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Retur::JENIS as $val => $label)
                            <option value="{{ $val }}" @selected($jenis === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-0 small">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Retur::STATUS as $val => [$label])
                            <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-sm btn-secondary"><i class="feather icon-filter"></i> Tampilkan</button>
                    <a class="btn btn-sm btn-primary" href="{{ route('inventory.retur.create', ['jenis' => 'pbf']) }}">
                        <i class="fas fa-plus"></i> Retur ke PBF
                    </a>
                    <a class="btn btn-sm btn-info" href="{{ route('inventory.retur.create', ['jenis' => 'pasien']) }}">
                        <i class="fas fa-plus"></i> Retur Pasien
                    </a>
                </div>
            </form>

            <table id="example1" class="table table-auto table-sm table-bordered table-striped w-100">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No Retur</th>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>PBF / Pasien</th>
                        <th>Lokasi</th>
                        <th class="text-end">Item</th>
                        <th class="text-end">Nilai</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><b>{{ $row->no_retur }}</b></td>
                            <td>{{ $row->tgl_retur->format('d-m-Y') }}</td>
                            <td>{{ \App\Models\Retur::JENIS[$row->jenis] }}</td>
                            <td>
                                @if ($row->jenis === 'pbf')
                                    {{ $row->nm_supplier }}
                                @else
                                    {{ $row->nm_pelanggan ?: '-' }} <small class="text-muted">({{ $row->kd_trkasir_asal }})</small>
                                @endif
                            </td>
                            <td>{{ $row->lokasi->nm_lokasi ?? '-' }}</td>
                            <td class="text-end">{{ $row->detail_count }}</td>
                            <td class="text-end">{{ number_format($row->total, 0, ',', '.') }}</td>
                            <td><span class="badge bg-{{ $row->statusWarna() }}">{{ $row->statusLabel() }}</span></td>
                            <td>
                                <a href="{{ route('inventory.retur.show', $row->id_retur) }}" class="btn btn-info btn-sm">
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
