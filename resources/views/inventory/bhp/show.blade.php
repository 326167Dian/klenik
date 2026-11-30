@extends('inventory.layouts.app')

@section('header', 'Pemakaian ' . $p->no_pemakaian)

@php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">
                {{ $p->no_pemakaian }}
                <span class="badge bg-{{ $p->status === 'selesai' ? 'success' : 'secondary' }} ms-2">{{ ucfirst($p->status) }}</span>
            </h3>
            <div>
                <a href="{{ route('inventory.bhp.cetak', $p->id_pemakaian_bhp) }}" target="_blank" class="btn btn-sm btn-secondary">
                    <i class="feather icon-printer"></i> Cetak
                </a>
                <a href="{{ route('inventory.bhp.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Catat Lagi</a>
                <a href="{{ route('inventory.bhp.index') }}" class="btn btn-sm btn-light">Kembali</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td style="width: 140px">Waktu</td><td>: {{ $p->tgl_pemakaian->format('d-m-Y H:i') }}</td></tr>
                        <tr><td>Ruangan</td><td>: <b>{{ $p->lokasi->kd_lokasi }}</b> {{ $p->lokasi->nm_lokasi }}</td></tr>
                        <tr><td>Tindakan</td><td>: {{ $p->nm_tindakan ?: '-' }} {!! $p->paket ? '<small class="text-muted">(paket ' . e($p->paket->nm_paket) . ')</small>' : '' !!}</td></tr>
                        <tr><td>Pasien</td><td>: {{ $p->nm_pasien ?: '-' }} {{ $p->no_rm ? '/ RM ' . $p->no_rm : '' }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td style="width: 140px">Petugas</td><td>: {{ $p->petugas->nama_lengkap ?? '-' }}</td></tr>
                        <tr><td>Keterangan</td><td>: {{ $p->keterangan ?: '-' }}</td></tr>
                        <tr><td>Total HPP</td><td>: <b>Rp {{ number_format($p->total_hpp, 0, ',', '.') }}</b></td></tr>
                        @if ($p->status === 'batal')
                            <tr><td>Dibatalkan</td><td class="text-danger">: {{ $p->pembatal->nama_lengkap ?? '-' }} ({{ $p->tgl_batal?->format('d-m-Y H:i') }}) &mdash; {{ $p->alasan_batal }}</td></tr>
                        @endif
                    </table>
                </div>
            </div>

            <table class="table table-sm table-bordered">
                <thead>
                    <tr>
                        <th>No</th><th>Barang</th><th>Batch / ED</th><th class="text-end">Qty</th><th>Satuan</th>
                        <th class="text-end">HPP</th><th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($p->detail as $i => $d)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $d->nm_barang }}<br><small class="text-muted">{{ $d->kd_barang }}</small></td>
                            <td>{{ $d->no_batch }} / {{ $d->exp_date ? $d->exp_date->format('d-m-Y') : '-' }}</td>
                            <td class="text-end">{{ $fmt($d->qty) }}</td>
                            <td>{{ $d->satuan }}</td>
                            <td class="text-end">{{ number_format($d->hpp, 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($d->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><th colspan="6" class="text-end">Total</th><th class="text-end">{{ number_format($p->total_hpp, 0, ',', '.') }}</th></tr>
                </tfoot>
            </table>

            @if ($p->status === 'selesai' && ($admin->isApoteker() || $admin->isPemilik()))
                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="collapse" data-bs-target="#box-batal">
                    <i class="feather icon-x"></i> Batalkan Pemakaian
                </button>
                <div class="collapse mt-2" id="box-batal">
                    <form action="{{ route('inventory.bhp.batal', $p->id_pemakaian_bhp) }}" method="POST" class="row g-2"
                        onsubmit="return confirm('Batalkan pemakaian ini? Stok akan dikembalikan ke {{ $p->lokasi->nm_lokasi }}.')">
                        @csrf
                        <div class="col-md-8">
                            <input type="text" name="alasan_batal" required maxlength="255" class="form-control form-control-sm" placeholder="Alasan pembatalan (mis. salah input qty)">
                        </div>
                        <div class="col-md-4"><button class="btn btn-danger btn-sm">Batalkan</button></div>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection
