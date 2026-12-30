@extends($cetak ? 'inventory.klinik.laporan._cetak' : 'inventory.layouts.app')

@section('header', 'Laporan Selisih Tarif Tindakan')

@section('content')
    @php $rp = fn ($n) => number_format((float) $n, 0, ',', '.'); $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp
    @php $extra = '<div class="col-md-3"><label class="form-label small mb-0">Dokter</label><select name="dokter" class="form-select form-select-sm"><option value="">Semua dokter</option>'
        . $dokter->map(fn ($d) => '<option value="' . $d->id_dokter . '"' . ($idDokter == $d->id_dokter ? ' selected' : '') . '>' . e($d->nm_dokter) . '</option>')->implode('') . '</select></div>'; @endphp
    @unless ($cetak) @include('inventory.klinik.laporan._filter') @endunless

    <div class="alert alert-light border small no-print">Tindakan salinan buku status yang tarifnya berbeda dari daftar tarif, atau tidak ada di daftar. Cocokkan dengan buku status dokter. Selisihnya masuk ke jasa dokter.</div>

    <div class="row">
        @foreach (['Per Dokter' => $perDokter, 'Per Kasir' => $perKasir] as $judulRekap => $rekap)
            <div class="col-lg-6"><div class="card mb-3"><div class="card-body">
                <h4 class="h6">{{ $judulRekap }}</h4>
                <table class="table table-sm table-bordered mb-0">
                    <thead><tr><th>Nama</th><th class="text-end">Baris</th><th class="text-end">Naik</th><th class="text-end">Turun</th><th class="text-end">Di luar daftar</th></tr></thead>
                    @forelse ($rekap as $nama => $r)
                        <tr><td>{{ $nama }}</td><td class="text-end">{{ $r->jml }}</td><td class="text-end">{{ $rp($r->naik) }}</td><td class="text-end">{{ $rp($r->turun) }}</td><td class="text-end">{{ $rp($r->luar) }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Tidak ada.</td></tr>
                    @endforelse
                </table>
            </div></div></div>
        @endforeach
    </div>

    <div class="card"><div class="card-body"><div class="table-responsive">
        <table class="table table-sm table-bordered align-middle mb-0">
            <thead><tr><th>Waktu input</th><th>Pasien</th><th>Dokter</th><th>Tindakan</th><th class="text-end">Qty</th><th class="text-end">Standar</th><th class="text-end">Dipakai</th><th class="text-end">Selisih</th><th>Alasan</th><th>Kasir</th><th>Tagihan</th></tr></thead>
            <tbody>
                @forelse ($data as $r)
                    <tr>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($r->waktu_input)->format('d-m-Y H:i') }}</td>
                        <td>{{ $r->nm_pasien }}<br><small class="text-muted">RM {{ $r->no_rm }}</small></td>
                        <td>{{ $r->nm_dokter ?? '-' }}</td><td>{{ $r->nm_tindakan }}</td><td class="text-end">{{ $qty($r->qty) }}</td>
                        <td class="text-end">{{ $r->tarif_standar === null ? 'tidak ada' : $rp($r->tarif_standar) }}</td>
                        <td class="text-end">{{ $rp($r->tarif) }}</td>
                        <td class="text-end">@if ($r->selisih === null) - @else<b class="{{ $r->selisih < 0 ? 'text-danger' : 'text-success' }}">{{ $r->selisih > 0 ? '+' : '' }}{{ $rp($r->selisih) }}</b>@endif</td>
                        <td>{{ $r->alasan_tarif ?? '-' }}</td><td>{{ $r->nama_lengkap ?? '-' }}</td>
                        <td>{{ $r->no_tagihan ?? 'belum dibayar' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center text-muted">Tidak ada selisih tarif pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div></div>
@endsection
