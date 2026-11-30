<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Distribusi / mutasi stok antar lokasi (gudang -> depo/ruangan, atau antar depo).
 * Alur: diajukan -> dikirim (stok pindah, oleh apoteker) -> diterima (konfirmasi penerima)
 *       diajukan -> ditolak (apoteker) | batal (pembuat)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribusi', function (Blueprint $table) {
            $table->increments('id_distribusi');
            $table->string('no_distribusi', 30)->unique();
            $table->date('tgl_distribusi');
            $table->unsignedInteger('id_lokasi_asal');
            $table->unsignedInteger('id_lokasi_tujuan');
            $table->enum('status', ['diajukan', 'dikirim', 'diterima', 'ditolak', 'batal'])->default('diajukan');
            $table->string('catatan', 255)->nullable();

            $table->unsignedInteger('id_admin_buat');
            $table->unsignedInteger('id_admin_kirim')->nullable();
            $table->dateTime('tgl_kirim')->nullable();
            $table->unsignedInteger('id_admin_terima')->nullable();
            $table->dateTime('tgl_terima')->nullable();
            $table->unsignedInteger('id_admin_tolak')->nullable();
            $table->dateTime('tgl_tolak')->nullable();
            $table->string('alasan_tolak', 255)->nullable();
            $table->timestamps();

            $table->index(['status', 'tgl_distribusi'], 'idx_distribusi_status_tgl');
            $table->foreign('id_lokasi_asal')->references('id_lokasi')->on('lokasi')->restrictOnDelete();
            $table->foreign('id_lokasi_tujuan')->references('id_lokasi')->on('lokasi')->restrictOnDelete();
        });

        Schema::create('distribusi_detail', function (Blueprint $table) {
            $table->increments('id_distribusi_detail');
            $table->unsignedInteger('id_distribusi');
            $table->string('kd_barang', 50);
            $table->string('nm_barang', 100);
            $table->string('satuan', 20)->nullable();
            $table->double('qty_minta');
            $table->double('qty_kirim')->default(0);
            $table->string('keterangan', 255)->nullable();

            $table->foreign('id_distribusi')->references('id_distribusi')->on('distribusi')->cascadeOnDelete();
        });

        Schema::create('distribusi_batch', function (Blueprint $table) {
            $table->increments('id_distribusi_batch');
            $table->unsignedInteger('id_distribusi_detail');
            $table->string('no_batch', 30)->default('-');
            $table->date('exp_date')->nullable();
            $table->double('qty');

            $table->foreign('id_distribusi_detail')->references('id_distribusi_detail')->on('distribusi_detail')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribusi_batch');
        Schema::dropIfExists('distribusi_detail');
        Schema::dropIfExists('distribusi');
    }
};
