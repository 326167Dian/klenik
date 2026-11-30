<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saldo stok per lokasi per batch. Satu baris = satu (lokasi, barang, batch).
 * barang.stok_barang tetap dipertahankan sebagai TOTAL semua lokasi supaya
 * modul lama (kasir, penerimaan, stok opname, laporan) tetap berjalan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_lokasi', function (Blueprint $table) {
            $table->increments('id_stok_lokasi');
            $table->unsignedInteger('id_lokasi');
            $table->string('kd_barang', 50);
            // '-' = tanpa batch (saldo awal / barang yang tidak dicatat batch-nya)
            $table->string('no_batch', 30)->default('-');
            $table->date('exp_date')->nullable();
            $table->double('qty')->default(0);
            $table->timestamp('updated_at')->nullable();

            $table->unique(['id_lokasi', 'kd_barang', 'no_batch'], 'uq_stok_lokasi_batch');
            $table->index('kd_barang', 'idx_stok_lokasi_kd_barang');
            $table->index('exp_date', 'idx_stok_lokasi_exp');
            $table->foreign('id_lokasi')->references('id_lokasi')->on('lokasi')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_lokasi');
    }
};
