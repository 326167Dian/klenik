@extends('inventory.layouts.app')

@section('header', 'Kasir Klinik')

@section('content')
    @php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); @endphp
    @unless ($shiftBuka)
        <div class="alert alert-warning">Shift kasir hari ini belum dibuka. Pembayaran baru bisa diproses setelah shift dibuka di menu <b>Buka/Tutup Kasir</b>.</div>
    @endunless

    @if ($modeSalin)
        <div id="pasien-baru"></div>
        <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Belum Disalin <small class="text-muted">(buku status &amp; resep kertas, {{ \Carbon\Carbon::parse($tgl)->format('d-m-Y') }})</small></h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead><tr><th>Antrean</th><th>Pasien</th><th>Poli / Dokter</th><th>Penjamin</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($belumDisalin as $k)
                                <tr>
                                    <td><b>{{ $k->kodeAntrian() }}</b>@if (! $k->tgl_kunjungan->isSameDay($tgl))<br><small class="text-muted">{{ $k->tgl_kunjungan->format('d-m-Y') }}</small>@endif</td>
                                    <td>{{ $k->pasien->nm_pasien }}<br><small class="text-muted">RM {{ $k->pasien->no_rm }}</small></td>
                                    <td class="small">{{ $k->poli->nm_poli ?? '-' }}<br>{{ $k->dokter->nm_dokter ?? '-' }}</td>
                                    <td>{{ $k->penjamin->nm_penjamin ?? 'UMUM' }}</td>
                                    <td>@if ($k->status === 'kasir')<span class="badge bg-success">Selesai diperiksa{{ $k->waktu_selesai_periksa ? ' ' . $k->waktu_selesai_periksa->format('H:i') : '' }}</span>
                                        @else<span class="badge bg-{{ $k->statusWarna() }}">{{ $k->statusLabel() }}</span>@endif</td>
                                    <td><a href="{{ route('inventory.kasir-klinik.salin', $k->id_kunjungan) }}" class="btn btn-sm {{ $k->status === 'kasir' ? 'btn-success' : 'btn-outline-secondary' }}">Input</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Semua pasien hari ini sudah disalin. Pasien baru didaftarkan dulu di menu Pendaftaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="card{{ $modeSalin ? ' mt-3' : '' }}">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">Menunggu Pembayaran</h3>
            <div class="d-flex gap-2">
                <form method="GET" class="d-flex gap-2">
                    <input type="date" name="tgl" value="{{ $tgl }}" class="form-control form-control-sm">
                    <button class="btn btn-sm btn-secondary">Tampilkan</button>
                </form>
                <a href="{{ route('inventory.kasir-klinik.piutang') }}" class="btn btn-sm btn-outline-primary">Piutang Penjamin</a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle">
                    <thead>
                        <tr><th>Antrean</th><th>Tanggal</th><th>Pasien</th><th>Poli / Dokter</th><th>Penjamin</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($menunggu as $k)
                            <tr>
                                <td><b>{{ $k->kodeAntrian() }}</b><br><small class="text-muted">{{ $k->no_kunjungan }}</small></td>
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($k->tgl_kunjungan)->format('d-m-Y') }}</td>
                                <td>{{ $k->pasien->nm_pasien }}<br><small class="text-muted">RM {{ $k->pasien->no_rm }}</small></td>
                                <td class="small">{{ $k->poli->nm_poli ?? '-' }}<br>{{ $k->dokter->nm_dokter ?? '-' }}</td>
                                <td>{{ $k->penjamin->nm_penjamin ?? 'UMUM' }}</td>
                                <td>
                                    @if ($k->status === 'kasir')
                                        <span class="badge bg-warning text-dark">Di Kasir</span>
                                    @elseif (in_array($statusResep[$k->id_kunjungan] ?? '', ['dikirim', 'ditelaah'], true))
                                        <span class="badge bg-danger">Resep menunggu apoteker</span>
                                    @else
                                        <span class="badge bg-info">Obat siap, belum diserahkan</span>
                                    @endif
                                </td>
                                <td><a href="{{ route('inventory.kasir-klinik.show', $k->id_kunjungan) }}" class="btn btn-sm btn-primary">Proses</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">Tidak ada pasien yang menunggu pembayaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header"><h3 class="card-title mb-0">Pembayaran {{ \Carbon\Carbon::parse($tgl)->format('d-m-Y') }}</h3></div>
        <div class="card-body">
            <div class="d-flex flex-wrap gap-3 mb-3">
                @php $ok = $lunas->where('status', 'lunas'); @endphp
                <span class="badge bg-success fs-6">Transaksi: {{ $ok->count() }}</span>
                <span class="badge bg-primary fs-6">Total tagihan: {{ $rp($ok->sum('total')) }}</span>
                <span class="badge bg-secondary text-dark fs-6">Dibayar pasien: {{ $rp($ok->sum('dibayar_pasien')) }}</span>
                <span class="badge bg-warning text-dark fs-6">Ditanggung penjamin: {{ $rp($ok->sum('ditanggung')) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle" id="example1">
                    <thead>
                        <tr><th>No Tagihan</th><th>Jam</th><th>Pasien</th><th>Penjamin</th><th class="text-end">Total</th><th class="text-end">Dibayar</th><th>Cara Bayar</th><th>Kasir</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($lunas as $t)
                            <tr @class(['text-muted text-decoration-line-through' => $t->status === 'batal'])>
                                <td><b>{{ $t->no_tagihan }}</b></td>
                                <td>{{ $t->tgl_bayar->format('H:i') }}</td>
                                <td>{{ $t->pasien->nm_pasien ?? '-' }}</td>
                                <td>{{ $t->penjamin->nm_penjamin ?? 'UMUM' }}</td>
                                <td class="text-end">{{ $rp($t->total) }}</td>
                                <td class="text-end">{{ $rp($t->dibayar_pasien) }}</td>
                                <td>{{ $t->carabayar->nm_carabayar ?? '-' }}</td>
                                <td class="small">{{ $t->kasir->nama_lengkap ?? '-' }}</td>
                                <td>{!! $t->status === 'lunas' ? '<span class="badge bg-success">Lunas</span>' : '<span class="badge bg-danger">Batal</span>' !!}</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('inventory.kasir-klinik.show', $t->id_kunjungan) }}" class="btn btn-sm btn-outline-secondary">Buka</a>
                                    @if ($t->status === 'lunas')
                                        <a href="{{ route('inventory.kasir-klinik.kuitansi', $t->id_tagihan) }}" target="_blank" class="btn btn-sm btn-outline-primary">Kuitansi</a>
                                        <a href="{{ route('inventory.kasir-klinik.detail-pembayaran', $t->id_tagihan) }}" target="_blank" class="btn btn-sm btn-outline-primary">Detail Pembayaran</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@if ($modeSalin)
