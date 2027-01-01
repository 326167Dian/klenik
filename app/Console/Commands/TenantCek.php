<?php

namespace App\Console\Commands;

use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class TenantCek extends Command
{
    protected $signature = 'tenant:cek';

    protected $description = 'Periksa pengaturan semua klinik: domain, database, dan jumlah pasien';

    public function handle(): int
    {
        $baris = [];
        $masalah = [];
        $host = $db = [];

        foreach (Tenant::daftar() as $kunci => $t) {
            $isi = '-';
            try {
                Tenant::aktifkan($kunci);
                $isi = Schema::hasTable('pasien') ? DB::table('pasien')->count() . ' pasien' : 'belum di-migrate';
            } catch (Throwable $e) {
                $masalah[] = "[{$kunci}] " . $e->getMessage();
            }
            foreach ($t['hosts'] as $h) {
                $host[$h][] = $kunci;
                if ($h !== strtolower($h) || preg_match('~[/:\s]~', $h)) {
                    $masalah[] = "[{$kunci}] Domain \"{$h}\" harus huruf kecil, tanpa https://, port, garis miring, atau spasi.";
                }
            }
            if (filled($t['database'])) {
                $db[$t['database']][] = $kunci;
            }
            $baris[] = [$kunci, $t['nama'], implode("\n", $t['hosts']), $t['database'] ?: '(kosong)', $isi];
        }

        foreach (['Domain' => $host, 'Database' => $db] as $jenis => $daftar) {
            foreach ($daftar as $nilai => $pemakai) {
                if (count($pemakai) > 1) {
                    $masalah[] = "{$jenis} \"{$nilai}\" dipakai lebih dari satu klinik: " . implode(', ', $pemakai) . '. Datanya akan tercampur.';
                }
            }
        }

        $this->table(['Kunci', 'Nama', 'Domain', 'Database', 'Isi'], $baris);
        foreach ($masalah as $m) {
            $this->error($m);
        }
        if (! $masalah) {
            $this->info('Semua klinik siap.');
        }

        return $masalah ? self::FAILURE : self::SUCCESS;
    }
}
