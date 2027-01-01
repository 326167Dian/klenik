<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Link video YouTube per tahap tutorial (satu tahap satu video). */
class TutorialVideo extends Model
{
    protected $table = 'tutorial_video';
    protected $primaryKey = 'id_video';

    protected $fillable = ['halaman', 'tahap', 'url', 'youtube_id', 'id_admin'];

    /** Tahap yang punya ruang video. Key tahap = id <article> di halaman tutorial. */
    public const HALAMAN = [
        'inventory' => [
            'judul' => 'Tutorial Inventory',
            'route' => 'inventory.tutorial.index',
            'tahap' => [
                'header-struk' => 'Mengatur header struk dan identitas klinik',
                'satuan' => 'Menambah satuan barang',
                'rak-obat' => 'Menambah jenis obat dan rak penyimpanan',
                'supplier' => 'Menambah supplier atau PBF',
                'item-barang' => 'Menambah item barang (obat, alkes, BHP)',
                'lokasi-stok' => 'Mengatur lokasi stok: gudang, depo, dan ruangan',
                'pesan-barang' => 'Membuat pesanan barang (Surat Pesanan)',
                'barang-masuk-pbf' => 'Menerima barang dari PBF',
                'barang-masuk-non-pbf' => 'Mencatat barang masuk non-PBF',
                'distribusi-stok' => 'Memindahkan stok antar lokasi (distribusi)',
                'retur-barang' => 'Membuat retur ke PBF atau retur dari pasien',
                'pemakaian-bhp' => 'Mencatat pemakaian BHP dan alkes',
                'stok-kritis' => 'Melihat stok kritis dan overstok',
                'nilai-stok' => 'Melihat nilai stok dan kartu stok',
                'so-harian' => 'Melakukan stok opname harian per shift',
                'so-bulanan' => 'Melakukan stok opname bulanan per rak',
                'lap-dekat-expired' => 'Laporan barang dekat kedaluwarsa',
                'lap-barang-masuk' => 'Laporan barang masuk',
                'lap-item-barang' => 'Laporan item barang',
                'lap-stok-opname' => 'Laporan stok opname',
                'operator' => 'Mengelola operator dan hak akses',
            ],
        ],
        'rawat-jalan' => [
            'judul' => 'Tutorial Rawat Jalan',
            'route' => 'inventory.tutorial.rawat-jalan',
            'tahap' => [
                't1' => 'Data awal: poli, dokter, tindakan, dan diagnosa',
                't2' => 'Mengisi stok depo poli lewat distribusi',
                't3' => 'Mendaftarkan pasien baru',
                't4' => 'Mendaftarkan kunjungan ke poli',
                't5' => 'Memanggil pasien dari antrean',
                't6' => 'Mengisi tanda-tanda vital',
                't7' => 'Dokter mengisi SOAP dan diagnosa',
                't8' => 'Dokter mencatat tindakan dan menulis e-resep',
                't9' => 'Farmasi menelaah resep',
                't10' => 'Farmasi menyiapkan dan menyerahkan obat',
                't11' => 'Kasir menerima pembayaran',
                't12' => 'Kunjungan selesai dan tercatat di rekam medis',
            ],
        ],
    ];

    /**
     * Video satu halaman, dikunci per tahap. Bila tabelnya belum dibuat (migrate
     * belum dijalankan), halaman tutorial tetap terbuka tanpa video.
     */
    public static function untukHalaman(string $halaman): Collection
    {
        return rescue(fn () => static::where('halaman', $halaman)->get()->keyBy('tahap'), collect(), false);
    }

    /**
     * Ambil ID video dari link YouTube: watch?v=, youtu.be/, shorts/, live/, embed/.
     * Mengembalikan null bila bukan link video YouTube.
     */
    public static function ambilYoutubeId(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (! preg_match('~^https?://~i', $url)) {
            $url = 'https://' . $url;
        }

        $bagian = parse_url($url);
        if ($bagian === false) {
            return null;
        }
        $host = preg_replace('/^(www|m|music)\./', '', strtolower($bagian['host'] ?? ''));
        $path = trim($bagian['path'] ?? '', '/');
        $id = null;

        if ($host === 'youtu.be') {
            $id = explode('/', $path)[0];
        } elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            if ($path === 'watch') {
                parse_str($bagian['query'] ?? '', $query);
                $id = $query['v'] ?? null;
            } elseif (preg_match('~^(?:shorts|live|embed)/([^/]+)~', $path, $cocok)) {
                $id = $cocok[1];
            }
        }

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
    }

    public function getEmbedUrlAttribute(): string
    {
        return 'https://www.youtube-nocookie.com/embed/' . $this->youtube_id . '?rel=0';
    }
}
