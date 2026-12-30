@extends('inventory.layouts.app')

@section('header', 'Persetujuan Salinan Rekam Medis')

@section('content')
    <div class="mb-3"><a href="{{ route('inventory.pemeriksaan.salinan') }}" class="btn btn-sm btn-secondary">&laquo; Daftar</a></div>
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('inventory.pemeriksaan.setujui') }}">
        @csrf
        <div class="card"><div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div><b>{{ $d->nm_dokter }}</b><br><small class="text-muted">Cocokkan dengan buku status. Centang yang sudah benar. Yang keliru biarkan dan minta perawat memperbaikinya.</small></div>
            @if ($data->isNotEmpty())<button class="btn btn-success">Setujui yang dicentang</button>@endif
        </div></div>

        @forelse ($data as $m)
            <div class="card mt-3"><div class="card-body small">
                <div class="d-flex justify-content-between flex-wrap gap-2 mb-1">
                    <label class="fs-6"><input type="checkbox" name="id[]" value="{{ $m->id_pemeriksaan }}"> <b>{{ $m->kunjungan->pasien->nm_pasien }}</b>
                        <span class="text-muted">RM {{ $m->kunjungan->pasien->no_rm }} · {{ $m->kunjungan->tgl_kunjungan->format('d-m-Y') }}</span></label>
                    <span class="text-muted">disalin {{ $m->penyalin->nama_lengkap ?? '-' }}, {{ $m->waktu_salin->format('d-m H:i') }} · <a href="{{ route('inventory.pemeriksaan.salin', $m->id_kunjungan) }}">perbaiki</a></span>
                </div>
                <input type="hidden" name="waktu[{{ $m->id_pemeriksaan }}]" value="{{ $m->waktu_salin->format('Y-m-d H:i:s') }}">
                <div>TD {{ $m->td() ?? '-' }} · Nadi {{ $m->nadi ?? '-' }} · RR {{ $m->rr ?? '-' }} · Suhu {{ $m->suhu ?? '-' }} · SpO₂ {{ $m->spo2 ?? '-' }} · BB {{ $m->bb ?? '-' }} · TB {{ $m->tb ?? '-' }}</div>
                <div class="row">
                    @foreach (['S' => 'subjektif', 'O' => 'objektif', 'A' => 'asesmen', 'P' => 'plan'] as $h => $f)<div class="col-md-6"><b>{{ $h }}:</b> {!! nl2br(e($m->$f ?? '-')) !!}</div>@endforeach
                </div>
                <div><b>Diagnosa:</b> {{ $m->diagnosa->map(fn ($x) => $x->kode_icd . ' ' . $x->nm_diagnosa . ' (' . $x->jenis . ')')->implode('; ') ?: '-' }}</div>
                @include('inventory.klinik.salinan._isi', ['pem' => $m])
                <div><b>Tindak lanjut:</b> {{ \App\Models\Pemeriksaan::STATUS_PULANG[$m->status_pulang] ?? '-' }}{{ $m->tgl_kontrol ? ' tgl ' . $m->tgl_kontrol->format('d-m-Y') : '' }}{{ $m->rujuk_ke ? ' ke ' . $m->rujuk_ke : '' }}</div>
            </div></div>
        @empty
            <div class="alert alert-light border mt-3">Tidak ada salinan yang menunggu persetujuan.</div>
        @endforelse
    </form>
@endsection
