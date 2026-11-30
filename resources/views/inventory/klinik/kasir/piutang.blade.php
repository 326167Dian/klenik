@extends('inventory.layouts.app')

@section('header', 'Piutang Penjamin')

@section('content')
    @php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); @endphp
    <div class="mb-3"><a href="{{ route('inventory.kasir-klinik.index') }}" class="btn btn-sm btn-secondary">&laquo; Kasir Klinik</a></div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach ($penjamin as $p)
            <span class="badge bg-warning text-dark fs-6">{{ $p->nm_penjamin }}: {{ $rekap[$p->id_penjamin]->jml ?? 0 }} tagihan · {{ $rp($rekap[$p->id_penjamin]->nilai ?? 0) }}</span>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-0">Penjamin</label>
                    <select name="penjamin" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach ($penjamin as $p)<option value="{{ $p->id_penjamin }}" @selected($idPenjamin == $p->id_penjamin)>{{ $p->nm_penjamin }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-0">Status klaim</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="belum" @selected($status === 'belum')>Belum dibayar penjamin</option>
                        <option value="lunas" @selected($status === 'lunas')>Sudah lunas</option>
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-sm btn-secondary">Tampilkan</button></div>
            </form>

            <form method="POST" action="{{ route('inventory.kasir-klinik.klaim-lunas') }}" onsubmit="return confirm('Tandai klaim terpilih sudah dibayar penjamin? Nilainya akan dicatat ke Jurnal Kas.')">
                @csrf
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead>
                            <tr>
                                @if ($status === 'belum')<th><input type="checkbox" onclick="document.querySelectorAll('.pilih').forEach(c => c.checked = this.checked)"></th>@endif
                                <th>No Tagihan</th><th>Tgl Layanan</th><th>Pasien</th><th>Penjamin</th><th class="text-end">Total</th><th class="text-end">Klaim</th>
                                @if ($status === 'lunas')<th>Tgl Lunas</th><th>Ket</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data as $t)
                                <tr>
                                    @if ($status === 'belum')<td><input type="checkbox" name="id[]" value="{{ $t->id_tagihan }}" class="pilih"></td>@endif
                                    <td><a href="{{ route('inventory.kasir-klinik.show', $t->id_kunjungan) }}">{{ $t->no_tagihan }}</a></td>
                                    <td>{{ $t->tgl_bayar->format('d-m-Y') }}</td>
                                    <td>{{ $t->pasien->nm_pasien ?? '-' }}<br><small class="text-muted">{{ $t->kunjungan->no_kartu ?? '' }}</small></td>
                                    <td>{{ $t->penjamin->nm_penjamin ?? '-' }}</td>
                                    <td class="text-end">{{ $rp($t->total) }}</td>
                                    <td class="text-end"><b>{{ $rp($t->ditanggung) }}</b></td>
                                    @if ($status === 'lunas')<td>{{ $t->tgl_klaim_lunas?->format('d-m-Y') }}</td><td class="small">{{ $t->ket_klaim }}</td>@endif
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted">Tidak ada data.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot><tr><th colspan="{{ $status === 'belum' ? 6 : 5 }}" class="text-end">Jumlah</th><th class="text-end">{{ $rp($data->sum('ditanggung')) }}</th>@if ($status === 'lunas')<th colspan="2"></th>@endif</tr></tfoot>
                    </table>
                </div>
                @if ($status === 'belum' && $data->isNotEmpty())
                    <div class="row g-2">
                        <div class="col-md-6"><input name="ket_klaim" class="form-control form-control-sm" placeholder="Keterangan (mis. no. bukti transfer / periode klaim)"></div>
                        <div class="col-md-3"><button class="btn btn-sm btn-success">Tandai Klaim Lunas</button></div>
                    </div>
                @endif
            </form>
        </div>
    </div>
@endsection
