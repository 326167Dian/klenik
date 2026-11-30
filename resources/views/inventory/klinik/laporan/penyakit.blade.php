@extends($cetak ? 'inventory.klinik.laporan._cetak' : 'inventory.layouts.app')

@section('header', $top . ' Besar Penyakit')

@section('content')
    @php
        $extra = '<div class="col-md-2"><label class="form-label small mb-0">Poli</label><select name="poli" class="form-select form-select-sm"><option value="">Semua</option>'
            . $poli->map(fn ($p) => '<option value="' . $p->id_poli . '"' . ($idPoli == $p->id_poli ? ' selected' : '') . '>' . e($p->nm_poli) . '</option>')->implode('')
            . '</select></div><div class="col-md-1"><label class="form-label small mb-0">Top</label><input type="number" name="top" min="5" max="100" value="' . $top . '" class="form-control form-control-sm"></div>'
            . '<div class="col-md-2 small"><input type="hidden" name="primer" value="0"><label><input type="checkbox" name="primer" value="1"' . ($hanyaPrimer ? ' checked' : '') . '> Diagnosa primer saja</label><br>'
            . '<input type="hidden" name="baru" value="0"><label><input type="checkbox" name="baru" value="1"' . ($hanyaBaru ? ' checked' : '') . '> Kasus baru saja</label></div>';
    @endphp
    @unless ($cetak) @include('inventory.klinik.laporan._filter', ['extra' => $extra]) @endunless

    <div class="card"><div class="card-body">
        <div class="small text-muted mb-2">
            {{ $hanyaPrimer ? 'Diagnosa primer' : 'Semua diagnosa (primer + sekunder)' }}{{ $hanyaBaru ? ', kasus baru' : '' }} · total {{ $totalDiag }} diagnosa tercatat.
        </div>
        <table class="table table-sm table-bordered align-middle">
            <thead><tr><th>No</th><th>Kode ICD-10</th><th>Diagnosa</th><th class="text-end">Jumlah</th><th class="text-end">%</th><th class="text-end">Baru</th><th class="text-end">Lama</th><th class="text-end">L</th><th class="text-end">P</th></tr></thead>
            <tbody>
                @forelse ($data as $r)
                    <tr>
                        <td>{{ $loop->iteration }}</td><td><b>{{ $r->kode_icd }}</b></td><td>{{ $r->nm_diagnosa }}</td>
                        <td class="text-end">{{ $r->jml }}</td><td class="text-end">{{ $totalDiag ? number_format($r->jml * 100 / $totalDiag, 1, ',', '.') : 0 }}</td>
                        <td class="text-end">{{ $r->baru }}</td><td class="text-end">{{ $r->lama }}</td><td class="text-end">{{ $r->l }}</td><td class="text-end">{{ $r->p }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted">Belum ada diagnosa pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
@endsection
