<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * LABEL HARGA KLINIK (per klinik, bawaan: tidak aktif = istilah apotek lama).
 * Toggle independen, SENGAJA terpisah dari Fitur::NAMA_ECOMMERCE -- menonaktifkan
 * E-Commerce juga mengunci halaman lain yang tidak terkait (Data Perusahaan,
 * Artikel, dll, lihat EnsureEcommerceActive), jadi tidak cocok dipakai sebagai
 * penanda "klinik ini jualan obat online atau tidak" untuk sekadar mengganti label.
 *
 * Nonaktif (bawaan) -> label lama gaya apotek: "Harga Jual Resep"/"Harga Jual
 * Marketplace", dropdown Jenis Transaksi "Resep"/"Marketplace", dst (lihat
 * Fitur::labelHargaTier2()/labelHargaTier3()).
 * Aktif -> label gaya klinik: "Harga Jual BPJS"/"Harga Jual Asuransi Lainnya" --
 * diminta user 2027-01-02 untuk Klinik BTN, karena klinik (beda dari apotek)
 * tidak menjual obat online, jadi tingkatan harga ke-2/ke-3 di kolom
 * barang.hrgjual_barang1/_barang2 lebih tepat dipakai untuk beda harga per
 * penjamin (BPJS/asuransi) daripada per kanal penjualan (resep/marketplace).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('fitur')->where('fitur', 'Label Harga Klinik')->exists()) {
            DB::table('fitur')->insert(['fitur' => 'Label Harga Klinik', 'acc' => 'N']);
        }
    }

    public function down(): void
    {
        DB::table('fitur')->where('fitur', 'Label Harga Klinik')->delete();
    }
};
