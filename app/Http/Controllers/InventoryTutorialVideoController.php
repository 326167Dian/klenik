<?php

namespace App\Http\Controllers;

use App\Models\TutorialVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Form link video YouTube untuk setiap tahap tutorial. Khusus level pemilik;
 * level lain hanya menonton di halaman tutorial.
 */
class InventoryTutorialVideoController extends Controller
{
    public function index()
    {
        $this->pastikanPemilik();

        $tabelSiap = Schema::hasTable('tutorial_video');

        return view('inventory.tutorial.video', [
            'judul' => 'Inventory',
            'tabelSiap' => $tabelSiap,
            'halaman' => TutorialVideo::HALAMAN,
            'video' => collect(TutorialVideo::HALAMAN)->map(fn ($h, $kode) => TutorialVideo::untukHalaman($kode)),
        ]);
    }

    /** Simpan semua link satu halaman tutorial. Kolom yang dikosongkan = videonya dihapus. */
    public function update(Request $request, string $halaman)
    {
        $this->pastikanPemilik();
        abort_unless(isset(TutorialVideo::HALAMAN[$halaman]), 404);

        if (! Schema::hasTable('tutorial_video')) {
            return back()->withInput()->with('error', 'Tabel tutorial_video belum ada. Jalankan "php artisan migrate" dulu.');
        }

        $daftar = TutorialVideo::HALAMAN[$halaman];
        $aturan = [];
        $nama = [];
        foreach ($daftar['tahap'] as $tahap => $judul) {
            $aturan["link.$halaman.$tahap"] = ['nullable', 'string', 'max:255', function ($atribut, $nilai, $gagal) use ($judul) {
                if (TutorialVideo::ambilYoutubeId($nilai) === null) {
                    $gagal("Link untuk \"$judul\" bukan link video YouTube yang benar.");
                }
            }];
            $nama["link.$halaman.$tahap"] = "link \"$judul\"";
        }
        $request->validate($aturan, [], $nama);

        DB::transaction(function () use ($request, $halaman, $daftar) {
            $lama = TutorialVideo::where('halaman', $halaman)->get()->keyBy('tahap');

            foreach (array_keys($daftar['tahap']) as $tahap) {
                // Tahap yang tidak ikut terkirim tidak disentuh.
                if (! $request->exists("link.$halaman.$tahap")) {
                    continue;
                }
                $url = trim((string) $request->input("link.$halaman.$tahap"));

                if ($url === '') {
                    $lama->get($tahap)?->delete();
                } elseif ($lama->get($tahap)?->url !== $url) {
                    TutorialVideo::updateOrCreate(['halaman' => $halaman, 'tahap' => $tahap], [
                        'url' => $url,
                        'youtube_id' => TutorialVideo::ambilYoutubeId($url),
                        'id_admin' => Auth::guard('admin')->id(),
                    ]);
                }
            }
        });

        return redirect()->route('inventory.tutorial.video.index')->with('success', 'Link video ' . $daftar['judul'] . ' disimpan.');
    }

    private function pastikanPemilik(): void
    {
        abort_unless(Auth::guard('admin')->user()?->isPemilik(), 403, 'Link video tutorial hanya dapat diisi oleh pemilik.');
    }
}
