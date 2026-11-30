<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pemakaian BHP (Bahan Habis Pakai) / alkes per tindakan & ruangan.
 *
 *  paket_bhp          : template BHP per tindakan (mis. "Rawat luka kecil" = kasa 2, NaCl 1, plester 1)
 *  pemakaian_bhp      : transaksi pemakaian di satu lokasi/ruangan (PBH-YYYYMMDD-001)
 *  pemakaian_bhp_detail: rincian per barang per batch (FEFO) + HPP
 *
 * Setiap pemakaian juga dicatat sebagai nota bernilai Rp0 di trkasir (kode PBH-...) supaya
 * semua proses hitung-ulang stok lama (stok = total beli - total jual) tetap benar, dan
 * HPP BHP tampil sebagai biaya (laba minus) di laporan laba.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket_bhp', function (Blueprint $table) {
            $table->increments('id_paket_bhp');
            $table->string('nm_paket', 100);
            $table->string('keterangan', 255)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('paket_bhp_detail', function (Blueprint $table) {
            $table->increments('id_paket_bhp_detail');
            $table->unsignedInteger('id_paket_bhp');
            $table->string('kd_barang', 50);
            $table->double('qty');

            $table->foreign('id_paket_bhp')->references('id_paket_bhp')->on('paket_bhp')->cascadeOnDelete();
        });

        Schema::create('pemakaian_bhp', function (Blueprint $table) {
            $table->increments('id_pemakaian_bhp');
            $table->string('no_pemakaian', 30)->unique();
            $table->dateTime('tgl_pemakaian');
            $table->unsignedInteger('id_lokasi');
            $table->unsignedInteger('id_paket_bhp')->nullable();
            $table->string('nm_tindakan', 150)->nullable();
            // identitas pasien masih teks bebas sampai modul pasien/rekam medis dibuat
            $table->string('no_rm', 30)->nullable();
            $table->string('nm_pasien', 100)->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->double('total_hpp')->default(0);
            $table->enum('status', ['selesai', 'batal'])->default('selesai');
            $table->unsignedInteger('id_admin');
            $table->unsignedInteger('id_admin_batal')->nullable();
            $table->dateTime('tgl_batal')->nullable();
            $table->string('alasan_batal', 255)->nullable();
            $table->timestamps();

            $table->index(['tgl_pemakaian', 'id_lokasi'], 'idx_pbh_tgl_lokasi');
            $table->foreign('id_lokasi')->references('id_lokasi')->on('lokasi')->restrictOnDelete();
        });

        Schema::create('pemakaian_bhp_detail', function (Blueprint $table) {
            $table->increments('id_pemakaian_bhp_detail');
            $table->unsignedInteger('id_pemakaian_bhp');
            $table->string('kd_barang', 50);
            $table->string('nm_barang', 100);
            $table->string('satuan', 30)->nullable();
            $table->string('no_batch', 30)->default('-');
            $table->date('exp_date')->nullable();
            $table->double('qty');
            $table->double('hpp')->default(0);
            $table->double('subtotal')->default(0);

            $table->index('kd_barang', 'idx_pbh_detail_barang');
            $table->foreign('id_pemakaian_bhp')->references('id_pemakaian_bhp')->on('pemakaian_bhp')->cascadeOnDelete();
        });

        Schema::table('admin', function (Blueprint $table) {
            $table->string('bhp', 1)->default('N')->after('retur');
        });
        DB::table('admin')->whereIn('akses_level', ['pemilik', 'apoteker'])->update(['bhp' => 'Y']);
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn('bhp');
        });
        Schema::dropIfExists('pemakaian_bhp_detail');
        Schema::dropIfExists('pemakaian_bhp');
        Schema::dropIfExists('paket_bhp_detail');
        Schema::dropIfExists('paket_bhp');
    }
};
