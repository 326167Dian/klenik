<?php

namespace App\Console\Commands;

use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class TenantMigrate extends Command
{
    protected $signature = 'tenant:migrate {klinik? : Kunci klinik di config/tenants.php. Kosongkan untuk semua klinik}';

    protected $description = 'Jalankan migration ke database satu atau semua klinik';

    public function handle(): int
    {
        $klinik = $this->argument('klinik');
        if ($klinik && ! isset(Tenant::daftar()[$klinik])) {
            $this->error("Klinik [{$klinik}] tidak ada di config/tenants.php.");

            return self::FAILURE;
        }

        foreach ($klinik ? [$klinik] : array_keys(Tenant::daftar()) as $kunci) {
            try {
                Tenant::aktifkan($kunci);
                $this->line("<info>[{$kunci}]</info> database " . DB::getDatabaseName());
                $this->muatSkemaAwal();
                if (Artisan::call('migrate', ['--force' => true], $this->getOutput()) !== self::SUCCESS) {
                    return self::FAILURE;
                }
            } catch (Throwable $e) {
                // Berhenti di sini: klinik berikutnya jangan ikut diubah sebelum masalahnya jelas.
                $this->error("[{$kunci}] " . $e->getMessage());

                return self::FAILURE;
            }
        }

        $this->info('Selesai.');

        return self::SUCCESS;
    }

    /**
     * Database yang benar-benar kosong diisi dari database/schema/mysql-schema.sql lewat PDO.
     * Cara bawaan Laravel memanggil program "mysql" (proc_open), yang dimatikan di shared hosting.
     */
    private function muatSkemaAwal(): void
    {
        $file = database_path('schema/mysql-schema.sql');
        if (Schema::getTableListing(DB::getDatabaseName()) !== [] || ! is_file($file)) {
            return;
        }

        $this->line('  Database kosong, memuat skema awal...');
        foreach ($this->pecah(file_get_contents($file)) as $sql) {
            // DEFINER dari komputer lokal tidak bisa dipakai user database hosting.
            $sql = preg_replace('/\/\*!50017\s+DEFINER\s*=\s*\S+?\s*\*\/\s*/i', '', $sql);
            $sql = preg_replace('/\bDEFINER\s*=\s*`[^`]*`@`[^`]*`\s*/i', '', $sql);
            DB::unprepared($sql);
        }
    }

    /** @return list<string> Satu perintah SQL per isi; "DELIMITER" hanya dipahami program mysql, jadi ditangani di sini. */
    private function pecah(string $sql): array
    {
        $batas = ';';
        $hasil = [];
        $isi = '';
        foreach (preg_split('/\r?\n/', $sql) as $baris) {
            if (preg_match('/^DELIMITER\s+(\S+)/i', trim($baris), $m)) {
                $batas = $m[1];

                continue;
            }
            $isi .= $baris . "\n";
            $rapi = rtrim($isi);
            if ($rapi !== '' && str_ends_with($rapi, $batas)) {
                $perintah = trim(substr($rapi, 0, -strlen($batas)));
                if ($perintah !== '') {
                    $hasil[] = $perintah;
                }
                $isi = '';
            }
        }
        if (trim($isi) !== '') {
            $hasil[] = trim($isi);
        }

        return $hasil;
    }
}
