@extends('inventory.layouts.app')

@section('header', 'Resep ' . $r->no_resep)

@php
    $p = $r->pasien;
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
    $apoteker = $admin->isApoteker();
    $siapkan = $r->status === 'ditelaah';
    $nonRacik = $r->detail->whereNull('id_racikan');
@endphp

@section('content')
    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <div>
                    <span class="fs-5 fw-bold">{{ $p->nm_pasien }}</span>
                    <span class="text-muted">RM {{ $p->no_rm }} · {{ $p->jk }} · {{ $p->umur() }} {{ $pem && $pem->bb ? '· BB ' . $pem->bb . ' kg' : '' }}</span>
                    <br><small>{{ $r->no_resep }} · {{ $r->kunjungan->poli->nm_poli ?? '' }} · {{ $r->dokter->nm_dokter ?? '' }} (SIP {{ $r->dokter->no_sip ?? '-' }})
                        · {{ $r->tgl_resep->format('d-m-Y H:i') }} · Penjamin <b>{{ $r->penjamin->nm_penjamin ?? 'Umum' }}</b> · Depo {{ $r->depo->nm_lokasi ?? '-' }}</small>
                    <br><small>Diagnosa:
                        @forelse ($diagnosa as $d)
                            <span class="badge bg-{{ $d->jenis === 'primer' ? 'primary' : 'secondary' }}">{{ $d->kode_icd }}</span> {{ $d->nm_diagnosa }}{{ ! $loop->last ? ';' : '' }}
                        @empty - @endforelse
                    </small>
                </div>
                <div class="text-end">
                    <span class="badge bg-{{ $r->statusWarna() }} fs-6">{{ $r->statusLabel() }}</span>
                    <div class="mt-1">
                        <a href="{{ route('inventory.pemeriksaan.cetak-resep', $r->id_kunjungan) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Resep Asli</a>
                        @if (in_array($r->status, ['disiapkan', 'diserahkan']))
                            <a href="{{ route('inventory.farmasi.etiket', $r->id_resep) }}" target="_blank" class="btn btn-sm btn-success"><i class="feather icon-tag"></i> Etiket</a>
                        @endif
                        <a href="{{ route('inventory.farmasi.index') }}" class="btn btn-sm btn-light">Antrean</a>
                    </div>
                </div>
            </div>
            @if ($p->alergi)
                <div class="alert alert-danger py-1 mt-2 mb-0"><b>ALERGI:</b> {{ $p->alergi }}</div>
            @endif
            @if ($r->catatan_dokter)
                <div class="alert alert-info py-1 mt-2 mb-0"><b>Catatan dokter:</b> {{ $r->catatan_dokter }}</div>
            @endif
            @if ($r->hasil_telaah === 'perlu_konfirmasi' && $r->status === 'dikirim')
                <div class="alert alert-warning py-1 mt-2 mb-0"><b>Perlu konfirmasi dokter:</b> {{ $r->catatan_telaah }}</div>
            @endif
        </div>
    </div>

    <div class="row">
        <div class="col-xl-8">
            <form action="{{ route('inventory.farmasi.siapkan', $r->id_resep) }}" method="POST" id="form-siap"
                onsubmit="return confirm('Siapkan obat? Stok akan dikurangi dari {{ $r->depo->nm_lokasi ?? 'depo' }} (FEFO).')">
                @csrf
                <div class="card">
                    <div class="card-header py-2"><h3 class="card-title mb-0">Isi Resep</h3></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered align-middle">
                            <thead>
                                <tr>
                                    <th>Obat</th><th class="text-end">Diresepkan</th>
                                    @if (in_array($r->status, ['dikirim', 'ditelaah']))<th class="text-end">Stok Depo</th>@endif
                                    <th style="width: 120px">{{ $siapkan ? 'Qty Disiapkan' : 'Disiapkan' }}</th>
                                    <th>Signa</th><th class="text-end">Harga</th><th>Batch / ED</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($nonRacik as $d)
                                    @include('inventory.klinik.farmasi._baris', ['d' => $d, 'signa' => trim($d->signa . ' ' . ($d->aturan ? '— ' . $d->aturan : ''))])
                                @endforeach
                                @foreach ($r->racikan as $rc)
                                    <tr class="table-light">
                                        <td colspan="7"><b>R/ {{ $rc->nm_racikan }}</b> — {{ \App\Models\ResepRacikan::BENTUK[$rc->bentuk] ?? $rc->bentuk }}
                                            dtd No. {{ $rc->jumlah }} · S {{ $rc->signa }} {{ $rc->aturan ? '— ' . $rc->aturan : '' }}</td>
                                    </tr>
                                    @foreach ($r->detail->where('id_racikan', $rc->id_racikan) as $d)
                                        @include('inventory.klinik.farmasi._baris', ['d' => $d, 'signa' => '(bahan racikan)'])
                                    @endforeach
                                @endforeach
                            </tbody>
                            @if (in_array($r->status, ['disiapkan', 'diserahkan']))
                                <tfoot><tr><th colspan="{{ in_array($r->status, ['dikirim', 'ditelaah']) ? 5 : 4 }}" class="text-end">Total</th><th class="text-end">{{ $rp($r->total) }}</th><th></th></tr></tfoot>
                            @endif
                        </table>
                        @if ($siapkan)
                            <small class="text-muted d-block mb-2">Qty disiapkan boleh kurang dari resep (mis. stok kosong) — isi 0 untuk obat yang tidak diberikan dan tulis alasannya.</small>
                            <button class="btn btn-primary"><i class="feather icon-package"></i> Siapkan Obat</button>
                        @endif
                    </div>
                </div>
            </form>

            {{-- TELAAH --}}
            @if ($r->status === 'dikirim' || $r->perluTelaahSusulan())
                <div class="card">
                    <div class="card-header py-2"><h3 class="card-title mb-0">Telaah Resep <small class="text-muted">(khusus apoteker{{ $r->status !== 'dikirim' ? ', susulan' : '' }})</small></h3></div>
                    @if ($apoteker)
                        <form action="{{ route('inventory.farmasi.telaah', $r->id_resep) }}" method="POST">
                            @csrf
                            <div class="card-body">
                                <div class="row">
                                    @foreach (\App\Models\Resep::TELAAH as $grup => $items)
                                        <div class="col-md-4">
                                            <h6>{{ $grup }}</h6>
                                            @foreach ($items as $key => $label)
                                                <div class="form-check">
                                                    <input class="form-check-input cek-telaah" type="checkbox" name="cek[]" value="{{ $key }}" id="t-{{ $key }}"
                                                        @checked(in_array($key, old('cek', [])))>
                                                    <label class="form-check-label small" for="t-{{ $key }}">{{ $label }}</label>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                                <button type="button" class="btn btn-link btn-sm px-0" onclick="document.querySelectorAll('.cek-telaah').forEach(c => c.checked = true)">Centang semua</button>
                                <div class="row g-2 mt-1">
                                    <div class="col-md-4">
                                        <select name="hasil_telaah" class="form-select form-select-sm">
                                            <option value="layak">Layak dilayani</option>
                                            <option value="perlu_konfirmasi" @selected(old('hasil_telaah') === 'perlu_konfirmasi')>Perlu konfirmasi dokter</option>
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <input type="text" name="catatan_telaah" maxlength="255" class="form-control form-control-sm" value="{{ old('catatan_telaah') }}"
                                            placeholder="Catatan telaah / hal yang dikonfirmasi ke dokter">
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer py-2"><button class="btn btn-success btn-sm"><i class="feather icon-check-square"></i> Simpan Telaah</button></div>
                        </form>
                    @else
                        <div class="card-body text-muted">Menunggu telaah oleh apoteker.</div>
                    @endif
                </div>
            @endif

            {{-- PENYERAHAN --}}
            @if ($r->status === 'disiapkan')
                <div class="card">
                    <div class="card-header py-2"><h3 class="card-title mb-0">Penyerahan &amp; PIO <small class="text-muted">(khusus apoteker)</small></h3></div>
                    @if ($apoteker)
                        <form action="{{ route('inventory.farmasi.serahkan', $r->id_resep) }}" method="POST">
                            @csrf
                            <div class="card-body">
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="small">Nama penerima</label>
                                        <input type="text" name="nm_penerima" required maxlength="100" class="form-control form-control-sm" value="{{ old('nm_penerima', $p->nm_pasien) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small">Hubungan dengan pasien</label>
                                        <input type="text" name="hubungan_penerima" required maxlength="50" list="hub-list" class="form-control form-control-sm" value="{{ old('hubungan_penerima', 'Pasien sendiri') }}">
                                        <datalist id="hub-list">@foreach (['Pasien sendiri', 'Suami', 'Istri', 'Orang tua', 'Anak', 'Saudara', 'Lainnya'] as $h)<option value="{{ $h }}">@endforeach</datalist>
                                    </div>
                                </div>
                                <h6 class="small mb-1">Pelayanan Informasi Obat (PIO) yang diberikan:</h6>
                                @foreach (\App\Models\Resep::PIO as $key => $label)
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="checkbox" name="pio[]" value="{{ $key }}" id="pio-{{ $key }}" checked>
                                        <label class="form-check-label small" for="pio-{{ $key }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>
                            <div class="card-footer py-2 d-flex gap-2">
                                <button class="btn btn-success btn-sm"><i class="feather icon-check"></i> Serahkan Obat</button>
                            </div>
                        </form>
                        <form action="{{ route('inventory.farmasi.batal-siap', $r->id_resep) }}" method="POST" class="px-3 pb-3"
                            onsubmit="return confirm('Batalkan penyiapan? Stok dikembalikan ke depo dan nota penjualan dihapus.')">
                            @csrf
                            <button class="btn btn-outline-danger btn-sm">Batalkan Penyiapan</button>
                        </form>
                    @else
                        <div class="card-body text-muted">Obat siap. Menunggu diserahkan oleh apoteker.</div>
                    @endif
                </div>
            @endif

            {{-- BATAL RESEP --}}
            @if (in_array($r->status, ['dikirim', 'ditelaah']) && $apoteker)
                <form action="{{ route('inventory.farmasi.batal', $r->id_resep) }}" method="POST" class="mb-3"
                    onsubmit="const a = prompt('Alasan membatalkan resep {{ $r->no_resep }}?'); if (!a) return false; this.alasan_batal.value = a;">
                    @csrf
                    <input type="hidden" name="alasan_batal">
                    <button class="btn btn-outline-danger btn-sm">Batalkan Resep</button>
                </form>
            @endif
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header py-2"><h3 class="card-title mb-0">Jejak Pelayanan</h3></div>
                <div class="card-body small">
                    <div>📝 {{ $r->id_admin_input ? 'Disalin dari resep kertas' : 'Dikirim dokter' }}: <b>{{ $r->tgl_resep->format('H:i') }}</b>{{ $r->id_admin_input ? ' — ' . ($r->penyalin->nama_lengkap ?? '') : '' }}</div>
                    <div>🔍 Ditelaah: {!! $r->waktu_telaah ? '<b>' . $r->waktu_telaah->format('H:i') . '</b> — ' . e($r->penelaah->nama_lengkap ?? '') . ' (' . ($r->hasil_telaah === 'layak' ? 'layak' : 'perlu konfirmasi') . ')' : '-' !!}</div>
                    <div>📦 Disiapkan: {!! $r->waktu_siap ? '<b>' . $r->waktu_siap->format('H:i') . '</b> — ' . e($r->penyiap->nama_lengkap ?? '') : '-' !!}</div>
                    <div>🤝 Diserahkan: {!! $r->waktu_serah ? '<b>' . $r->waktu_serah->format('H:i') . '</b> — ' . e($r->penyerah->nama_lengkap ?? '') . ' kepada ' . e($r->nm_penerima) . ' (' . e($r->hubungan_penerima) . ')' : '-' !!}
                        @if ($r->id_admin_catat_serah && $r->id_admin_catat_serah !== $r->id_admin_serah) <span class="text-muted">(dicatat {{ $r->pencatatSerah->nama_lengkap ?? '-' }})</span>@endif</div>
                    @if ($r->waktuTunggu() !== null)
                        <div class="mt-1">⏱ Waktu tunggu: <b>{{ $r->waktuTunggu() }} menit</b></div>
                    @endif
                    @if ($r->status === 'batal')
                        <div class="text-danger mt-1">Dibatalkan: {{ $r->alasan_batal }}</div>
                    @endif
                </div>
            </div>
            <div class="card">
                <div class="card-header py-2"><h3 class="card-title mb-0">Obat Pasien 30 Hari Terakhir</h3></div>
                <div class="card-body small">
                    @forelse ($riwayatObat as $o)
                        <div class="border-bottom py-1">{{ \Carbon\Carbon::parse($o->tgl_resep)->format('d-m') }} · <b>{{ $o->nm_barang }}</b>
                            × {{ $fmt($o->qty_siap ?? $o->qty) }} {{ $o->signa ? '· S ' . $o->signa : '' }}</div>
                    @empty
                        <div class="text-muted">Tidak ada (berguna untuk cek duplikasi terapi).</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
