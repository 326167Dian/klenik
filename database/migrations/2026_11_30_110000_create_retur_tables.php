<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retur barang:
 *  - jenis 'pbf'    : klinik mengembalikan barang ke PBF/supplier (stok keluar, hutang berkurang)
 *  - jenis 'pasien' : pasien mengembalikan obat yang sudah dibeli (stok masuk, uang dikembalikan)
 * Alur: diajukan -> selesai (diproses APOTEKER) | ditolak (apoteker) | batal (pembuat)
 *
 * Saat diproses, dibuat "nota negatif" di tabel lama (trbmasuk / trkasir) dengan kode
 * RTB-/RTJ- supaya hutang supplier, laporan penjualan/laba, dan job sinkronisasi stok
 * malam (stok = total beli - total jual) tetap konsisten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retur', function (Blueprint $table) {
            $table->increments('id_retur');
            $table->string('no_retur', 30)->unique();
            $table->enum('jenis', ['pbf', 'pasien']);
            $table->date('tgl_retur');
            $table->unsignedInteger('id_lokasi');
            // retur PBF
            $table->unsignedInteger('id_supplier')->nullable();
            $table->string('nm_supplier', 100)->nullable();
            $table->string('no_faktur_ref', 100)->nullable();
            $table->enum('penyelesaian', ['potong_hutang', 'tukar_barang', 'refund'])->nullable();
            // retur pasien
            $table->string('kd_trkasir_asal', 100)->nullable();
            $table->string('nm_pelanggan', 100)->nullable();

            $table->string('alasan', 255)->nullable();
            $table->double('total')->default(0);
            $table->enum('status', ['diajukan', 'selesai', 'ditolak', 'batal'])->default('diajukan');
            // kode nota negatif yang dibuat di trbmasuk/trkasir saat diproses
            $table->string('kd_nota', 100)->nullable();

            $table->unsignedInteger('id_admin_buat');
            $table->unsignedInteger('id_admin_proses')->nullable();
            $table->dateTime('tgl_proses')->nullable();
            $table->string('alasan_tolak', 255)->nullable();
            $table->timestamps();

            $table->index(['jenis', 'status', 'tgl_retur'], 'idx_retur_jenis_status_tgl');
            $table->index('kd_trkasir_asal', 'idx_retur_kd_trkasir_asal');
            $table->foreign('id_lokasi')->references('id_lokasi')->on('lokasi')->restrictOnDelete();
        });

        Schema::create('retur_detail', function (Blueprint $table) {
            $table->increments('id_retur_detail');
            $table->unsignedInteger('id_retur');
            $table->string('kd_barang', 50);
            $table->string('nm_barang', 100);
            $table->string('satuan', 30)->nullable();
            $table->string('no_batch', 30)->default('-');
            $table->date('exp_date')->nullable();
            $table->double('qty');
            $table->double('harga')->default(0);
            $table->double('subtotal')->default(0);
            // retur pasien: baris penjualan asal (untuk membatasi qty retur)
            $table->unsignedInteger('id_dtrkasir_asal')->nullable();
            $table->double('modal')->default(0);
            $table->string('keterangan', 255)->nullable();

            $table->index('id_dtrkasir_asal', 'idx_retur_detail_dtrkasir');
            $table->foreign('id_retur')->references('id_retur')->on('retur')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retur_detail');
        Schema::dropIfExists('retur');
    }
};
