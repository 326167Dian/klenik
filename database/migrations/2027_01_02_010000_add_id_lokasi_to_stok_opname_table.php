<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stok Opname per lokasi (gudang/depo), untuk klinik yang punya beberapa depo
 * penyediaan obat -- lihat App\Services\StokLokasiService & catatan kelas
 * InventoryStokopnameController.
 *
 * `id_lokasi` SENGAJA nullable: NULL = opname "Semua Lokasi" (perilaku lama,
 * stok_sistem dihitung dari total beli-jual apotek, dipakai apotek yang cuma
 * punya satu gudang dan tidak perlu memilah per depo). Diisi = opname lokasi
 * tertentu, stok_sistem dihitung dari saldo `stok_lokasi` lokasi itu saja.
 *
 * TANPA foreign key: `stok_opname` adalah tabel legacy dengan baris lama yang
 * `exp_date`-nya '0000-00-00' (lihat catatan besar di
 * InventoryStokopnameController) -- MySQL memvalidasi ULANG SELURUH baris tabel
 * (bukan cuma kolom yang diubah) saat ALTER TABLE menambah constraint FK, dan
 * gagal kena NO_ZERO_DATE untuk baris-baris lama itu meski tidak menyentuh
 * exp_date sama sekali. Integritasnya cukup dijaga di level aplikasi
 * (`exists:lokasi,id_lokasi` di request validation), sama seperti `id_admin`
 * di tabel ini yang juga sudah lama tanpa FK.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_opname', function (Blueprint $table) {
            $table->unsignedInteger('id_lokasi')->nullable()->after('kd_barang');
            $table->index(['id_lokasi', 'tgl_stokopname'], 'idx_stok_opname_lokasi_tgl');
        });
    }

    public function down(): void
    {
        Schema::table('stok_opname', function (Blueprint $table) {
            $table->dropIndex('idx_stok_opname_lokasi_tgl');
            $table->dropColumn('id_lokasi');
        });
    }
};
