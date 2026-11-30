<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penjamin (Umum, BPJS, asuransi, perusahaan) + aturan harga obat per penjamin.
 *
 * Urutan penentuan harga satu barang untuk satu penjamin (lihat HargaPenjaminService):
 *   1. harga_penjamin (harga khusus per barang, mis. e-katalog / kontrak asuransi)
 *   2. dasar_harga x (1 + margin%), margin dari margin_penjamin (per jenis obat)
 *      atau margin_persen default penjamin, lalu dibulatkan ke atas ke kelipatan `pembulatan`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjamin', function (Blueprint $table) {
            $table->increments('id_penjamin');
            $table->string('kd_penjamin', 15)->unique();
            $table->string('nm_penjamin', 100);
            $table->enum('jenis', ['umum', 'bpjs', 'asuransi', 'perusahaan'])->default('asuransi');
            // harga_jual = barang.hrgjual_barang, hpp = barang.hrgsat_barang, hna = barang.hna
            $table->enum('dasar_harga', ['harga_jual', 'hpp', 'hna'])->default('hpp');
            $table->double('margin_persen')->default(0);
            $table->unsignedInteger('pembulatan')->default(100);
            // porsi tagihan obat yang dibayar penjamin (sisanya dibayar pasien)
            $table->double('ditanggung_persen')->default(0);
            $table->string('no_kontrak', 100)->nullable();
            $table->date('kontrak_sampai')->nullable();
            $table->string('kontak', 150)->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('margin_penjamin', function (Blueprint $table) {
            $table->increments('id_margin_penjamin');
            $table->unsignedInteger('id_penjamin');
            $table->string('jenisobat', 50);
            $table->double('margin_persen');

            $table->unique(['id_penjamin', 'jenisobat'], 'uq_margin_penjamin_jenis');
            $table->foreign('id_penjamin')->references('id_penjamin')->on('penjamin')->cascadeOnDelete();
        });

        Schema::create('harga_penjamin', function (Blueprint $table) {
            $table->increments('id_harga_penjamin');
            $table->unsignedInteger('id_penjamin');
            $table->string('kd_barang', 50);
            $table->double('harga');
            $table->string('keterangan', 255)->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedInteger('id_admin')->nullable();

            $table->unique(['id_penjamin', 'kd_barang'], 'uq_harga_penjamin_barang');
            $table->foreign('id_penjamin')->references('id_penjamin')->on('penjamin')->cascadeOnDelete();
        });

        $now = now();
        DB::table('penjamin')->insert([
            [
                'kd_penjamin' => 'UMUM', 'nm_penjamin' => 'Umum / Pribadi', 'jenis' => 'umum',
                'dasar_harga' => 'harga_jual', 'margin_persen' => 0, 'pembulatan' => 100, 'ditanggung_persen' => 0,
                'keterangan' => 'Mengikuti harga jual reguler di master barang', 'aktif' => true,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'kd_penjamin' => 'BPJS', 'nm_penjamin' => 'BPJS Kesehatan', 'jenis' => 'bpjs',
                'dasar_harga' => 'hpp', 'margin_persen' => 0, 'pembulatan' => 1, 'ditanggung_persen' => 100,
                'keterangan' => 'Obat ditanggung penuh (kapitasi/PRB); harga = HPP untuk pencatatan klaim', 'aktif' => true,
                'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        Schema::table('admin', function (Blueprint $table) {
            $table->string('mpenjamin', 1)->default('N')->after('mlokasi');
        });
        DB::table('admin')->where('akses_level', 'pemilik')->update(['mpenjamin' => 'Y']);
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn('mpenjamin');
        });
        Schema::dropIfExists('harga_penjamin');
        Schema::dropIfExists('margin_penjamin');
        Schema::dropIfExists('penjamin');
    }
};
