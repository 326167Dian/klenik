@extends('inventory.layouts.app')

@section('header', 'Kasir Klinik')

@section('content')
    @php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp

    <div class="mb-3"><a href="{{ route('inventory.kasir-klinik.index') }}" class="btn btn-sm btn-secondary">&laquo; Kembali</a></div>

    <div class="card">
        <div class="card-body">
            <div class="row small">
                <div class="col-md-4"><b>{{ $k->pasien->nm_pasien }}</b><br>RM {{ $k->pasien->no_rm }} · {{ $k->pasien->umur() }}</div>
                <div class="col-md-4">{{ $k->no_kunjungan }} · Antrean <b>{{ $k->kodeAntrian() }}</b><br>{{ $k->poli->nm_poli ?? '-' }} · {{ $k->dokter->nm_dokter ?? '-' }}</div>
                <div class="col-md-4">Penjamin: <b>{{ $k->penjamin->nm_penjamin ?? 'UMUM' }}</b>
                    @if ($k->no_kartu)<br>No kartu: {{ $k->no_kartu }}@endif
                    @if (($k->penjamin->ditanggung_persen ?? 0) > 0)<br><span class="badge bg-warning text-dark">Ditanggung {{ $fmt($k->penjamin->ditanggung_persen) }}%</span>@endif
                </div>
            </div>
        </div>
    </div>

    @if ($tagihan)
        {{-- ===== SUDAH DIBAYAR ===== --}}
        <div class="card mt-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">{{ $tagihan->no_tagihan }} <span class="badge bg-success">Lunas</span></h3>
                <div class="d-flex gap-2">
                    <a href="{{ route('inventory.kasir-klinik.kuitansi', $tagihan->id_tagihan) }}" target="_blank" class="btn btn-sm btn-primary">Cetak Kuitansi</a>
                    <a href="{{ route('inventory.kasir-klinik.detail-pembayaran', $tagihan->id_tagihan) }}" target="_blank" class="btn btn-sm btn-outline-primary">Detail Pembayaran</a>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-sm table-bordered">
                    <thead><tr><th>Jenis</th><th>Uraian</th><th class="text-end">Qty</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach ($tagihan->detail as $d)
                            <tr><td>{{ ucfirst($d->jenis) }}</td><td>{{ $d->uraian }}</td><td class="text-end">{{ $fmt($d->qty) }}</td><td class="text-end">{{ $rp($d->harga) }}</td><td class="text-end">{{ $rp($d->subtotal) }}</td></tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        @if ($tagihan->diskon > 0)<tr><th colspan="4" class="text-end">Diskon jasa ({{ $tagihan->alasan_diskon }})</th><th class="text-end">- {{ $rp($tagihan->diskon) }}</th></tr>@endif
                        <tr><th colspan="4" class="text-end">Total</th><th class="text-end">{{ $rp($tagihan->total) }}</th></tr>
                        @if ($tagihan->ditanggung > 0)<tr><th colspan="4" class="text-end">Ditanggung penjamin ({{ $fmt($tagihan->ditanggung_persen) }}%) — klaim {{ $tagihan->status_klaim === 'lunas' ? 'LUNAS' : 'BELUM' }}</th><th class="text-end">{{ $rp($tagihan->ditanggung) }}</th></tr>@endif
                        <tr class="table-success"><th colspan="4" class="text-end">Dibayar pasien ({{ $tagihan->carabayar->nm_carabayar ?? '-' }})</th><th class="text-end">{{ $rp($tagihan->dibayar_pasien) }}</th></tr>
                        @if ($tagihan->kembalian > 0)<tr><td colspan="4" class="text-end">Uang diterima / kembalian</td><td class="text-end">{{ $rp($tagihan->bayar) }} / {{ $rp($tagihan->kembalian) }}</td></tr>@endif
                    </tfoot>
                </table>
                @if ($resepSerah)
                    <form method="POST" action="{{ route('inventory.kasir-klinik.serahkan', $k->id_kunjungan) }}" class="row g-2 align-items-end border rounded p-2 mb-3">
                        @csrf
                        <div class="col-12"><b>Penyerahan obat {{ $resepSerah->no_resep }}</b></div>
                        <div class="col-md-4"><label class="form-label small mb-0">Petugas yang menyerahkan obat</label>
                            <select name="id_admin_serah" class="form-select form-select-sm" required>
                                <option value="">-- pilih petugas --</option>
                                @foreach ($staf as $s)<option value="{{ $s->id_admin }}" @selected(old('id_admin_serah') == $s->id_admin)>{{ $s->nama_lengkap }} ({{ $s->akses_level }})</option>@endforeach
                            </select></div>
                        <div class="col-md-3"><label class="form-label small mb-0">Nama penerima</label>
                            <input name="nm_penerima" class="form-control form-control-sm" maxlength="100" required value="{{ old('nm_penerima', $k->pasien->nm_pasien) }}"></div>
                        <div class="col-md-3"><label class="form-label small mb-0">Hubungan dengan pasien</label>
                            <input name="hubungan_penerima" class="form-control form-control-sm" maxlength="50" required value="{{ old('hubungan_penerima', 'Pasien sendiri') }}"></div>
                        <div class="col-md-2"><button class="btn btn-sm btn-success w-100">Obat Diserahkan</button></div>
                    </form>
                @endif
                <div class="small text-muted">Kasir: {{ $tagihan->kasir->nama_lengkap ?? '-' }} · {{ $tagihan->tgl_bayar->format('d-m-Y H:i') }} · Shift {{ $tagihan->shift }}</div>

                @if ($admin->isPemilik())
                    <form method="POST" action="{{ route('inventory.kasir-klinik.batal', $tagihan->id_tagihan) }}" class="row g-2 mt-3 border-top pt-3" onsubmit="return confirm('Batalkan pembayaran {{ $tagihan->no_tagihan }}? Jurnal kas terkait akan dihapus dan nota obat kembali belum dibayar.')">
                        @csrf
                        <div class="col-md-8"><input name="alasan_batal" class="form-control form-control-sm" placeholder="Alasan pembatalan (khusus pemilik)" required></div>
                        <div class="col-md-4"><button class="btn btn-sm btn-outline-danger">Batalkan Pembayaran</button></div>
                    </form>
                @endif
            </div>
        </div>
    @else
        {{-- ===== BELUM DIBAYAR ===== --}}
        @php $persen = $rincian['ditanggung_persen']; @endphp
        @if ($rincian['penghalang'])
            <div class="alert alert-warning mt-3">{{ $rincian['penghalang'] }}</div>
        @endif
        @if ($modeSalin && $k->status !== 'batal')
            <div class="mt-3"><a href="{{ route('inventory.kasir-klinik.salin', $k->id_kunjungan) }}" class="btn btn-sm btn-success">Input / ubah tindakan &amp; resep</a></div>
        @endif
        @if ($rincian['resep'] && $rincian['resep']->status === 'disiapkan')
            <div class="alert alert-info mt-3">Obat resep {{ $rincian['resep']->no_resep }} sudah disiapkan tetapi <b>belum diserahkan</b>. Pembayaran boleh diproses lebih dulu; kunjungan selesai setelah farmasi menyerahkan obat.</div>
        @endif

        <form method="POST" action="{{ route('inventory.kasir-klinik.bayar', $k->id_kunjungan) }}" id="formBayar">
            @csrf
            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title mb-0">Rincian Tagihan</h3></div>
                <div class="card-body">
                    <table class="table table-sm table-bordered align-middle">
                        <thead><tr><th>Jenis</th><th>Uraian</th><th class="text-end">Qty</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th><th></th></tr></thead>
                        <tbody id="baris">
                            @forelse ($rincian['tindakan'] as $i)
                                <tr><td>Tindakan</td><td>{{ $i['uraian'] }}
                                    @if ($i['standar'] === null)<br><small class="text-warning">di luar daftar tarif</small>
                                    @elseif (abs($i['standar'] - $i['harga']) > 0.001)<br><small class="text-warning">tarif standar {{ $rp($i['standar']) }}</small>@endif</td><td class="text-end">{{ $fmt($i['qty']) }}</td><td class="text-end">{{ $rp($i['harga']) }}</td><td class="text-end">{{ $rp($i['subtotal']) }}</td><td></td></tr>
                            @empty
                                <tr><td>Tindakan</td><td colspan="5" class="text-muted">Tidak ada tindakan dicatat{{ $modeSalin ? '' : ' dokter' }}.</td></tr>
                            @endforelse
                            @foreach ($rincian['obat'] as $i)
                                <tr><td>Obat</td><td>{{ $i['uraian'] }}</td><td class="text-end">{{ $fmt($i['qty']) }}</td><td class="text-end">{{ $rp($i['harga']) }}</td><td class="text-end">{{ $rp($i['subtotal']) }}</td><td></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="tambahLain">+ Biaya lain (administrasi, dll.)</button>
                </div>
            </div>

            <div class="row mt-3">
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="mb-2">
                                <label class="form-label small mb-0">Diskon jasa/tindakan (Rp)</label>
                                <input type="number" step="any" min="0" name="diskon" id="diskon" value="{{ old('diskon', 0) }}" class="form-control form-control-sm">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small mb-0">Alasan diskon</label>
                                <input name="alasan_diskon" value="{{ old('alasan_diskon') }}" class="form-control form-control-sm" placeholder="Wajib bila ada diskon">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small mb-0">Cara bayar</label>
                                <select name="id_carabayar" id="carabayar" class="form-select form-select-sm" required>
                                    @foreach ($carabayar as $c)
                                        <option value="{{ $c->id_carabayar }}" data-tunai="{{ (stripos($c->nm_carabayar, 'tunai') !== false || stripos($c->nm_carabayar, 'cash') !== false) ? 1 : 0 }}" @selected(old('id_carabayar') == $c->id_carabayar)>{{ $c->nm_carabayar }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2" id="boxBayar">
                                <label class="form-label small mb-0">Uang diterima (Rp)</label>
                                <input type="number" step="any" min="0" name="bayar" id="bayar" value="{{ old('bayar') }}" class="form-control form-control-sm">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <table class="table table-sm mb-2">
                                <tr><td>Jasa / tindakan</td><td class="text-end" id="tJasa"></td></tr>
                                <tr><td>Biaya lain</td><td class="text-end" id="tLain"></td></tr>
                                <tr><td>Diskon</td><td class="text-end" id="tDiskon"></td></tr>
                                <tr><td>Obat ({{ $rincian['resep']->no_resep ?? '-' }})</td><td class="text-end">{{ $rp($rincian['subtotal_obat']) }}</td></tr>
                                <tr class="fw-bold"><td>Total</td><td class="text-end" id="tTotal"></td></tr>
                                @if ($persen > 0)
                                    <tr class="text-warning"><td>Ditanggung {{ $rincian['penjamin']->nm_penjamin }} ({{ $fmt($persen) }}%)</td><td class="text-end" id="tTanggung"></td></tr>
                                @endif
                                <tr class="fs-5 fw-bold table-success"><td>Dibayar pasien</td><td class="text-end" id="tPasien"></td></tr>
                                <tr><td>Kembalian</td><td class="text-end" id="tKembali"></td></tr>
                            </table>
                            <button class="btn btn-success w-100" @disabled(! $shiftBuka || $rincian['penghalang'])>Proses Pembayaran</button>
                            @unless ($shiftBuka)<div class="small text-danger mt-1">Shift kasir belum dibuka.</div>@endunless
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @endif

    @if ($riwayatBatal->isNotEmpty())
        <div class="card mt-3"><div class="card-body small">
            <b>Riwayat pembayaran dibatalkan:</b>
            @foreach ($riwayatBatal as $b)<div>{{ $b->no_tagihan }} — {{ $rp($b->total) }} — {{ $b->alasan_batal }}</div>@endforeach
        </div></div>
    @endif
@endsection

@push('scripts')
@if (! $tagihan)
<script>
(function () {
    const jasa = {{ (float) $rincian['subtotal_tindakan'] }}, obat = {{ (float) $rincian['subtotal_obat'] }}, persen = {{ (float) $rincian['ditanggung_persen'] }};
    const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    let n = 0;
    const tbody = document.getElementById('baris');
    document.getElementById('tambahLain').addEventListener('click', () => {
        const i = n++;
        const tr = document.createElement('tr');
        tr.className = 'lain';
        tr.innerHTML = `<td>Lain</td><td><input name="lain[${i}][uraian]" class="form-control form-control-sm" required placeholder="Uraian"></td>
            <td><input type="number" step="any" min="0.01" name="lain[${i}][qty]" value="1" class="form-control form-control-sm text-end q" required></td>
            <td><input type="number" step="any" min="0" name="lain[${i}][harga]" value="0" class="form-control form-control-sm text-end h" required></td>
            <td class="text-end st"></td><td><button type="button" class="btn btn-sm btn-link text-danger hapus">&times;</button></td>`;
        tbody.appendChild(tr);
        hitung();
    });
    tbody.addEventListener('click', e => { if (e.target.classList.contains('hapus')) { e.target.closest('tr').remove(); hitung(); } });
    document.getElementById('formBayar').addEventListener('input', hitung);
    document.getElementById('carabayar').addEventListener('change', hitung);

    function hitung() {
        let lain = 0;
        tbody.querySelectorAll('tr.lain').forEach(tr => {
            const s = (parseFloat(tr.querySelector('.q').value) || 0) * (parseFloat(tr.querySelector('.h').value) || 0);
            tr.querySelector('.st').textContent = rp(s); lain += s;
        });
        const diskon = parseFloat(document.getElementById('diskon').value) || 0;
        const total = jasa + lain - diskon + obat;
        const tanggung = Math.round(total * persen) / 100;
        const pasien = total - tanggung;
        const sel = document.getElementById('carabayar');
        const tunai = sel.options[sel.selectedIndex]?.dataset.tunai === '1';
        document.getElementById('boxBayar').style.display = tunai ? '' : 'none';
        const bayar = parseFloat(document.getElementById('bayar').value) || 0;
        document.getElementById('tJasa').textContent = rp(jasa);
        document.getElementById('tLain').textContent = rp(lain);
        document.getElementById('tDiskon').textContent = '- ' + rp(diskon);
        document.getElementById('tTotal').textContent = rp(total);
        const tt = document.getElementById('tTanggung'); if (tt) tt.textContent = rp(tanggung);
        document.getElementById('tPasien').textContent = rp(pasien);
        document.getElementById('tKembali').textContent = tunai && bayar > 0 ? rp(Math.max(0, bayar - pasien)) : '-';
    }
    hitung();
})();
</script>
@endif
@if (session('cetak_kuitansi'))
<script>window.open(@json(route('inventory.kasir-klinik.kuitansi', session('cetak_kuitansi'))), '_blank');</script>
@endif
@endpush
