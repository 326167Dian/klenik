@extends('inventory.layouts.app')

@section('header', 'Antrean Resep Farmasi')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">Antrean Resep {{ \Carbon\Carbon::parse($tgl)->format('d-m-Y') }}</h3>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small">Rata-rata waktu tunggu obat: <b>{{ $rataTunggu !== null ? round($rataTunggu) . ' menit' : '-' }}</b></span>
                <a href="{{ route('inventory.farmasi.kerja') }}" class="btn btn-sm btn-primary">Kerja Apoteker</a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label mb-0 small">Tanggal</label>
                    <input type="date" name="tgl" value="{{ $tgl }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label mb-0 small">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="aktif" @selected($status === 'aktif')>Perlu dilayani</option>
                        <option value="semua" @selected($status === 'semua')>Semua</option>
                        @if ($jmlBelumTelaah || $status === 'belum_telaah')
                            <option value="belum_telaah" @selected($status === 'belum_telaah')>Belum ditelaah (semua tanggal)</option>
                        @endif
                        @foreach (\App\Models\Resep::STATUS as $val => [$label])
                            @continue($val === 'draft')
                            <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label mb-0 small">Depo</label>
                    <select name="depo" class="form-select form-select-sm">
                        <option value="">Semua depo</option>
                        @foreach ($depo as $d)
                            <option value="{{ $d->id_lokasi }}" @selected($idDepo == $d->id_lokasi)>{{ $d->nm_lokasi }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4"><button class="btn btn-sm btn-secondary">Tampilkan</button></div>
            </form>

            @if ($jmlBelumTelaah)
                <div class="alert alert-warning py-2">Ada <b>{{ $jmlBelumTelaah }}</b> resep salinan yang sudah dilayani tetapi <b>belum ditelaah apoteker</b>.
                    <a href="{{ route('inventory.farmasi.index', ['status' => 'belum_telaah']) }}">Tampilkan</a></div>
            @endif

            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach (\App\Models\Resep::STATUS as $st => [$label, $warna])
                    @continue($st === 'draft')
                    <span class="badge bg-{{ $warna }} fs-6">{{ $label }}: {{ $rekap[$st] ?? 0 }}</span>
                @endforeach
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle">
                    <thead>
                        <tr><th>No Resep</th><th>Masuk</th><th>Pasien</th><th>Poli / Dokter</th><th>Penjamin</th><th class="text-end">Item</th><th>Status</th><th>Tunggu</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($data as $r)
                            <tr>
                                <td><b>{{ $r->no_resep }}</b></td>
                                <td class="text-nowrap">{{ $r->tgl_resep->format($status === 'belum_telaah' ? 'd-m H:i' : 'H:i') }}</td>
                                <td>{{ $r->pasien->nm_pasien }}<br><small class="text-muted">RM {{ $r->pasien->no_rm }} · {{ $r->pasien->umur() }}</small>
                                    @if ($r->pasien->alergi)<br><span class="badge bg-danger">ALERGI</span>@endif
                                </td>
                                <td class="small">{{ $r->kunjungan->poli->nm_poli ?? '-' }}<br>{{ $r->dokter->nm_dokter ?? '-' }}</td>
                                <td class="small">{{ $r->penjamin->nm_penjamin ?? '-' }}</td>
                                <td class="text-end">{{ $r->detail_count }}</td>
                                <td>
                                    <span class="badge bg-{{ $r->statusWarna() }}">{{ $r->statusLabel() }}</span>
                                    @if ($r->perluTelaahSusulan())
                                        <br><span class="badge bg-warning text-dark">belum ditelaah</span>
                                    @endif
                                    @if ($r->hasil_telaah === 'perlu_konfirmasi' && $r->status === 'dikirim')
                                        <br><span class="badge bg-danger">perlu konfirmasi dokter</span>
                                    @endif
                                </td>
                                <td class="small text-nowrap">
                                    @if ($r->waktuTunggu() !== null)
                                        {{ $r->waktuTunggu() }} mnt
                                    @elseif (! in_array($r->status, ['batal']))
                                        <span class="{{ $r->tgl_resep->diffInMinutes(now()) > 30 ? 'text-danger fw-bold' : '' }}">{{ (int) $r->tgl_resep->diffInMinutes(now()) }} mnt</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('inventory.farmasi.show', $r->id_resep) }}" class="btn btn-sm {{ in_array($r->status, ['dikirim', 'ditelaah', 'disiapkan']) ? 'btn-primary' : 'btn-outline-secondary' }}">
                                        {{ in_array($r->status, ['dikirim', 'ditelaah', 'disiapkan']) ? 'Layani' : 'Lihat' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted">Tidak ada resep.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <small class="text-muted">Waktu tunggu merah = lebih dari 30 menit sejak resep dikirim dokter. Halaman diperbarui otomatis setiap 30 detik.</small>
        </div>
    </div>
@endsection

@push('scripts')
    <script>setTimeout(() => location.reload(), 30000);</script>
@endpush
