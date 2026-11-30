<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master lokasi penyimpanan stok (multi gudang/depo) untuk varian klinik.
 * Contoh: Gudang Farmasi, Depo Farmasi Rawat Jalan, Depo IGD, Ruang Tindakan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lokasi', function (Blueprint $table) {
            $table->increments('id_lokasi');
            $table->string('kd_lokasi', 10)->unique();
            $table->string('nm_lokasi', 100);
            $table->enum('jenis', ['gudang', 'depo', 'ruangan'])->default('depo');
            $table->string('keterangan', 255)->nullable();
            // Lokasi tujuan otomatis saat barang diterima dari PBF / barang masuk.
            $table->boolean('default_masuk')->default(false);
            // Lokasi sumber otomatis saat penjualan kasir / penyerahan resep.
            $table->boolean('default_keluar')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lokasi');
    }
};
