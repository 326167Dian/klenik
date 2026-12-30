@extends('inventory.layouts.app')

@section('header', 'Rekam Medis ' . $p->nm_pasien)

@section('content')
    @php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
        $pulang = ['pulang' => 'Pulang', 'kontrol' => 'Kontrol', 'rujuk' => 'Rujuk', 'rawat_inap' => 'Rawat inap'];
        $menyalin = ! $admin->isDokter() && $admin->bolehMenyalinRm();
        $bisaSurat = $admin->isDokter() || $menyalin;
    @endphp
    <div class="mb-3 d-flex gap-2"><a href="{{ route('inventory.rekam-medis.index') }}" class="btn btn-sm btn-secondary">&laquo; Cari pasien</a></div>

    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="row small">
                <div class="col-md-4">
                    <span class="fs-5 fw-bold">{{ $p->nm_pasien }}</span><br>
                    RM <b>{{ $p->no_rm }}</b> · {{ $p->jk === 'L' ? 'Laki-laki' : 'Perempuan' }} · {{ $p->umur() }}{{ $p->gol_darah ? ' · Gol. ' . $p->gol_darah : '' }}
                </div>
                <div class="col-md-4">
                    NIK {{ $p->nik ?? '-' }}<br>
                    {{ collect([$p->tempat_lahir, $p->tgl_lahir ? \Carbon\Carbon::parse($p->tgl_lahir)->format('d-m-Y') : null])->filter()->implode(', ') ?: '-' }} · {{ $p->pekerjaan ?? '-' }}<br>
                    {{ $p->alamat ?? '-' }} · {{ $p->tlp ?? '-' }}
                </div>
                <div class="col-md-4">
                    Penjamin: {{ $p->penjamin->nm_penjamin ?? 'Umum' }} {{ $p->no_kartu ? '(' . $p->no_kartu . ')' : '' }}<br>
                    Kunjungan: <b>{{ $kunjungan->count() }}</b> kali
                </div>
            </div>
            @if ($p->alergi)
                <div class="alert alert-danger py-1 mt-2 mb-0"><b>ALERGI:</b> {{ $p->alergi }}</div>
            @endif
        </div>
    </div>

    <div class="row">
        <div class="col-xl-8">
            @forelse ($kunjungan as $k)
                @php $m = $pem[$k->id_kunjungan] ?? null; @endphp
                <div class="card mb-3">
                    <div class="card-header py-2 d-flex justify-content-between flex-wrap gap-2 align-items-center">
                        <div>
                            <b>{{ $k->tgl_kunjungan->format('d-m-Y') }}</b> · {{ $k->no_kunjungan }} · {{ $k->poli->nm_poli ?? '-' }} · {{ $m->dokter->nm_dokter ?? $k->dokter->nm_dokter ?? '-' }}
                            · {{ $k->penjamin->nm_penjamin ?? 'Umum' }}
                            <span class="badge bg-{{ $k->statusWarna() }}">{{ $k->statusLabel() }}</span>
                        </div>
                        @if ($m)
                            <div class="d-flex gap-1">
                                <a href="{{ route('inventory.rekam-medis.resume', $k->id_kunjungan) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Resume</a>
                                @if ($bisaSurat && ($admin->isDokter() || $m->id_dokter))
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">{{ $menyalin ? 'Salin surat' : 'Buat surat' }}</button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @foreach (\App\Models\SuratMedis::JENIS as $j => [$label])
                                                <li><a class="dropdown-item" href="{{ route('inventory.rekam-medis.surat.form', ['kunjungan' => $k->id_kunjungan, 'jenis' => $j]) }}">{{ $label }}</a></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="card-body py-2 small">
                        @if (! $m)
                            <span class="text-muted">Belum ada pemeriksaan. Keluhan: {{ $k->keluhan ?? '-' }}</span>
                        @else
                            @if ($m->td() || $m->suhu || $m->bb)
                                <div class="mb-1"><b>TTV:</b> TD {{ $m->td() ?? '-' }} · Nadi {{ $m->nadi ?? '-' }} · RR {{ $m->rr ?? '-' }} · Suhu {{ $m->suhu ?? '-' }}°C
                                    · SpO₂ {{ $m->spo2 ?? '-' }}% · BB {{ $m->bb ?? '-' }} kg · TB {{ $m->tb ?? '-' }} cm{{ $m->imt() ? ' · IMT ' . $m->imt() : '' }}</div>
                            @endif
                            <div class="row">
                                <div class="col-md-6"><b>S:</b> {!! nl2br(e($m->subjektif ?? '-')) !!}</div>
                                <div class="col-md-6"><b>O:</b> {!! nl2br(e($m->objektif ?? '-')) !!}</div>
                                <div class="col-md-6"><b>A:</b> {!! nl2br(e($m->asesmen ?? '-')) !!}</div>
                                <div class="col-md-6"><b>P:</b> {!! nl2br(e($m->plan ?? '-')) !!}</div>
                            </div>
                            @if ($m->diagnosa->isNotEmpty())
                                <div class="mt-1"><b>Diagnosa:</b>
                                    @foreach ($m->diagnosa as $d)<span class="badge bg-{{ $d->jenis === 'primer' ? 'primary' : 'secondary' }}">{{ $d->kode_icd }}</span> {{ $d->nm_diagnosa }} <small class="text-muted">({{ $d->kasus }})</small>{{ $loop->last ? '' : ';' }} @endforeach
                                </div>
                            @endif
                            @if ($m->tindakan->isNotEmpty())
                                <div><b>Tindakan:</b> {{ $m->tindakan->map(fn ($t) => $t->nm_tindakan . ' ×' . $fmt($t->qty))->implode(', ') }}</div>
                            @endif
                            @if ($m->resep && $m->resep->status !== 'batal')
                                <div class="mt-1"><b>Resep {{ $m->resep->no_resep }}</b> <span class="badge bg-{{ $m->resep->statusWarna() }}">{{ $m->resep->statusLabel() }}</span><br>
                                    @foreach ($m->resep->detail->whereNull('id_racikan') as $o)
                                        R/ {{ $o->nm_barang }} no {{ $fmt($o->qty) }} S {{ $o->signa }} {{ $o->aturan }}<br>
                                    @endforeach
                                    @foreach ($m->resep->racikan as $rc)
                                        R/ {{ $rc->nm_racikan }} ({{ $rc->jumlah }} {{ $rc->bentuk }}): {{ $m->resep->detail->where('id_racikan', $rc->id_racikan)->map(fn ($o) => $o->nm_barang . ' ' . $fmt($o->qty))->implode(', ') }} — S {{ $rc->signa }}<br>
                                    @endforeach
                                </div>
                            @endif
                            @if ($m->edukasi)<div><b>Edukasi:</b> {{ $m->edukasi }}</div>@endif
                            <div class="text-muted mt-1">Tindak lanjut: {{ $pulang[$m->status_pulang] ?? '-' }}
                                {{ $m->status_pulang === 'kontrol' && $m->tgl_kontrol ? ' tgl ' . \Carbon\Carbon::parse($m->tgl_kontrol)->format('d-m-Y') : '' }}
                                {{ $m->status_pulang === 'rujuk' && $m->rujuk_ke ? ' ke ' . $m->rujuk_ke : '' }}
                                @unless ($m->selesai) · <span class="text-warning">pemeriksaan belum diselesaikan</span>@endunless
                            </div>
                            @if ($m->penyalin)
                                <div class="text-muted">Disalin dari buku status oleh {{ $m->penyalin->nama_lengkap }}, {{ $m->waktu_salin->format('d-m-Y H:i') }}
                                    · @if ($m->pemverifikasi) disetujui {{ $m->pemverifikasi->nama_lengkap }}, {{ $m->waktu_verif->format('d-m-Y H:i') }} @else <span class="text-warning">belum disetujui dokter</span> @endif</div>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <div class="alert alert-light border">Belum ada kunjungan.</div>
            @endforelse
        </div>

        <div class="col-xl-4">
            <div class="card mb-3">
                <div class="card-header py-2"><h3 class="card-title mb-0">Diagnosa Tersering</h3></div>
                <div class="card-body py-2 small">
                    @forelse ($sering as $s)
                        <div><span class="badge bg-primary">{{ $s->kode_icd }}</span> {{ $s->nm }} <b>×{{ $s->jml }}</b></div>
                    @empty
                        <span class="text-muted">-</span>
                    @endforelse
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header py-2"><h3 class="card-title mb-0">Tren Tanda Vital</h3></div>
                <div class="card-body py-2">
                    <table class="table table-sm table-bordered small mb-0">
                        <thead><tr><th>Tgl</th><th>TD</th><th>Suhu</th><th>BB</th><th>IMT</th><th>SpO₂</th></tr></thead>
                        @forelse ($ttv as $t)
                            <tr><td>{{ \Carbon\Carbon::parse($t->waktu_ttv ?? $t->created_at)->format('d/m/y') }}</td><td>{{ $t->td() ?? '-' }}</td><td>{{ $t->suhu ?? '-' }}</td><td>{{ $t->bb ?? '-' }}</td><td>{{ $t->imt() ?? '-' }}</td><td>{{ $t->spo2 ?? '-' }}</td></tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">Belum ada data TTV.</td></tr>
                        @endforelse
                    </table>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header py-2"><h3 class="card-title mb-0">Surat Medis</h3></div>
                <div class="card-body py-2 small">
                    @forelse ($surat as $s)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-1 @if ($s->status === 'batal') text-muted text-decoration-line-through @endif">
                            <div><b>{{ $s->no_surat }}</b> · {{ $s->namaJenis() }}<br>{{ $s->tgl_surat->format('d-m-Y') }} · {{ $s->dokter->nm_dokter ?? '-' }}
                                @if ($s->jenis === 'sakit') · {{ $s->lama_hari }} hari @elseif ($s->jenis === 'rujukan') · {{ $s->tujuan }} @endif
                                @if ($s->id_admin_salin)<br><span class="text-muted">salinan surat kertas{{ $s->no_surat_kertas ? ' no. ' . $s->no_surat_kertas : '' }}, oleh {{ $s->penyalin->nama_lengkap ?? '-' }}</span>@endif
                            </div>
                            <div class="text-nowrap">
                                @if ($s->status === 'aktif')
                                    <a href="{{ route('inventory.rekam-medis.surat.cetak', $s->id_surat) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0">Cetak</a>
                                    @if ($admin->isPemilik() || $admin->isDokter() || ($s->id_admin_salin && $s->id_admin_salin === $admin->id_admin))
                                        <form method="POST" action="{{ route('inventory.rekam-medis.surat.batal', $s->id_surat) }}" class="d-inline" onsubmit="const a = prompt('Alasan membatalkan {{ $s->no_surat }}?'); if (!a) return false; this.alasan_batal.value = a; return true;">
                                            @csrf<input type="hidden" name="alasan_batal"><button class="btn btn-sm btn-outline-danger py-0">Batal</button>
                                        </form>
                                    @endif
                                @else
                                    <span class="badge bg-danger">Batal</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <span class="text-muted">Belum ada surat.</span>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header py-2"><h3 class="card-title mb-0">Log Akses (20 terakhir)</h3></div>
                <div class="card-body py-2 small">
                    @foreach ($log as $l)
                        <div>{{ \Carbon\Carbon::parse($l->waktu)->format('d-m-Y H:i') }} · {{ $l->nama_lengkap ?? '-' }} · {{ str_replace('_', ' ', $l->aksi) }}</div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
@if (session('cetak_surat'))
<script>window.open(@json(route('inventory.rekam-medis.surat.cetak', session('cetak_surat'))), '_blank');</script>
@endif
@endpush
