<?php

namespace App\Console\Commands;

use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

class TenantJalankan extends Command
{
    protected $signature = 'tenant:jalankan
                            {perintah : Perintah artisan, mis. "stok:sinkronisasi"}
                            {--klinik= : Kunci klinik di config/tenants.php. Kosongkan untuk semua klinik}';

    protected $description = 'Jalankan satu perintah artisan untuk satu atau semua klinik';

    /** Perintah yang menghapus data tidak boleh dijalankan lewat sini. */
    private const DILARANG = ['migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback', 'db:wipe'];

    public function handle(): int
    {
        $perintah = trim($this->argument('perintah'));
        if (in_array(strtok($perintah, ' '), self::DILARANG, true)) {
            $this->error("Perintah {$perintah} menghapus data dan tidak diizinkan di sini.");

            return self::FAILURE;
        }

        $klinik = $this->option('klinik');
        if ($klinik && ! isset(Tenant::daftar()[$klinik])) {
            $this->error("Klinik [{$klinik}] tidak ada di config/tenants.php.");

            return self::FAILURE;
        }

        $gagal = 0;
        foreach ($klinik ? [$klinik] : array_keys(Tenant::daftar()) as $kunci) {
            $this->line("<info>[{$kunci}]</info> {$perintah}");
            try {
                Tenant::aktifkan($kunci);
                if (Artisan::call($perintah, [], $this->getOutput()) !== self::SUCCESS) {
                    $gagal++;
                }
            } catch (Throwable $e) {
                // Kegagalan satu klinik tidak boleh menghentikan klinik lain.
                $gagal++;
                $this->error("[{$kunci}] " . $e->getMessage());
                Log::error("tenant:jalankan {$perintah} gagal untuk {$kunci}: " . $e->getMessage());
            }
        }

        return $gagal ? self::FAILURE : self::SUCCESS;
    }
}
