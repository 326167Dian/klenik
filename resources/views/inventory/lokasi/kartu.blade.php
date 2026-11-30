@extends('inventory.layouts.app')

@section('header', 'Kartu Stok Lokasi')

@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $jenisLabel = [
        'saldo_awal' => 'Saldo Awal',
        'sinkron' => 'Sinkron Pembelian/Penjualan',
        'distribusi_masuk' => 'Distribusi Masuk',
        'distribusi_keluar' => 'Distribusi Keluar',
        'penyesuaian' => 'Penyesuaian',
        'retur_pbf' => 'Retur ke PBF',
        'retur_pasien' => 'Retur dari Pasien',
        'bhp' => 'Pemakaian BHP',
        'bhp_batal' => 'Batal Pemakaian BHP',
        'resep' => 'Resep Pasien',
        'resep_batal' => 'Batal Penyiapan Resep',
    ];
    $saldo = $saldoAwal;
@endphp

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0">
                {{ $barang->nm_barang }} <small class="text-muted">({{ $barang->kd_barang }})</small>
                &mdash; {{ $lokasi->kd_lokasi }} {{ $lokasi->nm_lokasi }}
            </h3>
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
                <div class="col-md-8">
                    <button class="btn btn-sm btn-primary">Tampilkan</button>
                    <a href="{{ route('inventory.lokasi.kartu', [$lokasi->id_lokasi, $barang->kd_barang, 'dari' => $dari, 'sampai' => $sampai, 'cetak' => 1]) }}"
                        target="_blank" class="btn btn-sm btn-success">
                        <i class="feather icon-printer"></i> Cetak
                    </a>
                    <a href="{{ route('inventory.lokasi.stok', $lokasi->id_lokasi) }}" class="btn btn-sm btn-secondary">Kembali</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Referensi</th>
                            <th>Batch / ED</th>
                            <th class="text-end">Masuk</th>
                            <th class="text-end">Keluar</th>
                            <th class="text-end">Saldo</th>
                            <th>Petugas</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-secondary">
                            <td colspan="6"><b>Saldo sebelum {{ \Carbon\Carbon::parse($dari)->format('d-m-Y') }}</b></td>
                            <td class="text-end"><b>{{ $fmt($saldoAwal) }}</b></td>
                            <td colspan="2"></td>
                        </tr>
                        @forelse ($mutasi as $m)
                            @php $saldo += $m->qty_masuk - $m->qty_keluar; @endphp
                            <tr>
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($m->tgl)->format('d-m-Y H:i') }}</td>
                                <td>{{ $jenisLabel[$m->jenis] ?? $m->jenis }}</td>
                                <td>
                                    @if ($m->ref && (str_starts_with($m->ref, 'RTB-') || str_starts_with($m->ref, 'RTJ-')))
                                        @php $idRt = \App\Models\Retur::where('no_retur', $m->ref)->value('id_retur'); @endphp
                                        @if ($idRt)
                                            <a href="{{ route('inventory.retur.show', $idRt) }}">{{ $m->ref }}</a>
                                        @else
                                            {{ $m->ref }}
                                        @endif
                                    @elseif ($m->ref && str_starts_with($m->ref, 'RSP-'))
                                        @php $idRsp = \App\Models\Resep::where('no_resep', $m->ref)->value('id_resep'); @endphp
                                        @if ($idRsp)
                                            <a href="{{ route('inventory.farmasi.show', $idRsp) }}">{{ $m->ref }}</a>
                                        @else
                                            {{ $m->ref }}
                                        @endif
                                    @elseif ($m->ref && str_starts_with($m->ref, 'PBH-'))
                                        @php $idPbh = \App\Models\PemakaianBhp::where('no_pemakaian', $m->ref)->value('id_pemakaian_bhp'); @endphp
                                        @if ($idPbh)
                                            <a href="{{ route('inventory.bhp.show', $idPbh) }}">{{ $m->ref }}</a>
                                        @else
                                            {{ $m->ref }}
                                        @endif
                                    @elseif ($m->ref && str_starts_with($m->ref, 'DST-'))
                                        @php $idDst = \App\Models\Distribusi::where('no_distribusi', $m->ref)->value('id_distribusi'); @endphp
                                        @if ($idDst)
                                            <a href="{{ route('inventory.distribusi.show', $idDst) }}">{{ $m->ref }}</a>
                                        @else
                                            {{ $m->ref }}
                                        @endif
                                    @else
                                        {{ $m->ref ?? '-' }}
                                    @endif
                                </td>
                                <td class="small">{{ $m->no_batch }} / {{ $m->exp_date ? \Carbon\Carbon::parse($m->exp_date)->format('d-m-Y') : '-' }}</td>
                                <td class="text-end">{{ $m->qty_masuk > 0 ? $fmt($m->qty_masuk) : '' }}</td>
                                <td class="text-end">{{ $m->qty_keluar > 0 ? $fmt($m->qty_keluar) : '' }}</td>
                                <td class="text-end"><b>{{ $fmt($saldo) }}</b></td>
                                <td>{{ $m->nama_lengkap ?? 'Sistem' }}</td>
                                <td class="small">{{ $m->keterangan }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">Tidak ada mutasi pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
