<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MODUL KLINIK - TAHAP 5: LAPORAN KLINIK & JASA MEDIS
 *  - pemeriksaan_tindakan.jasa_medis (dibekukan saat dokter mencatat tindakan, seperti tarif)
 *  - bayar_jasa_medis (+detail per tagihan) -> pengeluaran Jurnal Kas "Pembayaran Jasa Medis"
 *  - flag admin: lapklinik, jasamedis
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemeriksaan_tindakan', function (Blueprint $table) {
            $table->double('jasa_medis')->default(0)->after('subtotal');
        });
        // isi data lama dari master tindakan
        DB::statement('UPDATE pemeriksaan_tindakan pt JOIN tindakan t ON t.id_tindakan = pt.id_tindakan SET pt.jasa_medis = ROUND(pt.qty * t.jasa_medis, 2)');

        Schema::create('bayar_jasa_medis', function (Blueprint $table) {
            $table->increments('id_bayar');
            $table->string('no_bayar', 30)->unique();
            $table->unsignedInteger('id_dokter');
            $table->date('tgl_awal');
            $table->date('tgl_akhir');
            $table->unsignedInteger('jml_tagihan')->default(0);
            $table->double('total_jasa')->default(0);
            $table->double('potongan')->default(0);
            $table->string('ket_potongan', 255)->nullable();
            $table->double('dibayar')->default(0);
            $table->string('carabayar', 8)->default('TUNAI');
            $table->string('keterangan', 255)->nullable();
            $table->enum('status', ['dibayar', 'batal'])->default('dibayar');
            $table->string('alasan_batal', 255)->nullable();
            $table->dateTime('tgl_bayar');
            $table->unsignedInteger('id_admin');
            $table->timestamps();

            $table->index(['id_dokter', 'status'], 'idx_bjm_dokter');
        });

        Schema::create('bayar_jasa_medis_detail', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_bayar');
            $table->unsignedInteger('id_tagihan');
            $table->double('nilai')->default(0);

            $table->foreign('id_bayar')->references('id_bayar')->on('bayar_jasa_medis')->cascadeOnDelete();
            $table->unique('id_tagihan', 'uq_bjmd_tagihan'); // satu tagihan hanya sekali dibayarkan jasanya
        });

        if (! DB::table('jenis_jurnal')->where('nm_jurnal', 'Pembayaran Jasa Medis')->exists()) {
            DB::table('jenis_jurnal')->insert(['nm_jurnal' => 'Pembayaran Jasa Medis', 'tipe' => 1]); // tipe 1 = pengeluaran
        }

        Schema::table('admin', function (Blueprint $table) {
            $table->string('lapklinik', 1)->default('N')->after('kasirklinik');
            $table->string('jasamedis', 1)->default('N')->after('lapklinik');
        });
        DB::table('admin')->whereIn('akses_level', ['pemilik', 'apoteker'])->update(['lapklinik' => 'Y', 'jasamedis' => 'Y']);
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn(['lapklinik', 'jasamedis']);
        });
        Schema::dropIfExists('bayar_jasa_medis_detail');
        Schema::dropIfExists('bayar_jasa_medis');
        Schema::table('pemeriksaan_tindakan', function (Blueprint $table) {
            $table->dropColumn('jasa_medis');
        });
    }
};
