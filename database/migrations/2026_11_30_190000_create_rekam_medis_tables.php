<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MODUL KLINIK - TAHAP 6: RIWAYAT REKAM MEDIS
 *  - surat_medis   : surat keterangan sakit / sehat / rujukan (dibuat dokter dari kunjungan)
 *  - log_akses_rm  : jejak siapa membuka / mencetak rekam medis pasien
 *  - flag admin    : rekammedis (default Y untuk pemilik, dokter, perawat)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_medis', function (Blueprint $table) {
            $table->increments('id_surat');
            $table->string('no_surat', 30)->unique();
            $table->enum('jenis', ['sakit', 'sehat', 'rujukan']);
            $table->unsignedInteger('id_kunjungan');
            $table->unsignedInteger('id_pasien');
            $table->unsignedInteger('id_dokter');
            $table->date('tgl_surat');
            // sakit
            $table->date('tgl_mulai')->nullable();
            $table->unsignedSmallInteger('lama_hari')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->boolean('tampil_diagnosa')->default(false);
            // sehat
            $table->string('keperluan', 150)->nullable();
            // rujukan
            $table->string('tujuan', 150)->nullable();
            $table->string('poli_tujuan', 100)->nullable();
            $table->text('alasan_rujuk')->nullable();
            $table->text('catatan')->nullable();
            $table->enum('status', ['aktif', 'batal'])->default('aktif');
            $table->string('alasan_batal', 255)->nullable();
            $table->unsignedInteger('id_admin');
            $table->timestamps();

            $table->index(['id_pasien', 'jenis'], 'idx_surat_pasien');
            $table->foreign('id_kunjungan')->references('id_kunjungan')->on('kunjungan')->restrictOnDelete();
        });

        Schema::create('log_akses_rm', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_pasien');
            $table->unsignedInteger('id_kunjungan')->nullable();
            $table->unsignedInteger('id_admin');
            $table->string('aksi', 30); // lihat | cetak_resume | surat
            $table->string('ip', 45)->nullable();
            $table->dateTime('waktu');

            $table->index(['id_pasien', 'waktu'], 'idx_logrm_pasien');
        });

        Schema::table('admin', function (Blueprint $table) {
            $table->string('rekammedis', 1)->default('N')->after('jasamedis');
        });
        DB::table('admin')->whereIn('akses_level', ['pemilik', 'dokter', 'perawat'])->update(['rekammedis' => 'Y']);
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn('rekammedis');
        });
        Schema::dropIfExists('log_akses_rm');
        Schema::dropIfExists('surat_medis');
    }
};
