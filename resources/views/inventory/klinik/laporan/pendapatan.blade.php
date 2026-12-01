@extends($cetak ? 'inventory.klinik.laporan._cetak' : 'inventory.layouts.app')

@section('header', 'Laporan Pendapatan Klinik')

@section('content')
    @php $rp = fn ($n) => number_format((float) $n, 0, ',', '.'); @endphp
    @unless ($cetak) @include('inventory.klinik.laporan._filter') @endunless

    <div class="alert alert-light border small no-print">Sumber: tagihan Kasir Klinik yang <b>lunas</b>, berdasarkan tanggal bayar. Penjualan apotek biasa (non-klinik) tidak termasuk.</div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <span class="badge bg-primary fs-6">Tagihan: {{ (int) $ringkas->jml }}</span>
        <span class="badge bg-success fs-6">Total: Rp {{ $rp($ringkas->total) }}</span>
        <span class="badge bg-secondary text-dark fs-6">Jasa bersih: Rp {{ $rp($ringkas->tindakan + $ringkas->lain - $ringkas->diskon) }}</span>
        <span class="badge bg-info fs-6">Obat: Rp {{ $rp($ringkas->obat) }}</span>
        <span class="badge bg-dark fs-6">Dibayar pasien: Rp {{ $rp($ringkas->pasien) }}</span>
        <span class="badge bg-warning text-dark fs-6">Ditanggung penjamin: Rp {{ $rp($ringkas->ditanggung) }}</span>
    </div>

    <div class="card mb-3"><div class="card-body">
        <h4 class="h6">Per Hari</h4>
        <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0">
            <thead><tr><th>Tanggal</th><th class="text-end">Tagihan</th><th class="text-end">Tindakan</th><th class="text-end">Lain</th><th class="text-end">Diskon</th><th class="text-end">Obat</th><th class="text-end">Total</th><th class="text-end">Penjamin</th><th class="text-end">Pasien</th></tr></thead>
            <tbody>
                @foreach ($perHari as $r)
                    <tr><td>{{ \Carbon\Carbon::parse($r->tgl)->format('d-m-Y') }}</td><td class="text-end">{{ $r->jml }}</td><td class="text-end">{{ $rp($r->tindakan) }}</td><td class="text-end">{{ $rp($r->lain) }}</td><td class="text-end">{{ $rp($r->diskon) }}</td><td class="text-end">{{ $rp($r->obat) }}</td><td class="text-end"><b>{{ $rp($r->total) }}</b></td><td class="text-end">{{ $rp($r->ditanggung) }}</td><td class="text-end">{{ $rp($r->pasien) }}</td></tr>
                @endforeach
            </tbody>
            <tfoot><tr><th>Jumlah</th><th class="text-end">{{ (int) $ringkas->jml }}</th><th class="text-end">{{ $rp($ringkas->tindakan) }}</th><th class="text-end">{{ $rp($ringkas->lain) }}</th><th class="text-end">{{ $rp($ringkas->diskon) }}</th><th class="text-end">{{ $rp($ringkas->obat) }}</th><th class="text-end">{{ $rp($ringkas->total) }}</th><th class="text-end">{{ $rp($ringkas->ditanggung) }}</th><th class="text-end">{{ $rp($ringkas->pasien) }}</th></tr></tfoot>
        </table>
        </div>
    </div></div>

    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-body">
                <h4 class="h6">Per Dokter</h4>
                <table class="table table-sm table-bordered mb-0">
                    <thead><tr><th>Dokter</th><th class="text-end">Pasien</th><th class="text-end">Jasa</th><th class="text-end">Obat</th><th class="text-end">Total</th></tr></thead>
                    @foreach ($perDokter as $r)<tr><td>{{ $r->nama }}</td><td class="text-end">{{ $r->jml }}</td><td class="text-end">{{ $rp($r->jasa) }}</td><td class="text-end">{{ $rp($r->obat) }}</td><td class="text-end">{{ $rp($r->total) }}</td></tr>@endforeach
                </table>
            </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-body">
                <h4 class="h6">Per Penjamin</h4>
                <table class="table table-sm table-bordered mb-0">
                    <thead><tr><th>Penjamin</th><th class="text-end">Tagihan</th><th class="text-end">Total</th><th class="text-end">Ditanggung</th><th class="text-end">Piutang</th><th class="text-end">Pasien</th></tr></thead>
                    @foreach ($perPenjamin as $r)<tr><td>{{ $r->nama }}</td><td class="text-end">{{ $r->jml }}</td><td class="text-end">{{ $rp($r->total) }}</td><td class="text-end">{{ $rp($r->ditanggung) }}</td><td class="text-end">{{ $rp($r->piutang) }}</td><td class="text-end">{{ $rp($r->pasien) }}</td></tr>@endforeach
                </table>
            </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-body">
                <h4 class="h6">Per Tindakan / Biaya Lain</h4>
                <table class="table table-sm table-bordered mb-0">
                    <thead><tr><th>Uraian</th><th class="text-end">Qty</th><th class="text-end">Nilai</th></tr></thead>
                    @foreach ($perTindakan as $r)<tr><td>{{ $r->uraian }} @if ($r->jenis === 'lain')<small class="text-muted">(lain)</small>@endif</td><td class="text-end">{{ rtrim(rtrim(number_format($r->qty, 2, ',', '.'), '0'), ',') }}</td><td class="text-end">{{ $rp($r->nilai) }}</td></tr>@endforeach
                </table>
            </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-body">
                <h4 class="h6">Per Cara Bayar (porsi pasien)</h4>
                <table class="table table-sm table-bordered mb-0">
                    <thead><tr><th>Cara bayar</th><th class="text-end">Tagihan</th><th class="text-end">Nilai</th></tr></thead>
                    @foreach ($perCarabayar as $r)<tr><td>{{ $r->nama }}</td><td class="text-end">{{ $r->jml }}</td><td class="text-end">{{ $rp($r->nilai) }}</td></tr>@endforeach
                </table>
            </div></div>
        </div>
    </div>
@endsection
