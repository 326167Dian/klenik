<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Klinik yang sedang aktif. Daftarnya di config/tenants.php.
 *
 * aktifkan() mengarahkan database, sesi, cache, dan berkas unggahan ke klinik itu, sehingga
 * controller & model tidak perlu tahu bahwa aplikasinya dipakai banyak klinik.
 */
final class Tenant
{
    public static function kunci(): ?string
    {
        return app()->bound('tenant.kunci') ? app('tenant.kunci') : null;
    }

    public static function aktif(): array
    {
        return self::daftar()[self::kunci()] ?? throw new RuntimeException('Belum ada klinik yang aktif.');
    }

    public static function daftar(): array
    {
        return config('tenants', []);
    }

    public static function kunciDariHost(string $host): ?string
    {
        $host = strtolower($host);
        foreach (self::daftar() as $kunci => $t) {
            if (in_array($host, $t['hosts'], true)) {
                return $kunci;
            }
        }

        return null;
    }

    public static function aktifkan(string $kunci): void
    {
        if (self::kunci() === $kunci) {
            return;
        }

        $t = self::daftar()[$kunci] ?? throw new RuntimeException("Klinik [{$kunci}] tidak ada di config/tenants.php.");
        // Jangan pernah jatuh ke database lain bila .env belum lengkap.
        if (blank($t['database'] ?? null)) {
            throw new RuntimeException('Database klinik ' . $t['nama'] . ' belum diisi di .env (TENANT_' . strtoupper($kunci) . '_DATABASE).');
        }

        // Selalu mulai dari pengaturan awal, supaya milik klinik sebelumnya tidak terbawa (perintah artisan berurutan).
        if (! app()->bound('tenant.awal')) {
            app()->instance('tenant.awal', config()->all());
        }
        $awal = fn (string $k) => data_get(app('tenant.awal'), $k);
        foreach (self::daftar() as $lain) {
            foreach (array_keys($lain['config'] ?? []) as $k) {
                config([$k => $awal($k)]);
            }
        }

        $sesi = $awal('session.files') . DIRECTORY_SEPARATOR . $kunci;
        $cache = $awal('cache.stores.file.path') . DIRECTORY_SEPARATOR . $kunci;
        $berkas = self::folderBerkas($kunci);
        foreach ([$sesi, $cache, $berkas] as $folder) {
            File::ensureDirectoryExists($folder);
        }

        config(($t['config'] ?? []) + [
            'app.name' => $t['nama'],
            'database.default' => 'mysql',
            'database.connections.mysql.url' => null,
            'database.connections.mysql.database' => $t['database'],
            'database.connections.mysql.username' => filled($t['username'] ?? null) ? $t['username'] : $awal('database.connections.mysql.username'),
            'database.connections.mysql.password' => filled($t['password'] ?? null) ? $t['password'] : $awal('database.connections.mysql.password'),
            // Sesi & cookie per klinik: login di satu klinik tidak berlaku di klinik lain.
            'session.files' => $sesi,
            'session.cookie' => 'klinik_' . $kunci . '_session',
            'cache.prefix' => 'klinik_' . $kunci . '_cache_',
            'cache.stores.file.path' => $cache,
            'cache.stores.file.lock_path' => $cache,
            'filesystems.disks.public.root' => $berkas,
        ]);

        DB::purge('mysql');
        DB::setDefaultConnection('mysql');
        Cache::forgetDriver(array_values(array_diff(array_keys(config('cache.stores')), ['jadwal'])));
        Storage::forgetDisk('public');

        app()->instance('tenant.kunci', $kunci);
    }

    /** Berkas yang diunggah disimpan di luar folder public, jadi hanya bisa dibuka lewat domain kliniknya. */
    public static function folderBerkas(string $kunci): string
    {
        return storage_path('app' . DIRECTORY_SEPARATOR . 'klinik' . DIRECTORY_SEPARATOR . $kunci);
    }

    /** Isi config/klinik/<klinik>.php, dilengkapi nilai bawaan. */
    public static function profil(): array
    {
        $nama = self::aktif()['nama'];
        $p = config('klinik.' . self::kunci(), []) + config('klinik.bawaan') + ['nama' => $nama];
        $p['seo'] += config('klinik.bawaan.seo') + ['judul' => $p['nama'], 'deskripsi' => $p['nama'] . '. ' . $p['tagline']];
        $p['tutorial'] += config('klinik.bawaan.tutorial') + [
            'nama' => $nama, 'nama_lengkap' => $nama, 'contoh_nama' => mb_strtoupper($nama),
        ];

        return $p;
    }

    /** View klinik; jatuh ke tampilan bawaan bila klinik belum punya desain sendiri. */
    public static function view(string $nama): string
    {
        $v = 'klinik.' . self::kunci() . '.' . $nama;

        return view()->exists($v) ? $v : 'klinik.bawaan.' . $nama;
    }

    public static function gambar(string $file): string
    {
        return asset('images/klinik/' . self::kunci() . '/' . $file);
    }

    /** Screenshot tutorial klinik; klinik yang belum punya memakai milik Klinik BTN (seluruhnya data contoh). */
    public static function gambarTutorial(string $file): ?string
    {
        foreach ([self::kunci(), 'btn'] as $k) {
            if (is_file($path = resource_path("tutorial/{$k}/{$file}"))) {
                return $path;
            }
        }

        return null;
    }
}
