{{-- Tindakan & resep yang disalin kasir (hanya dilihat). $pem --}}
@php $fmtIsi = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp
<div><b>Tindakan:</b> {{ $pem->tindakan->map(fn ($t) => $t->nm_tindakan . ' ×' . $fmtIsi($t->qty))->implode(', ') ?: '-' }}</div>
<div><b>Resep:</b>
    @if ($pem->resep && ! in_array($pem->resep->status, ['batal', 'draft'], true))
        {{ $pem->resep->detail->whereNull('id_racikan')->map(fn ($o) => $o->nm_barang . ' no ' . $fmtIsi($o->qty) . ' (' . $o->signa . ')')
            ->concat($pem->resep->racikan->map(fn ($r) => $r->nm_racikan . ' ' . $r->jumlah . ' ' . $r->bentuk . ' (' . $r->signa . ')'))->implode('; ') }}
    @else - @endif
</div>
