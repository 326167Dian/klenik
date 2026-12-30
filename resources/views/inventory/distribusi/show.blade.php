@extends('inventory.layouts.app')

@section('header', 'Distribusi ' . $d->no_distribusi)

@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $bisaProses = $d->status === 'diajukan' && $admin->isApoteker();
@endphp

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">
                {{ $d->no_distribusi }}
                <span class="badge bg-{{ $d->statusWarna() }} ms-2">{{ $d->statusLabel() }}</span>
            </h3>
            <div>
                <a href="{{ route('inventory.distribusi.cetak', $d->id_distribusi) }}" target="_blank" class="btn btn-sm btn-secondary">
                    <i class="feather icon-printer"></i> Cetak
                </a>
                <a href="{{ route('inventory.distribusi.index') }}" class="btn btn-sm btn-light">Kembali</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td style="width: 140px">Tanggal</td><td>: {{ $d->tgl_distribusi->format('d-m-Y') }}</td></tr>
                        <tr><td>Dari</td><td>: <b>{{ $d->asal->kd_lokasi }}</b> {{ $d->asal->nm_lokasi }}</td></tr>
                        <tr><td>Ke</td><td>: <b>{{ $d->tujuan->kd_lokasi }}</b> {{ $d->tujuan->nm_lokasi }}</td></tr>
                        <tr><td>Catatan</td><td>: {{ $d->catatan ?: '-' }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td style="width: 140px">Diminta oleh</td><td>: {{ $d->pembuat->nama_lengkap ?? '-' }} ({{ $d->created_at?->format('d-m-Y H:i') }})</td></tr>
                        @if ($d->tgl_kirim)
                            <tr><td>Dikirim oleh</td><td>: {{ $d->pengirim->nama_lengkap ?? '-' }} ({{ $d->tgl_kirim->format('d-m-Y H:i') }})</td></tr>
                        @endif
                        @if ($d->tgl_terima)
                            <tr><td>Diterima oleh</td><td>: <b>{{ $d->nm_penerima ?: '-' }}</b> ({{ $d->tgl_terima->format('d-m-Y H:i') }})</td></tr>
                            <tr><td>Dikonfirmasi oleh</td><td>: {{ $d->penerima->nama_lengkap ?? '-' }}</td></tr>
                        @endif
                        @if ($d->status === 'ditolak')
                            <tr><td>Ditolak oleh</td><td>: {{ $d->penolak->nama_lengkap ?? '-' }} ({{ $d->tgl_tolak?->format('d-m-Y H:i') }})</td></tr>
                            <tr><td>Alasan</td><td class="text-danger">: {{ $d->alasan_tolak }}</td></tr>
                        @endif
                    </table>
                </div>
            </div>

            @if ($d->status === 'diajukan' && ! $admin->isApoteker())
                <div class="alert alert-info py-2">
                    <i class="feather icon-info"></i> Permintaan ini menunggu diproses oleh <b>apoteker</b>.
                </div>
            @endif

            <form action="{{ route('inventory.distribusi.kirim', $d->id_distribusi) }}" method="POST" id="form-kirim"
                onsubmit="return confirm('Proses kirim? Stok akan langsung dipindahkan dari {{ $d->asal->nm_lokasi }} ke {{ $d->tujuan->nm_lokasi }} (batch otomatis FEFO).')">
                @csrf
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 40px">No</th>
                                <th>Barang</th>
                                <th class="text-end">Diminta</th>
                                @if ($d->status === 'diajukan')
                                    <th class="text-end">Stok di Asal</th>
                                @endif
                                <th class="text-end" style="width: 150px">Dikirim</th>
                                <th>Satuan</th>
                                <th>Batch / ED</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($d->detail as $i => $det)
                                @php
                                    $saldo = $saldoAsal[$det->kd_barang] ?? 0;
                                    $usul = max(0, min($det->qty_minta, $saldo));
                                @endphp
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $det->nm_barang }}<br><small class="text-muted">{{ $det->kd_barang }}</small></td>
                                    <td class="text-end">{{ $fmt($det->qty_minta) }}</td>
                                    @if ($d->status === 'diajukan')
                                        <td class="text-end {{ $saldo < $det->qty_minta ? 'text-danger fw-bold' : '' }}">{{ $fmt($saldo) }}</td>
                                    @endif
                                    <td class="text-end">
                                        @if ($bisaProses)
                                            <input type="number" step="any" min="0" max="{{ max($saldo, 0) }}"
                                                name="qty_kirim[{{ $det->id_distribusi_detail }}]"
                                                value="{{ old('qty_kirim.' . $det->id_distribusi_detail, $usul) }}"
                                                class="form-control form-control-sm text-end">
                                        @else
                                            {{ in_array($d->status, ['dikirim', 'diterima']) ? $fmt($det->qty_kirim) : '-' }}
                                        @endif
                                    </td>
                                    <td>{{ $det->satuan }}</td>
                                    <td>
                                        @if ($bisaProses)
                                            @php $batchList = $batchAsal[$det->kd_barang] ?? collect(); @endphp
                                            <input type="hidden" name="batch_pilihan[{{ $det->id_distribusi_detail }}]"
                                                id="batch-input-{{ $det->id_distribusi_detail }}" value="{{ old('batch_pilihan.' . $det->id_distribusi_detail, '') }}">
                                            <div class="small mb-1" id="batch-label-{{ $det->id_distribusi_detail }}">Otomatis (FEFO)</div>
                                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                                data-bs-toggle="modal" data-bs-target="#modal-batch-{{ $det->id_distribusi_detail }}">
                                                Pilih Batch
                                            </button>

                                            <div class="modal fade" id="modal-batch-{{ $det->id_distribusi_detail }}" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Pilih Batch — {{ $det->nm_barang }}</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="form-check mb-2">
                                                                <input class="form-check-input" type="radio"
                                                                    name="radio_batch_{{ $det->id_distribusi_detail }}"
                                                                    id="batch-auto-{{ $det->id_distribusi_detail }}" value="" checked>
                                                                <label class="form-check-label" for="batch-auto-{{ $det->id_distribusi_detail }}">
                                                                    <b>Otomatis</b> — ED paling dekat yang dikirim (FEFO)
                                                                </label>
                                                            </div>
                                                            @forelse ($batchList as $b)
                                                                <div class="form-check mb-2">
                                                                    <input class="form-check-input" type="radio"
                                                                        name="radio_batch_{{ $det->id_distribusi_detail }}"
                                                                        id="batch-{{ $det->id_distribusi_detail }}-{{ $loop->index }}"
                                                                        value="{{ $b->no_batch }}">
                                                                    <label class="form-check-label" for="batch-{{ $det->id_distribusi_detail }}-{{ $loop->index }}">
                                                                        {{ $b->no_batch }} — ED {{ $b->exp_date ? \Illuminate\Support\Carbon::parse($b->exp_date)->format('d-m-Y') : '-' }}
                                                                        <span class="text-muted">(stok {{ $fmt($b->qty) }})</span>
                                                                    </label>
                                                                </div>
                                                            @empty
                                                                <p class="text-muted small mb-0">Tidak ada rincian batch untuk barang ini di lokasi asal.</p>
                                                            @endforelse
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                            <button type="button" class="btn btn-primary btn-terapkan-batch"
                                                                data-idx="{{ $det->id_distribusi_detail }}" data-bs-dismiss="modal">Terapkan</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @else
                                            @forelse ($det->batch as $b)
                                                <div class="small text-nowrap">
                                                    {{ $b->no_batch }} / {{ $b->exp_date ? $b->exp_date->format('d-m-Y') : '-' }}
                                                    : <b>{{ $fmt($b->qty) }}</b>
                                                </div>
                                            @empty
                                                <span class="text-muted small">-</span>
                                            @endforelse
                                        @endif
                                    </td>
                                    <td>{{ $det->keterangan }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($bisaProses)
                    <small class="text-muted d-block mb-2">
                        Qty kirim otomatis diisi sebesar permintaan atau stok yang tersedia (mana yang lebih kecil).
                        Isi 0 untuk barang yang tidak dikirim. Batch dipilih otomatis berdasarkan ED terdekat (FEFO)
                        kecuali dipilih manual lewat tombol "Pilih Batch".
                    </small>
                @endif
            </form>

            <div class="d-flex gap-2 flex-wrap">
                @if ($bisaProses)
                    <button type="submit" form="form-kirim" class="btn btn-success">
                        <i class="feather icon-send"></i> Proses Kirim
                    </button>
                    <button type="button" class="btn btn-danger" data-bs-toggle="collapse" data-bs-target="#box-tolak">
                        <i class="feather icon-x"></i> Tolak
                    </button>
                @endif

                @if ($d->status === 'diajukan' && ((int) $admin->id_admin === (int) $d->id_admin_buat || $admin->isPemilik()))
                    <form action="{{ route('inventory.distribusi.batal', $d->id_distribusi) }}" method="POST"
                        onsubmit="return confirm('Batalkan permintaan ini?')">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary">Batalkan Permintaan</button>
                    </form>
                @endif

                @if ($d->status === 'dikirim')
                    <form action="{{ route('inventory.distribusi.terima', $d->id_distribusi) }}" method="POST"
                        class="d-flex flex-wrap align-items-end gap-2"
                        onsubmit="return confirm('Konfirmasi barang sudah diterima di {{ $d->tujuan->nm_lokasi }}?')">
                        @csrf
                        <div>
                            <label class="small mb-1">Nama penerima di {{ $d->tujuan->nm_lokasi }}</label>
                            <input type="text" name="nm_penerima" required maxlength="100"
                                class="form-control form-control-sm @error('nm_penerima') is-invalid @enderror"
                                value="{{ old('nm_penerima') }}" placeholder="Nama yang menerima barang" style="min-width: 220px">
                            @error('nm_penerima') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="feather icon-check"></i> Konfirmasi Diterima
                        </button>
                    </form>
                @endif
            </div>

            @if ($bisaProses)
                <div class="collapse mt-3" id="box-tolak">
                    <form action="{{ route('inventory.distribusi.tolak', $d->id_distribusi) }}" method="POST" class="row g-2"
                        onsubmit="return confirm('Tolak permintaan ini?')">
                        @csrf
                        <div class="col-md-8">
                            <input type="text" name="alasan_tolak" required maxlength="255" class="form-control"
                                placeholder="Alasan penolakan">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection

@if ($bisaProses)
    @push('scripts')
    <script>
        document.querySelectorAll('.btn-terapkan-batch').forEach(btn => {
            btn.addEventListener('click', () => {
                const idx = btn.dataset.idx;
                const checked = document.querySelector(`input[name="radio_batch_${idx}"]:checked`);
                const label = document.getElementById(`batch-label-${idx}`);
                const input = document.getElementById(`batch-input-${idx}`);
                if (! checked || checked.value === '') {
                    input.value = '';
                    label.textContent = 'Otomatis (FEFO)';
                } else {
                    input.value = checked.value;
                    label.innerHTML = checked.closest('.form-check').querySelector('label').innerHTML;
                }
            });
        });
    </script>
    @endpush
@endif
