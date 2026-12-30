@extends('inventory.layouts.app')

@section('header', \App\Models\SuratMedis::JENIS[$jenis][0])

@section('content')
    @php $p = $k->pasien; $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp
    <div class="mb-3"><a href="{{ route('inventory.rekam-medis.show', $p->id_pasien) }}" class="btn btn-sm btn-secondary">&laquo; Rekam medis</a></div>
    @if ($errors->any())<div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    @if ($salinan)<div class="alert alert-info">Anda menyalin <b>surat kertas yang sudah dibuat dan ditandatangani dokter</b>. Isi persis seperti di surat itu. Bila suratnya belum ada, minta dokter membuatnya dulu.</div>@endif
    <div class="card">
        <div class="card-body">
            <div class="small mb-3">
                <b>{{ $p->nm_pasien }}</b> · RM {{ $p->no_rm }} · {{ $p->umur() }} · Kunjungan {{ $k->tgl_kunjungan->format('d-m-Y') }} ({{ $k->no_kunjungan }}) · Dokter: <b>{{ $dokter->nm_dokter }}</b><br>
                Diagnosa: {{ $pem->diagnosa->map(fn ($d) => $d->kode_icd . ' ' . $d->nm_diagnosa)->implode('; ') ?: '-' }}
            </div>
            <form method="POST" action="{{ route('inventory.rekam-medis.surat.store', $k->id_kunjungan) }}" class="row g-2">
                @csrf
                <input type="hidden" name="jenis" value="{{ $jenis }}">
                @if ($salinan)
                    <div class="col-md-3"><label class="form-label small mb-0">Tanggal di surat kertas</label><input type="date" name="tgl_surat" max="{{ now()->toDateString() }}" value="{{ old('tgl_surat', $k->tgl_kunjungan->toDateString()) }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small mb-0">Nomor surat kertas (bila ada)</label><input name="no_surat_kertas" maxlength="50" value="{{ old('no_surat_kertas') }}" class="form-control form-control-sm"></div>
                    <div class="w-100"></div>
                @endif
                @if ($jenis === 'sakit')
                    <div class="col-md-3"><label class="form-label small mb-0">Istirahat mulai</label><input type="date" name="tgl_mulai" value="{{ old('tgl_mulai', $k->tgl_kunjungan->toDateString()) }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small mb-0">Lama (hari)</label><input type="number" name="lama_hari" min="1" max="30" value="{{ old('lama_hari', 1) }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-7 d-flex align-items-end"><label class="small"><input type="hidden" name="tampil_diagnosa" value="0"><input type="checkbox" name="tampil_diagnosa" value="1" @checked(old('tampil_diagnosa'))> Cantumkan diagnosa di surat (hanya atas persetujuan pasien)</label></div>
                @elseif ($jenis === 'sehat')
                    <div class="col-md-6"><label class="form-label small mb-0">Keperluan</label><input name="keperluan" value="{{ old('keperluan') }}" class="form-control form-control-sm" placeholder="mis. melamar pekerjaan, sekolah" required></div>
                    <div class="col-12 small text-muted">Tanda vital & BB/TB diambil dari pemeriksaan kunjungan ini: TD {{ $pem->td() ?? '-' }}, BB {{ $pem->bb ?? '-' }} kg, TB {{ $pem->tb ?? '-' }} cm.</div>
                @else
                    <div class="col-md-5"><label class="form-label small mb-0">Faskes tujuan</label><input name="tujuan" value="{{ old('tujuan', $pem->rujuk_ke) }}" class="form-control form-control-sm" placeholder="mis. RSUD Kota Bekasi" required></div>
                    <div class="col-md-4"><label class="form-label small mb-0">Poli / spesialis tujuan</label><input name="poli_tujuan" value="{{ old('poli_tujuan') }}" class="form-control form-control-sm" placeholder="mis. Penyakit Dalam"></div>
                    <div class="col-12"><label class="form-label small mb-0">Alasan rujukan</label><textarea name="alasan_rujuk" rows="2" class="form-control form-control-sm" required>{{ old('alasan_rujuk') }}</textarea></div>
                    <div class="col-12 small text-muted">Anamnesa, pemeriksaan, diagnosa dan terapi yang sudah diberikan otomatis diambil dari pemeriksaan kunjungan ini.</div>
                @endif
                <div class="col-12"><label class="form-label small mb-0">Catatan (opsional)</label><textarea name="catatan" rows="2" class="form-control form-control-sm">{{ old('catatan') }}</textarea></div>
                <div class="col-12"><button class="btn btn-primary">{{ $salinan ? 'Simpan Salinan' : 'Simpan & Cetak' }}</button></div>
            </form>
        </div>
    </div>
@endsection
