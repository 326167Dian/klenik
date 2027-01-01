<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/**
 * Menyajikan /storage/... dari folder unggahan klinik yang sedang dibuka (lihat App\Support\Tenant).
 * Menggantikan "php artisan storage:link": folder tiap klinik berbeda, jadi tidak bisa memakai satu link.
 */
class BerkasKlinikController extends Controller
{
    /** Folder yang isinya memang untuk umum; nama berkasnya selalu baru tiap unggahan, jadi aman disimpan browser. */
    private const UMUM = ['product', 'banners', 'logos', 'thumbnail', 'seo', 'sounds'];

    /** Tampil di hampir semua halaman staf (termasuk cap & tanda tangan): boleh disimpan browser, tidak oleh perantara. */
    private const STAF = ['setheader', 'avatars'];

    public function show(string $path)
    {
        abort_if(str_contains($path, '..') || str_contains($path, '\\'), 404);
        $disk = Storage::disk('public');
        abort_unless($disk->fileExists($path), 404);

        $folder = explode('/', $path)[0];
        $simpan = match (true) {
            in_array($folder, self::UMUM, true) => 'public, max-age=604800',
            in_array($folder, self::STAF, true) => 'private, max-age=86400',
            default => 'private, no-store', // bukti bayar, foto penyerahan obat, foto pelanggan, QRIS
        };

        $respon = response()->file($disk->path($path), [
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
        ]);
        // Dipasang terakhir: response berkas selalu menandai dirinya "public".
        $respon->headers->set('Cache-Control', $simpan);

        return $respon;
    }
}
