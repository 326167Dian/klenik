@extends('inventory.layouts.app')

@section('header', 'Antrean Poli')

@section('content')
    @php $menyalin = \Illuminate\Support\Facades\Auth::guard('admin')->user()->bolehMenyalinRm() && ! \Illuminate\Support\Facades\Auth::guard('admin')->user()->isDokter(); @endphp
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">Antrean {{ \Carbon\Carbon::parse($tgl)->format('d-m-Y') }}</h3>
            <div>
                <a href="{{ route('inventory.antrean.display') }}" target="_blank" class="btn btn-sm btn-dark"><i class="feather icon-monitor"></i> Layar TV</a>
                <a href="{{ route('inventory.pendaftaran.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Pendaftaran</a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label mb-0 small">Tanggal</label>
                    <input type="date" name="tgl" value="{{ $tgl }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label mb-0 small">Poli</label>
                    <select name="poli" class="form-select form-select-sm">
                        <option value="">Semua poli</option>
                        @foreach ($poli as $p)
                            <option value="{{ $p->id_poli }}" @selected($idPoli == $p->id_poli)>{{ $p->nm_poli }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label mb-0 small">Dokter</label>
                    <select name="dokter" class="form-select form-select-sm">
                        <option value="">Semua dokter</option>
                        @foreach ($dokter as $d)
                            <option value="{{ $d->id_dokter }}" @selected($idDokter == $d->id_dokter)>{{ $d->nm_dokter }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4"><button class="btn btn-sm btn-secondary">Tampilkan</button></div>
            </form>

            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach (\App\Models\Kunjungan::STATUS as $st => [$label, $warna])
                    <span class="badge bg-{{ $warna }} fs-6">{{ $label }}: {{ $rekap[$st] ?? 0 }}</span>
                @endforeach
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle">
                    <thead>
                        <tr><th>Antrean</th><th>Pasien</th><th>Poli / Dokter</th><th>Penjamin</th><th>Keluhan</th><th>Daftar</th><th>Status</th><th style="width: 260px">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($data as $k)
                            <tr class="{{ $k->status === 'dipanggil' ? 'table-info' : ($k->status === 'batal' ? 'text-muted' : '') }}">
                                <td class="fs-5 fw-bold text-nowrap">{{ $k->kodeAntrian() }}</td>
                                <td>
                                    <a href="{{ route('inventory.pasien.show', $k->id_pasien) }}">{{ $k->pasien->nm_pasien }}</a>
                                    <br><small class="text-muted">RM {{ $k->pasien->no_rm }} · {{ $k->pasien->jk }} · {{ $k->pasien->umur() }} · {{ $k->jenis }}</small>
                                    @if ($k->pasien->alergi)<br><span class="badge bg-danger">ALERGI: {{ $k->pasien->alergi }}</span>@endif
                                </td>
                                <td class="small">{{ $k->poli->nm_poli }}<br>{{ $k->dokter->nm_dokter ?? '-' }}</td>
                                <td class="small">{{ $k->penjamin->nm_penjamin ?? '-' }}</td>
                                <td class="small">{{ $k->keluhan ?: '-' }}</td>
                                <td class="small text-nowrap">{{ $k->waktu_daftar->format('H:i') }}</td>
                                <td><span class="badge bg-{{ $k->statusWarna() }}">{{ $k->statusLabel() }}</span></td>
                                <td class="text-nowrap">
                                    @if ($bisaPeriksa && $menyalin && $k->status !== 'batal')
                                        <a href="{{ route('inventory.pemeriksaan.salin', $k->id_kunjungan) }}" class="btn btn-sm btn-success"><i class="feather icon-clipboard"></i> Salin Status</a>
                                    @elseif ($bisaPeriksa && $k->status !== 'batal')
                                        <a href="{{ route('inventory.pemeriksaan.show', $k->id_kunjungan) }}"
                                            class="btn btn-sm {{ in_array($k->status, ['menunggu', 'dipanggil', 'diperiksa']) ? 'btn-success' : 'btn-outline-info' }}">
                                            <i class="feather icon-clipboard"></i> {{ in_array($k->status, ['menunggu', 'dipanggil', 'diperiksa']) ? 'Periksa' : 'Lihat' }}
                                        </a>
                                    @endif
                                    @if ($modeSalin) @include('inventory.klinik.antrean._selesai', ['k' => $k]) @endif
                                    @if (in_array($k->status, ['menunggu', 'dipanggil']))
                                        <form action="{{ route('inventory.antrean.panggil', $k->id_kunjungan) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-primary btn-sm"><i class="feather icon-volume-2"></i> {{ $k->status === 'dipanggil' ? 'Panggil Ulang' : 'Panggil' }}</button>
                                        </form>
                                    @endif
                                    @if ($k->status === 'dipanggil')
                                        <form action="{{ route('inventory.antrean.lewati', $k->id_kunjungan) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-outline-secondary btn-sm" title="Pasien belum datang, kembalikan ke antrean">Lewati</button>
                                        </form>
                                    @endif
                                    @if (in_array($k->status, ['menunggu', 'dipanggil']))
                                        <form action="{{ route('inventory.antrean.batal', $k->id_kunjungan) }}" method="POST" class="d-inline"
                                            onsubmit="const a = prompt('Alasan membatalkan kunjungan {{ $k->kodeAntrian() }}?'); if (!a) return false; this.alasan_batal.value = a;">
                                            @csrf
                                            <input type="hidden" name="alasan_batal">
                                            <button class="btn btn-outline-danger btn-sm">Batal</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('inventory.pendaftaran.tiket', $k->id_kunjungan) }}" target="_blank" class="btn btn-light btn-sm" title="Cetak ulang tiket">
                                        <i class="feather icon-printer"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">Tidak ada antrean.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($modeSalin)
                <small class="text-muted d-block">Setelah dokter selesai, tekan <b>Selesai &amp; Panggil Berikutnya</b>. Kasir langsung diberi tahu; menyalin buku status boleh belakangan.</small>
            @endif
            <small class="text-muted">Tombol <b>Periksa</b> membuka layar pemeriksaan (TTV oleh perawat; SOAP, diagnosa &amp; resep oleh dokter).</small>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Segarkan otomatis tiap 30 detik supaya pendaftar baru langsung terlihat.
        setTimeout(() => location.reload(), 30000);
    </script>
@endpush
