@extends('inventory.layouts.app')

@section('header', 'Jasa Medis Dokter')

@section('content')
    @php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); @endphp
    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end mb-3">
                <div class="col-md-2"><label class="form-label small mb-0">Dari (tgl bayar pasien)</label><input type="date" name="awal" value="{{ $awal }}" class="form-control form-control-sm"></div>
                <div class="col-md-2"><label class="form-label small mb-0">Sampai</label><input type="date" name="akhir" value="{{ $akhir }}" class="form-control form-control-sm"></div>
                <div class="col-md-2"><button class="btn btn-sm btn-secondary">Tampilkan</button></div>
            </form>
            <div class="alert alert-light border small">Jasa medis dihitung dari nilai <b>jasa dokter</b> tiap tindakan (Master Tindakan) yang dicatat dokter, hanya untuk tagihan yang sudah <b>lunas</b> di Kasir Klinik. Diskon kasir tidak mengurangi jasa medis.</div>
            <table class="table table-sm table-bordered align-middle">
                <thead><tr><th>Dokter</th><th class="text-end">Pasien (lunas)</th><th class="text-end">Total jasa medis</th><th class="text-end">Belum dibayar</th><th></th></tr></thead>
                <tbody>
                    @forelse ($dokter as $d)
                        @php $r = $rekap[$d->id_dokter] ?? null; @endphp
                        <tr>
                            <td>{{ $d->nm_dokter }}<br><small class="text-muted">{{ $d->spesialisasi }}</small></td>
                            <td class="text-end">{{ $r->jml ?? 0 }}</td>
                            <td class="text-end">{{ $rp($r->jasa ?? 0) }}</td>
                            <td class="text-end">@if (($r->belum ?? 0) > 0)<b class="text-danger">{{ $rp($r->belum) }}</b> <small>({{ $r->jml_belum }})</small>@else - @endif</td>
                            <td><a href="{{ route('inventory.jasa-medis.show', ['dokter' => $d->id_dokter, 'awal' => $awal, 'akhir' => $akhir]) }}" class="btn btn-sm btn-primary">Rincian</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Belum ada dokter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header"><h3 class="card-title mb-0">Rekap Komponen Tarif</h3></div>
        <div class="card-body">
            <table class="table table-sm table-bordered mb-1">
                <thead><tr>@foreach (\App\Models\Tindakan::KOMPONEN as $label)<th class="text-end">{{ $label }}</th>@endforeach<th class="text-end">Total</th></tr></thead>
                <tbody><tr>
                    @foreach (\App\Models\Tindakan::KOMPONEN as $kolom => $label)<td class="text-end">{{ $rp($komponen->{$kolom}) }}</td>@endforeach
                    <td class="text-end"><b>{{ $rp(array_sum((array) $komponen)) }}</b></td>
                </tr></tbody>
            </table>
            <small class="text-muted">Dari tindakan pada tagihan yang lunas dalam periode di atas, sebelum diskon kasir.</small>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header"><h3 class="card-title mb-0">Riwayat Pembayaran Jasa Medis</h3></div>
        <div class="card-body">
            <table class="table table-sm table-bordered align-middle" id="example1">
                <thead><tr><th>No</th><th>Tanggal</th><th>Dokter</th><th>Periode</th><th class="text-end">Pasien</th><th class="text-end">Jasa</th><th class="text-end">Potongan</th><th class="text-end">Dibayar</th><th>Cara</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach ($riwayat as $b)
                        <tr @class(['text-muted text-decoration-line-through' => $b->status === 'batal'])>
                            <td>{{ $b->no_bayar }}</td><td>{{ $b->tgl_bayar->format('d-m-Y H:i') }}</td><td>{{ $b->dokter->nm_dokter ?? '-' }}</td>
                            <td class="small">{{ $b->tgl_awal->format('d/m') }} - {{ $b->tgl_akhir->format('d/m/Y') }}</td><td class="text-end">{{ $b->jml_tagihan }}</td>
                            <td class="text-end">{{ $rp($b->total_jasa) }}</td><td class="text-end">{{ $rp($b->potongan) }}</td><td class="text-end"><b>{{ $rp($b->dibayar) }}</b></td>
                            <td>{{ $b->carabayar }}</td><td>{{ $b->status === 'dibayar' ? 'Dibayar' : 'Batal' }}</td>
                            <td class="text-nowrap"><a href="{{ route('inventory.jasa-medis.slip', $b->id_bayar) }}" target="_blank" class="btn btn-sm btn-outline-primary">Slip</a>
                                @if ($admin->isPemilik() && $b->status === 'dibayar')
                                    <form method="POST" action="{{ route('inventory.jasa-medis.batal', $b->id_bayar) }}" class="d-inline" onsubmit="const a = prompt('Alasan membatalkan {{ $b->no_bayar }}?'); if (!a) return false; this.alasan_batal.value = a; return true;">
                                        @csrf<input type="hidden" name="alasan_batal"><button class="btn btn-sm btn-outline-danger">Batal</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
