@extends('inventory.layouts.app')

@section('header', 'Salin Buku Status')

@section('content')
    @if ($jmlVerif)
        <div class="alert alert-warning py-2">Ada <b>{{ $jmlVerif }}</b> salinan yang menunggu persetujuan Anda. <a href="{{ route('inventory.pemeriksaan.verifikasi') }}">Periksa sekarang</a></div>
    @endif
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">Salin Buku Status Pasien</h3>
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="date" name="awal" value="{{ $awal }}" class="form-control form-control-sm w-auto">
                <input type="date" name="akhir" value="{{ $akhir }}" class="form-control form-control-sm w-auto">
                <button class="btn btn-sm btn-secondary">Tampilkan</button>
            </form>
        </div>
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach (['belum' => 'Belum Disalin', 'selesai' => 'Selesai Disalin'] as $s => $label)
                    <a href="{{ route('inventory.pemeriksaan.salinan', ['status' => $s, 'awal' => $awal, 'akhir' => $akhir]) }}"
                        class="btn btn-sm {{ $status === $s ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }} ({{ $jumlah[$s] }})</a>
                @endforeach
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead><tr><th>Tanggal</th><th>Antrean</th><th>Pasien</th><th>Poli / Dokter</th><th>Status salinan</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($data as $k)
                            @php $m = $pem[$k->id_kunjungan] ?? null; @endphp
                            <tr>
                                <td class="text-nowrap">{{ $k->tgl_kunjungan->format('d-m-Y') }}</td>
                                <td><b>{{ $k->kodeAntrian() }}</b></td>
                                <td>{{ $k->pasien->nm_pasien }}<br><small class="text-muted">RM {{ $k->pasien->no_rm }}</small></td>
                                <td class="small">{{ $k->poli->nm_poli ?? '-' }}<br>{{ $m->dokter->nm_dokter ?? $k->dokter->nm_dokter ?? '-' }}</td>
                                <td>@if ($m) <span class="badge bg-{{ $m->statusSalin()[1] }}">{{ $m->statusSalin()[0] }}</span>
                                        @if ($m->penyalin)<br><small class="text-muted">{{ $m->penyalin->nama_lengkap }}, {{ $m->waktu_salin->format('d-m H:i') }}</small>@endif
                                    @else <span class="badge bg-warning text-dark">Belum disalin</span> @endif</td>
                                <td><a href="{{ route('inventory.pemeriksaan.salin', $k->id_kunjungan) }}" class="btn btn-sm {{ $m?->selesai ? 'btn-outline-secondary' : 'btn-success' }}">{{ $m?->selesai ? 'Buka' : 'Salin' }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">{{ $status === 'belum' ? 'Semua buku status pada periode ini sudah disalin.' : 'Belum ada yang selesai disalin pada periode ini.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
