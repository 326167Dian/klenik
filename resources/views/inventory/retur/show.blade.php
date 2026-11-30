@extends('inventory.layouts.app')

@section('header', 'Retur ' . $r->no_retur)

@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $bisaProses = $r->status === 'diajukan' && $admin->isApoteker();
@endphp

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">
                {{ $r->no_retur }} &mdash; {{ \App\Models\Retur::JENIS[$r->jenis] }}
                <span class="badge bg-{{ $r->statusWarna() }} ms-2">{{ $r->statusLabel() }}</span>
            </h3>
            <div>
                <a href="{{ route('inventory.retur.cetak', $r->id_retur) }}" target="_blank" class="btn btn-sm btn-secondary">
                    <i class="feather icon-printer"></i> Cetak
                </a>
                <a href="{{ route('inventory.retur.index') }}" class="btn btn-sm btn-light">Kembali</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td style="width: 160px">Tanggal</td><td>: {{ $r->tgl_retur->format('d-m-Y') }}</td></tr>
                        @if ($r->jenis === 'pbf')
                            <tr><td>PBF / Supplier</td><td>: <b>{{ $r->nm_supplier }}</b></td></tr>
                            <tr><td>Faktur Referensi</td><td>: {{ $r->no_faktur_ref ?: '-' }}</td></tr>
                            <tr><td>Penyelesaian</td><td>: {{ \App\Models\Retur::PENYELESAIAN[$r->penyelesaian] ?? '-' }}</td></tr>
                            <tr><td>Diambil dari</td><td>: {{ $r->lokasi->kd_lokasi }} {{ $r->lokasi->nm_lokasi }}</td></tr>
                        @else
                            <tr><td>Penjualan Asal</td><td>: <b>{{ $r->kd_trkasir_asal }}</b></td></tr>
                            <tr><td>Pasien</td><td>: {{ $r->nm_pelanggan ?: '-' }}</td></tr>
                            <tr><td>Dikembalikan ke</td><td>: {{ $r->lokasi->kd_lokasi }} {{ $r->lokasi->nm_lokasi }}</td></tr>
                        @endif
                        <tr><td>Alasan</td><td>: {{ $r->alasan }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td style="width: 160px">Diajukan oleh</td><td>: {{ $r->pembuat->nama_lengkap ?? '-' }} ({{ $r->created_at?->format('d-m-Y H:i') }})</td></tr>
                        @if ($r->tgl_proses)
                            <tr>
                                <td>{{ $r->status === 'ditolak' ? 'Ditolak oleh' : 'Diproses oleh' }}</td>
                                <td>: {{ $r->pemroses->nama_lengkap ?? '-' }} ({{ $r->tgl_proses->format('d-m-Y H:i') }})</td>
                            </tr>
                        @endif
                        @if ($r->status === 'ditolak')
                            <tr><td>Alasan ditolak</td><td class="text-danger">: {{ $r->alasan_tolak }}</td></tr>
                        @endif
                        @if ($r->kd_nota)
                            <tr>
                                <td>Nota dibuat</td>
                                <td>: <b>{{ $r->kd_nota }}</b>
                                    <small class="text-muted">
                                        {{ $r->jenis === 'pbf' ? '(di daftar pembelian PBF, nilai minus)' : '(di daftar penjualan kasir, nilai minus)' }}
                                    </small>
                                </td>
                            </tr>
                        @endif
                        <tr><td>Total Nilai</td><td>: <b>Rp {{ number_format($r->total, 0, ',', '.') }}</b></td></tr>
                    </table>
                </div>
            </div>

            @if ($r->status === 'diajukan' && ! $admin->isApoteker())
                <div class="alert alert-info py-2"><i class="feather icon-info"></i> Retur ini menunggu diproses oleh <b>apoteker</b>.</div>
            @endif
            @if ($bisaProses && $r->jenis === 'pasien' && ! $shiftBuka)
                <div class="alert alert-warning py-2">
                    <i class="feather icon-alert-triangle"></i> Shift kasir hari ini belum dibuka. Buka shift dulu karena uang retur
                    dikembalikan dari kas.
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                        <tr>
                            <th style="width: 40px">No</th>
                            <th>Barang</th>
                            <th>Batch / ED</th>
                            @if ($saldoBatch)
                                <th class="text-end">Stok Batch Saat Ini</th>
                            @endif
                            <th class="text-end">Qty</th>
                            <th>Satuan</th>
                            <th class="text-end">Harga</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($r->detail as $i => $d)
                            @php $sb = $saldoBatch[$d->id_retur_detail] ?? null; @endphp
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $d->nm_barang }}<br><small class="text-muted">{{ $d->kd_barang }}</small></td>
                                <td>{{ $d->no_batch }} / {{ $d->exp_date ? $d->exp_date->format('d-m-Y') : '-' }}</td>
                                @if ($saldoBatch)
                                    <td class="text-end {{ $sb !== null && $sb < $d->qty ? 'text-danger fw-bold' : '' }}">{{ $fmt($sb) }}</td>
                                @endif
                                <td class="text-end">{{ $fmt($d->qty) }}</td>
                                <td>{{ $d->satuan }}</td>
                                <td class="text-end">{{ number_format($d->harga, 0, ',', '.') }}</td>
                                <td class="text-end">{{ number_format($d->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="{{ $saldoBatch ? 7 : 6 }}" class="text-end">Total</th>
                            <th class="text-end">{{ number_format($r->total, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="d-flex gap-2 flex-wrap">
                @if ($bisaProses)
                    <form action="{{ route('inventory.retur.proses', $r->id_retur) }}" method="POST"
                        onsubmit="return confirm('{{ $r->jenis === 'pbf'
                            ? 'Proses retur ke PBF? Stok batch akan dikurangi dan nota retur dibuat.'
                            : 'Proses retur pasien? Stok akan bertambah dan uang Rp ' . number_format($r->total, 0, ',', '.') . ' dicatat keluar dari kas shift ini.' }}')">
                        @csrf
                        <button type="submit" class="btn btn-success"><i class="feather icon-check"></i> Proses Retur</button>
                    </form>
                    <button type="button" class="btn btn-danger" data-bs-toggle="collapse" data-bs-target="#box-tolak">
                        <i class="feather icon-x"></i> Tolak
                    </button>
                @endif

                @if ($r->status === 'diajukan' && ((int) $admin->id_admin === (int) $r->id_admin_buat || $admin->isPemilik()))
                    <form action="{{ route('inventory.retur.batal', $r->id_retur) }}" method="POST"
                        onsubmit="return confirm('Batalkan pengajuan retur ini?')">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary">Batalkan Pengajuan</button>
                    </form>
                @endif
            </div>

            @if ($bisaProses)
                <div class="collapse mt-3" id="box-tolak">
                    <form action="{{ route('inventory.retur.tolak', $r->id_retur) }}" method="POST" class="row g-2"
                        onsubmit="return confirm('Tolak retur ini?')">
                        @csrf
                        <div class="col-md-8">
                            <input type="text" name="alasan_tolak" required maxlength="255" class="form-control" placeholder="Alasan penolakan">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection
