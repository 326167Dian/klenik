{{-- Mode penyalinan: perawat menandai pasien selesai diperiksa. $k = kunjungan --}}
@if (in_array($k->status, ['dipanggil', 'diperiksa'], true))
    <form action="{{ route('inventory.antrean.selesai', $k->id_kunjungan) }}" method="POST" class="d-inline"
        onsubmit="return confirm('{{ $k->kodeAntrian() }} selesai diperiksa dan diarahkan ke kasir?')">
        @csrf
        <button name="berikutnya" value="1" class="btn btn-success btn-sm">Selesai &amp; Panggil Berikutnya</button>
        <button class="btn btn-outline-success btn-sm">Selesai Saja</button>
    </form>
@elseif ($k->menungguInputKasir())
    <form action="{{ route('inventory.antrean.batal-selesai', $k->id_kunjungan) }}" method="POST" class="d-inline"
        onsubmit="return confirm('Kembalikan {{ $k->kodeAntrian() }} ke status diperiksa?')">
        @csrf
        <button class="btn btn-outline-secondary btn-sm">Batalkan Selesai</button>
    </form>
@endif
