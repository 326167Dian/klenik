@extends($cetak ? 'inventory.klinik.laporan._cetak' : 'inventory.layouts.app')

@section('header', 'Laporan Kunjungan Klinik')

@section('content')
    @php
        $m = fn ($v) => $v !== null ? round($v) . ' menit' : '-';
        $pulang = ['pulang' => 'Pulang', 'kontrol' => 'Kontrol', 'rujuk' => 'Rujuk', 'rawat_inap' => 'Rawat inap'];
        $extra = '<div class="col-md-2"><label class="form-label small mb-0">Poli</label><select name="poli" class="form-select form-select-sm"><option value="">Semua</option>'
            . $poli->map(fn ($p) => '<option value="' . $p->id_poli . '"' . ($idPoli == $p->id_poli ? ' selected' : '') . '>' . e($p->nm_poli) . '</option>')->implode('')
            . '</select></div><div class="col-md-3"><label class="form-label small mb-0">Dokter</label><select name="dokter" class="form-select form-select-sm"><option value="">Semua</option>'
            . $dokter->map(fn ($d) => '<option value="' . $d->id_dokter . '"' . ($idDokter == $d->id_dokter ? ' selected' : '') . '>' . e($d->nm_dokter) . '</option>')->implode('')
            . '</select></div>';
    @endphp
    @unless ($cetak) @include('inventory.klinik.laporan._filter', ['extra' => $extra]) @endunless

    <div class="d-flex flex-wrap gap-2 mb-3">
        <span class="badge bg-primary fs-6">Kunjungan: {{ (int) $ringkas->total - (int) $ringkas->batal }}</span>
        <span class="badge bg-info fs-6">Pasien unik: {{ (int) $ringkas->pasien }}</span>
        <span class="badge bg-success fs-6">Pasien baru: {{ (int) $ringkas->baru }}</span>
        <span class="badge bg-secondary text-dark fs-6">Pasien lama: {{ (int) $ringkas->lama }}</span>
        <span class="badge bg-dark fs-6">Selesai: {{ (int) $ringkas->selesai }}</span>
        <span class="badge bg-danger fs-6">Batal: {{ (int) $ringkas->batal }}</span>
        <span class="badge bg-light text-dark fs-6">L: {{ $perJk['L'] ?? 0 }} · P: {{ $perJk['P'] ?? 0 }}</span>
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="card mb-3"><div class="card-body">
                <h4 class="h6">Per Poli</h4>
                <table class="table table-sm table-bordered mb-0">@foreach ($perPoli as $r)<tr><td>{{ $r->nama }}</td><td class="text-end">{{ $r->jml }}</td></tr>@endforeach</table>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3"><div class="card-body">
                <h4 class="h6">Per Dokter</h4>
                <table class="table table-sm table-bordered mb-0">@foreach ($perDokter as $r)<tr><td>{{ $r->nama }}</td><td class="text-end">{{ $r->jml }}</td></tr>@endforeach</table>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3"><div class="card-body">
                <h4 class="h6">Per Penjamin</h4>
                <table class="table table-sm table-bordered mb-0">@foreach ($perPenjamin as $r)<tr><td>{{ $r->nama }}</td><td class="text-end">{{ $r->jml }}</td></tr>@endforeach</table>
            </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-body">
                <h4 class="h6">Rata-rata Waktu Layanan</h4>
                <table class="table table-sm table-bordered mb-0">
                    <tr><td>Daftar → dipanggil dokter</td><td class="text-end">{{ $m($waktu->tunggu_dokter) }}</td></tr>
                    <tr><td>Lama pemeriksaan dokter</td><td class="text-end">{{ $m($waktu->lama_periksa) }}</td></tr>
                    <tr><td>Resep masuk → obat diserahkan</td><td class="text-end">{{ $m($tungguObat) }}</td></tr>
                    <tr><td>Daftar → selesai (total)</td><td class="text-end">{{ $m($waktu->total_layanan) }}</td></tr>
                </table>
            </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-body">
                <h4 class="h6">Status Pulang</h4>
                <table class="table table-sm table-bordered mb-0">@foreach ($pulang as $k => $label)<tr><td>{{ $label }}</td><td class="text-end">{{ $statusPulang[$k] ?? 0 }}</td></tr>@endforeach</table>
            </div></div>
        </div>
    </div>

    <div class="card mb-3"><div class="card-body">
        <h4 class="h6">Per Hari</h4>
        <table class="table table-sm table-bordered mb-0">
            <thead><tr><th>Tanggal</th><th class="text-end">Kunjungan</th><th class="text-end">Pasien baru</th></tr></thead>
            @foreach ($perHari as $r)<tr><td>{{ \Carbon\Carbon::parse($r->tgl)->format('d-m-Y') }}</td><td class="text-end">{{ $r->jml }}</td><td class="text-end">{{ $r->baru }}</td></tr>@endforeach
        </table>
    </div></div>

    <div class="card"><div class="card-body">
        <h4 class="h6">Daftar Kunjungan</h4>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle" @unless ($cetak) id="example1" @endunless>
                <thead><tr><th>Tanggal</th><th>No Kunjungan</th><th>RM</th><th>Pasien</th><th>JK</th><th>Jenis</th><th>Poli</th><th>Dokter</th><th>Penjamin</th><th>Diagnosa</th><th>Pulang</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($daftar as $r)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($r->tgl_kunjungan)->format('d-m-Y') }}</td><td>{{ $r->no_kunjungan }}</td><td>{{ $r->no_rm }}</td>
                            <td>{{ $r->nm_pasien }}</td><td>{{ $r->jk }}</td><td>{{ ucfirst($r->jenis) }}</td><td>{{ $r->nm_poli }}</td><td>{{ $r->nm_dokter ?? '-' }}</td>
                            <td>{{ $r->nm_penjamin ?? 'UMUM' }}</td><td>{{ $diag[$r->id_kunjungan] ?? '-' }}</td><td>{{ $pulang[$r->status_pulang] ?? '-' }}</td><td>{{ \App\Models\Kunjungan::STATUS[$r->status][0] ?? $r->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div></div>
@endsection
