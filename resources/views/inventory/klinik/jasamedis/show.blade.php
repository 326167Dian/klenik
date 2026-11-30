@extends('inventory.layouts.app')

@section('header', 'Jasa Medis Dokter')

@section('content')
    @php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); $belum = $rows->whereNull('id_bayar'); @endphp
    <div class="mb-3"><a href="{{ route('inventory.jasa-medis.index', ['awal' => $awal, 'akhir' => $akhir]) }}" class="btn btn-sm btn-secondary">&laquo; Kembali</a></div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">{{ $d->nm_dokter }}</h3>
            <form method="GET" class="d-flex gap-2">
                <input type="date" name="awal" value="{{ $awal }}" class="form-control form-control-sm">
                <input type="date" name="akhir" value="{{ $akhir }}" class="form-control form-control-sm">
                <button class="btn btn-sm btn-secondary">Tampilkan</button>
            </form>
        </div>
        <div class="card-body">
            <div class="d-flex gap-2 mb-3">
                <span class="badge bg-primary fs-6">Total: {{ $rp($rows->sum('jasa')) }}</span>
                <span class="badge bg-danger fs-6">Belum dibayar: {{ $rp($belum->sum('jasa')) }} ({{ $belum->count() }})</span>
            </div>
            <form method="POST" action="{{ route('inventory.jasa-medis.bayar', $d->id_dokter) }}" id="formJm" onsubmit="return confirm('Bayar jasa medis terpilih ke {{ $d->nm_dokter }}? Nilainya dicatat sebagai pengeluaran Jurnal Kas.')">
                @csrf
                <input type="hidden" name="awal" value="{{ $awal }}"><input type="hidden" name="akhir" value="{{ $akhir }}">
                <table class="table table-sm table-bordered align-middle">
                    <thead><tr>
                        <th>@if ($admin->isPemilik() && $belum->isNotEmpty())<input type="checkbox" id="semua" checked>@endif</th>
                        <th>Tgl Bayar</th><th>No Tagihan</th><th>Pasien</th><th>Tindakan</th><th class="text-end">Jasa medis</th><th>Status</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($rows as $r)
                            <tr>
                                <td>@if (! $r->id_bayar && $admin->isPemilik())<input type="checkbox" name="id[]" value="{{ $r->id_tagihan }}" data-jasa="{{ $r->jasa }}" class="pilih" checked>@endif</td>
                                <td>{{ \Carbon\Carbon::parse($r->tgl_bayar)->format('d-m-Y') }}</td>
                                <td><a href="{{ route('inventory.kasir-klinik.show', $r->id_kunjungan) }}">{{ $r->no_tagihan }}</a></td>
                                <td>{{ $r->nm_pasien }} <small class="text-muted">RM {{ $r->no_rm }}</small></td>
                                <td class="small">@foreach ($tindakan[$r->id_kunjungan] ?? [] as $t){{ $t->nm_tindakan }} × {{ rtrim(rtrim(number_format($t->qty, 2, ',', '.'), '0'), ',') }} ({{ $rp($t->jasa_medis) }})<br>@endforeach</td>
                                <td class="text-end">{{ $rp($r->jasa) }}</td>
                                <td>@if ($r->id_bayar)<a href="{{ route('inventory.jasa-medis.slip', $r->id_bayar) }}" target="_blank" class="badge bg-success">{{ $r->no_bayar }}</a>@else<span class="badge bg-warning text-dark">Belum</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">Tidak ada tagihan berjasa medis pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($admin->isPemilik() && $belum->isNotEmpty())
                    <div class="row g-2 align-items-end border-top pt-3">
                        <div class="col-md-2"><label class="form-label small mb-0">Dipilih</label><div class="fw-bold" id="tPilih"></div></div>
                        <div class="col-md-2"><label class="form-label small mb-0">Potongan (Rp)</label><input type="number" step="any" min="0" name="potongan" id="potongan" value="0" class="form-control form-control-sm"></div>
                        <div class="col-md-2"><label class="form-label small mb-0">Ket. potongan</label><input name="ket_potongan" class="form-control form-control-sm" placeholder="mis. PPh 21"></div>
                        <div class="col-md-1"><label class="form-label small mb-0">Cara</label><select name="carabayar" class="form-select form-select-sm"><option>TUNAI</option><option>TRANSFER</option></select></div>
                        <div class="col-md-2"><label class="form-label small mb-0">Keterangan</label><input name="keterangan" class="form-control form-control-sm"></div>
                        <div class="col-md-3"><div class="small">Dibayar: <b id="tBayar"></b></div><button class="btn btn-sm btn-success">Bayar Jasa Medis</button></div>
                    </div>
                @elseif (! $admin->isPemilik() && $belum->isNotEmpty())
                    <div class="small text-muted">Pembayaran jasa medis hanya dapat dilakukan oleh pemilik.</div>
                @endif
            </form>
        </div>
    </div>
@endsection

@push('scripts')
@if (session('cetak_slip'))
<script>window.open(@json(route('inventory.jasa-medis.slip', session('cetak_slip'))), '_blank');</script>
@endif
<script>
(function () {
    const f = document.getElementById('formJm'); if (!f || !document.getElementById('tPilih')) return;
    const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    const semua = document.getElementById('semua');
    semua && semua.addEventListener('change', () => { f.querySelectorAll('.pilih').forEach(c => c.checked = semua.checked); hitung(); });
    f.addEventListener('input', hitung); f.addEventListener('change', hitung);
    function hitung() {
        let t = 0; f.querySelectorAll('.pilih:checked').forEach(c => t += parseFloat(c.dataset.jasa) || 0);
        const pot = parseFloat(document.getElementById('potongan').value) || 0;
        document.getElementById('tPilih').textContent = rp(t);
        document.getElementById('tBayar').textContent = rp(Math.max(0, t - pot));
    }
    hitung();
})();
</script>
@endpush
