<?php

namespace App\Http\Controllers;

use App\Models\TutorialVideo;
use App\Support\Tenant;
use Illuminate\Support\Facades\Auth;

/**
 * Tutorial modul inventory (20 tutorial bergambar).
 * Halaman dan gambarnya hanya bisa dibuka admin yang sudah login,
 * karena route-nya ada di dalam grup /inventory (auth:admin).
 * Gambar disimpan di resources/tutorial/<klinik> (bukan public/) supaya
 * tidak bisa diakses tanpa login.
 */
class InventoryTutorialController extends Controller
{
    public function index()
    {
        return view('inventory.tutorial.index', $this->dataVideo('inventory'));
    }

    /** Tutorial alur pelayanan pasien rawat jalan (pendaftaran sampai obat diterima pasien). */
    public function rawatJalan()
    {
        return view('inventory.tutorial.rawat-jalan', $this->dataVideo('rawat-jalan'));
    }

    /** Video per tahap; link hanya boleh diisi pemilik (lihat InventoryTutorialVideoController). */
    private function dataVideo(string $halaman): array
    {
        return [
            'video' => TutorialVideo::untukHalaman($halaman),
            'tut' => Tenant::profil()['tutorial'],
            'bolehIsiVideo' => (bool) Auth::guard('admin')->user()?->isPemilik(),
        ];
    }

    public function image(string $file)
    {
        abort_unless(preg_match('/^[A-Za-z0-9_-]+\.jpg$/', $file), 404);

        $path = Tenant::gambarTutorial($file);
        abort_unless($path, 404);

        return response()->file($path, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