@push('scripts')
<script>
(function () {
    // Beri tahu kasir saat perawat menandai pasien selesai diperiksa, tanpa memuat ulang halaman.
    const wadah = document.getElementById('pasien-baru');
    const kunci = d => d.id + ':' + d.waktu;
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const sudah = new Set(@json($belumDisalin->where('status', 'kasir')->map(fn ($k) => $k->id_kunjungan . ':' . $k->waktu_selesai_periksa?->timestamp)->values()));

    function bunyi() {
        try {
            const a = new (window.AudioContext || window.webkitAudioContext)();
            [[880, 0], [660, .25]].forEach(([f, t]) => {
                const o = a.createOscillator(), g = a.createGain();
                o.frequency.value = f; o.connect(g); g.connect(a.destination);
                g.gain.setValueAtTime(.25, a.currentTime + t); g.gain.exponentialRampToValueAtTime(.001, a.currentTime + t + .5);
                o.start(a.currentTime + t); o.stop(a.currentTime + t + .5);
            });
        } catch (e) { /* browser belum mengizinkan suara sebelum halaman diklik */ }
    }

    async function cek() {
        try {
            const r = await fetch(@json(route('inventory.kasir-klinik.selesai-periksa')), { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const data = await r.json(), aktif = new Set(data.map(kunci));
            // sudah diinput / dibatalkan -> pemberitahuannya hilang
            wadah.querySelectorAll('[data-kunci]').forEach(x => { if (!aktif.has(x.dataset.kunci)) x.remove(); });
            const baru = data.filter(d => !sudah.has(kunci(d)));
            baru.forEach(d => {
                sudah.add(kunci(d));
                const x = document.createElement('div');
                x.className = 'alert alert-success d-flex justify-content-between align-items-center py-2';
                x.dataset.kunci = kunci(d);
                x.innerHTML = `<span><b>${esc(d.kode)}</b> ${esc(d.nama)} selesai diperiksa dan menuju kasir.</span><a href="${esc(d.url)}" class="btn btn-sm btn-success">Input</a>`;
                wadah.appendChild(x);
            });
            if (baru.length) bunyi();
        } catch (e) { /* koneksi putus sesaat, dicoba lagi */ }
    }
    setInterval(cek, 8000);
})();
</script>
@endpush
@endif
