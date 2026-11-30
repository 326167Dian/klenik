<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Buku mutasi (kartu stok) per lokasi per batch. Setiap perubahan stok_lokasi
 * lewat StokLokasiService dicatat di sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_stok_lokasi', function (Blueprint $table) {
            $table->bigIncrements('id_mutasi');
            $table->dateTime('tgl');
            $table->unsignedInteger('id_lokasi');
            $table->string('kd_barang', 50);
            $table->string('no_batch', 30)->default('-');
            $table->date('exp_date')->nullable();
            $table->double('qty_masuk')->default(0);
            $table->double('qty_keluar')->default(0);
            // saldo_awal | sinkron | distribusi_masuk | distribusi_keluar | (nanti: retur, resep, bhp, opname)
            $table->string('jenis', 30);
            $table->string('ref', 50)->nullable();
            $table->unsignedInteger('id_admin')->nullable();
            $table->string('keterangan', 255)->nullable();

            $table->index(['id_lokasi', 'kd_barang', 'tgl'], 'idx_mutasi_lokasi_barang_tgl');
            $table->index('ref', 'idx_mutasi_ref');
            $table->foreign('id_lokasi')->references('id_lokasi')->on('lokasi')->restrictOnDelete();
        });

        // Catat saldo awal dari stok_lokasi yang sudah ada (hasil poin 1).
        DB::statement("
            INSERT INTO mutasi_stok_lokasi (tgl, id_lokasi, kd_barang, no_batch, exp_date, qty_masuk, qty_keluar, jenis, keterangan)
            SELECT COALESCE(updated_at, NOW()), id_lokasi, kd_barang, no_batch, exp_date,
                   GREATEST(qty, 0), GREATEST(-qty, 0), 'saldo_awal', 'Saldo awal pembentukan lokasi stok'
            FROM stok_lokasi
            WHERE qty <> 0
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok_lokasi');
    }
};
