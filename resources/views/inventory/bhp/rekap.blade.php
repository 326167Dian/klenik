@extends('inventory.layouts.app')

@section('header', 'Rekap Pemakaian BHP')

@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
@endphp

@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Rekap Pemakaian BHP / Alkes</h3></div>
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
                    <button class="btn btn-sm btn-primary">Tampilkan</button>
                    <a href="{{ route('inventory.bhp.rekap', ['dari' => $dari, 'sampai' => $sampai, 'lokasi' => $idLokasi, 'cetak' => 1]) }}" target="_blank"
                        class="btn btn-sm btn-success"><i class="feather icon-printer"></i> Cetak</a>
                    <a href="{{ route('inventory.bhp.index') }}" class="btn btn-sm btn-light">Kembali</a>
                </div>
            </form>

            <div class="row">
                <div class="col-lg-5">
                    <h6>Per Ruangan</h6>
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Ruangan</th><th class="text-end">Transaksi</th><th class="text-end">Nilai HPP</th></tr></thead>
                        <tbody>
                            @forelse ($perLokasi as $r)
                                <tr><td>{{ $r->kd_lokasi }} {{ $r->nm_lokasi }}</td><td class="text-end">{{ $r->kali }}</td><td class="text-end">{{ $rp($r->nilai) }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted">Tidak ada data.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot><tr><th colspan="2" class="text-end">Total</th><th class="text-end">{{ $rp($perLokasi->sum('nilai')) }}</th></tr></tfoot>
                    </table>

                    <h6 class="mt-3">Per Tindakan</h6>
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Tindakan</th><th class="text-end">Kali</th><th class="text-end">Nilai HPP</th><th class="text-end">Rata-rata</th></tr></thead>
                        <tbody>
                            @forelse ($perTindakan as $r)
                                <tr>
                                    <td>{{ $r->tindakan }}</td><td class="text-end">{{ $r->kali }}</td>
                                    <td class="text-end">{{ $rp($r->nilai) }}</td><td class="text-end">{{ $rp($r->kali ? $r->nilai / $r->kali : 0) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">Tidak ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="col-lg-7">
                    <h6>Per Barang</h6>
                    <table class="table table-sm table-bordered table-striped">
                        <thead><tr><th>Barang</th><th class="text-end">Qty</th><th>Satuan</th><th class="text-end">Dipakai</th><th class="text-end">Nilai HPP</th></tr></thead>
                        <tbody>
                            @forelse ($perBarang as $r)
                                <tr>
                                    <td>{{ $r->nm_barang }}</td><td class="text-end">{{ $fmt($r->qty) }}</td><td>{{ $r->satuan }}</td>
                                    <td class="text-end">{{ $r->kali }}x</td><td class="text-end">{{ $rp($r->nilai) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Tidak ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
