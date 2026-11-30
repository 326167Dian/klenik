@extends('inventory.layouts.app')

@section('header', 'Stok ' . $lokasi->nm_lokasi)

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">
                Stok per Batch &mdash; {{ $lokasi->kd_lokasi }} {{ $lokasi->nm_lokasi }}
            </h3>
            <select class="form-select form-select-sm w-auto" onchange="if (this.value) window.location = this.value">
                @foreach ($semuaLokasi as $l)
                    <option value="{{ route('inventory.lokasi.stok', $l->id_lokasi) }}" @selected($l->id_lokasi === $lokasi->id_lokasi)>
                        {{ $l->kd_lokasi }} - {{ $l->nm_lokasi }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="text" name="q" value="{{ $cari }}" class="form-control form-control-sm"
                        placeholder="Cari nama barang / kode / no batch">
                </div>
                <div class="col-md-3 d-flex align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="kosong" value="1" id="kosong"
                            @checked(! $hanyaAda)>
                        <label class="form-check-label" for="kosong">Tampilkan stok 0</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-sm btn-primary"><i class="feather icon-search"></i> Cari</button>
                    <a href="{{ route('inventory.lokasi.index') }}" class="btn btn-sm btn-secondary">Kembali</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped w-100">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>No Batch</th>
                            <th>Exp. Date</th>
                            <th class="text-end">Qty</th>
                            <th>Satuan</th>
                            <th class="text-end">Nilai (HPP)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $i => $row)
                            @php
                                $ed = $row->exp_date;
                                $kelasEd = '';
                                if ($ed) {
                                    if ($ed->isPast()) {
                                        $kelasEd = 'text-danger fw-bold';
                                    } elseif ($ed->lte(now()->addMonths(3))) {
                                        $kelasEd = 'text-warning fw-bold';
                                    }
                                }
                            @endphp
                            <tr>
                                <td>{{ $rows->firstItem() + $i }}</td>
                                <td>{{ $row->kd_barang }}</td>
                                <td>
                                    <a href="{{ route('inventory.lokasi.kartu', [$lokasi->id_lokasi, $row->kd_barang]) }}" title="Kartu stok di lokasi ini">
                                        {{ $row->nm_barang }}
                                    </a>
                                </td>
                                <td>{{ $row->no_batch }}</td>
                                <td class="{{ $kelasEd }}">{{ $ed ? $ed->format('d-m-Y') : '-' }}</td>
                                <td class="text-end {{ $row->qty < 0 ? 'text-danger' : '' }}">
                                    {{ rtrim(rtrim(number_format($row->qty, 2, ',', '.'), '0'), ',') }}
                                </td>
                                <td>{{ $row->sat_barang }}</td>
                                <td class="text-end">{{ number_format($row->qty * $row->hrgsat_barang, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Belum ada stok di lokasi ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $rows->links('pagination::bootstrap-5') }}
            <small class="text-muted">
                <span class="text-warning fw-bold">Kuning</span> = ED &le; 3 bulan,
                <span class="text-danger fw-bold">merah</span> = sudah expired.
            </small>
        </div>
    </div>
@endsection
