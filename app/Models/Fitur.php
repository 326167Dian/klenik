<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fitur extends Model
{
    protected $table = 'fitur';
    protected $primaryKey = 'id_fitur';
    public $timestamps = false;

    protected $fillable = [
        'fitur',
        'acc',
    ];

    /**
     * Batas jumlah SKU (barang.stok_barang > 0) untuk tier 'starter'. Melebihi
     * batas ini mengharuskan tier 'premium' aktif, lihat melebihiBatasStarter().
     */
    public const BATAS_STOK_STARTER = 1000;

    /**
     * Nama baris fitur yang menggerbang toko online (produk, keranjang,
     * checkout, dll). acc='Y' (default) -> toko online aktif, tampilan awal
     * domain adalah /home-page. acc='N' -> toko online nonaktif, tampilan awal
     * domain adalah /inventory dan rute e-commerce ditolak, lihat
     * App\Http\Middleware\EnsureEcommerceActive.
     */
    public const NAMA_ECOMMERCE = 'E-Commerce';

    /**
     * Nama baris "kunci masa transisi" -- dipakai vendor (akun admin.mysifa='Y')
     * untuk mengunci SELURUH modul inventory kecuali Buka/Tutup Kasir &
     * Penjualan/Kasir, saat pelanggan belum memberi kejelasan perpanjangan
     * lisensi tahun berikutnya. Tujuannya supaya operasional harian (kasir)
     * tetap bisa jalan tanpa terhenti, TAPI data lain (laporan, data master, dll)
     * tidak lagi bisa diakses/diunduh selama masa transisi ini, sebagai
     * perlindungan data sebelum perjanjian benar-benar berakhir. Baris ini HANYA
     * bisa ditoggle lewat "Pengaturan Fitur" (khusus pemilik+mysifa, lihat
     * InventoryFiturController) -- pemilik apotek sendiri TIDAK bisa
     * menonaktifkannya sendiri, sama seperti tier starter/premium.
     */
    public const NAMA_TRANSISI = 'transisi';

    /**
     * Dokter menulis di buku status & resep kertas; kasir yang menyalin tindakan (tarif boleh diubah)
     * dan resep ke aplikasi. Bawaan: tidak aktif (dokter mengisi sendiri).
     * Lihat App\Http\Controllers\InventoryKasirSalinController.
     */
    public const NAMA_PENYALINAN = 'Mode Penyalinan';

    /**
     * Toggle independen khusus istilah tingkatan harga jual ke-2/ke-3 (lihat
     * labelHargaTier2()/labelHargaTier3()) -- SENGAJA terpisah dari
     * NAMA_ECOMMERCE, karena menonaktifkan E-Commerce juga mengunci halaman lain
     * yang tidak terkait (Data Perusahaan, Artikel, dll). Bawaan: tidak aktif
     * (istilah apotek lama "Resep"/"Marketplace").
     */
    public const NAMA_LABEL_KLINIK = 'Label Harga Klinik';

    public static function isPenyalinanAktif(): bool
    {
        return strtoupper((string) static::where('fitur', self::NAMA_PENYALINAN)->value('acc')) === 'Y';
    }

    public static function isLabelKlinikAktif(): bool
    {
        return strtoupper((string) static::where('fitur', self::NAMA_LABEL_KLINIK)->value('acc')) === 'Y';
    }

    public static function isPremiumAktif(): bool
    {
        return strtoupper((string) static::where('fitur', 'premium')->value('acc')) === 'Y';
    }

    public static function isTransisiAktif(): bool
    {
        return strtoupper((string) static::where('fitur', self::NAMA_TRANSISI)->value('acc')) === 'Y';
    }

    public static function isEcommerceAktif(): bool
    {
        $acc = static::where('fitur', self::NAMA_ECOMMERCE)->value('acc');

        // Baris belum ada (migrasi belum jalan di DB lama) -> anggap aktif,
        // sama seperti perilaku sebelum fitur ini ada.
        if ($acc === null) {
            return true;
        }

        return strtoupper((string) $acc) === 'Y';
    }

    /**
     * Label tingkatan harga jual ke-2 & ke-3 (kolom barang.hrgjual_barang1/_barang2),
     * digerbang NAMA_LABEL_KLINIK (lihat catatan konstanta itu soal kenapa BUKAN
     * NAMA_ECOMMERCE): nonaktif (bawaan) -> istilah apotek lama "Resep"/
     * "Marketplace" (tingkatan ini dipakai pembeli toko online: resep vs harga
     * marketplace bebas). Aktif -> istilah klinik "BPJS"/"Asuransi Lainnya"
     * (tingkatan kedua/ketiga dipakai beda harga per penjamin, bukan kanal
     * penjualan) -- diminta user 2027-01-02 untuk Klinik BTN.
     * Dipakai di seluruh layar Inventory yang menampilkan/mengisi 3 tingkatan harga
     * jual ini (Item Barang, Barang Masuk, Edit/Retur Pembelian, Penjualan/Kasir,
     * Neraca Laba Rugi, Laba Penjualan > Detail Jenis Penjualan).
     */
    public static function labelHargaTier2(): string
    {
        return self::isLabelKlinikAktif() ? 'BPJS' : 'Resep';
    }

    public static function labelHargaTier3(): string
    {
        return self::isLabelKlinikAktif() ? 'Asuransi Lainnya' : 'Marketplace';
    }

    /**
     * true jika jumlah SKU dengan stok_barang > 0 sudah melebihi batas starter
     * DAN tier premium belum diaktifkan admin -- dipakai untuk menolak input
     * barang masuk (PBF/non-PBF) sebelum simpan_detail, lihat
     * InventoryTrbmasukController/InventoryTrbmasukPbfController::detailStore().
     */
    public static function melebihiBatasStarter(): bool
    {
        if (self::isPremiumAktif()) {
            return false;
        }

        return Product::where('stok_barang', '>', 0)->count() > self::BATAS_STOK_STARTER;
    }
}
