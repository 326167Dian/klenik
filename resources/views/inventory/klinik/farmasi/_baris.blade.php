@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $stok = (float) ($stokDepo[$d->kd_barang] ?? 0);
    $b = $barang[$d->kd_barang] ?? null;
    $alergiCocok = false;
    if ($r->pasien->alergi && $b) {
        foreach (preg_split('/[,;\/]/', mb_strtolower($r->pasien->alergi)) as $tok) {
            $tok = trim($tok);
            if (mb_strlen($tok) >= 3 && str_contains(mb_strtolower($d->nm_barang . ' ' . strip_tags((string) $b->zataktif)), $tok)) {
                $alergiCocok = true;
            }
        }
    }
@endphp
<tr class="{{ $alergiCocok ? 'table-danger' : '' }}">
    <td>
        {{ $d->id_racikan ? '— ' : '' }}<b>{{ $d->nm_barang }}</b>
        @php $zat = $b ? trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags((string) $b->zataktif), ENT_QUOTES | ENT_HTML5, 'UTF-8')))) : ''; @endphp
        @if ($zat !== '')<br><small class="text-muted">{{ $zat }}</small>@endif
        @if ($alergiCocok)<br><span class="badge bg-danger">COCOK DENGAN ALERGI PASIEN</span>@endif
        @if ($d->catatan)<br><small class="text-warning">{{ $d->catatan }}</small>@endif
    </td>
    <td class="text-end text-nowrap">{{ $fmt($d->qty) }} {{ $d->satuan }}</td>
    @if (in_array($r->status, ['dikirim', 'ditelaah']))
        <td class="text-end {{ $stok < $d->qty ? 'text-danger fw-bold' : 'text-success' }}">{{ $fmt($stok) }}</td>
    @endif
    <td>
        @if ($r->status === 'ditelaah')
            <input type="number" step="any" min="0" name="qty_siap[{{ $d->id_resep_detail }}]" value="{{ old('qty_siap.' . $d->id_resep_detail, min($d->qty, max($stok, 0))) }}"
                class="form-control form-control-sm text-end">
            <input type="text" name="catatan[{{ $d->id_resep_detail }}]" maxlength="255" class="form-control form-control-sm mt-1" placeholder="catatan (opsional)">
        @else
            {{ $d->qty_siap !== null ? $fmt($d->qty_siap) : '-' }}
        @endif
    </td>
    <td class="small">{{ $signa }}</td>
    <td class="text-end">{{ number_format($d->harga, 0, ',', '.') }}</td>
    <td class="small text-nowrap">
        @forelse ($d->batch as $bt)
            <div>{{ $bt->no_batch }} / {{ $bt->exp_date ? $bt->exp_date->format('d-m-Y') : '-' }} : <b>{{ $fmt($bt->qty) }}</b></div>
        @empty
            -
        @endforelse
    </td>
</tr>
