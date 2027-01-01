<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\JenisObat;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menentukan klinik dari domain yang dibuka. Harus berjalan paling awal, sebelum sesi, login,
 * atau apa pun yang menyentuh database.
 */
class IdentifyTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $kunci = Tenant::kunciDariHost($request->getHost());
        if ($kunci === null) {
            return $this->tidakDikenal($request);
        }

        Tenant::aktifkan($kunci);
        config(['app.url' => $request->getSchemeAndHttpHost()]);

        // Data yang dipakai semua halaman. Tidak bisa di AppServiceProvider karena di sana kliniknya belum diketahui.
        View::share('companySetting', CompanySetting::first() ?? new CompanySetting());
        View::share('jenisobat', JenisObat::get());
        View::share('kategori', Category::get());

        return $next($request);
    }

    /** Sengaja tanpa view(): view aplikasi membaca database, padahal belum ada klinik yang dipilih. */
    private function tidakDikenal(Request $request): Response
    {
        $isi = '<h1>404</h1><p>Domain ini belum terdaftar.</p>';

        if (app()->environment('local')) {
            $port = in_array($request->getPort(), [80, 443], true) ? '' : ':' . $request->getPort();
            $isi = '<h1>Pilih klinik</h1><ul>';
            foreach (Tenant::daftar() as $t) {
                foreach (array_filter($t['hosts'], fn ($h) => str_ends_with($h, '.localhost')) as $h) {
                    $isi .= '<li><a href="http://' . e($h . $port) . '">' . e($t['nama']) . '</a></li>';
                }
            }
            $isi .= '</ul><p>Daftar ini hanya tampil di komputer lokal (APP_ENV=local).</p>';
        }

        return response('<!DOCTYPE html><html lang="id"><meta charset="utf-8"><meta name="robots" content="noindex"><title>Klinik</title>'
            . '<body style="font-family:sans-serif;max-width:480px;margin:15vh auto;padding:0 20px;line-height:1.7">' . $isi . '</body></html>', 404);
    }
}
