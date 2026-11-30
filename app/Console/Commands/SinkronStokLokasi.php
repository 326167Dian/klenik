<?php

namespace App\Console\Commands;

use App\Services\StokLokasiService;
use Illuminate\Console\Command;

/**
 * Rapikan selisih barang.stok_barang (diubah modul pembelian & kasir lama)
 * ke stok_lokasi: plus -> lokasi default masuk, minus -> lokasi default keluar.
 */
class SinkronStokLokasi extends Command
{
    protected $signature = 'stok:sinkron-lokasi';

    protected $description = 'Sinkronkan selisih stok barang ke stok per lokasi (default masuk/keluar)';

    public function handle(StokLokasiService $service): int
    {
        $hasil = $service->sinkronDefault();

        $this->info(sprintf(
            'Sinkron stok lokasi: %d item diperiksa, %d ditambah, %d dikurangi.',
            $hasil['diperiksa'],
            $hasil['ditambah'],
            $hasil['dikurangi']
        ));

        return self::SUCCESS;
    }
}
