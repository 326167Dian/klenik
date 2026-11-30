<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MODUL KLINIK - TAHAP 4: KASIR KLINIK
 *  - tagihan + tagihan_detail (gabungan tindakan + obat + biaya lain per kunjungan)
 *  - porsi penjamin -> piutang penjamin (status_klaim)
 *  - jenis_jurnal "Pendapatan Jasa Klinik" & "Pelunasan Klaim Penjamin", carabayar "PIUTANG PENJAMIN"
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan', function (Blueprint $table) {
            $table->increments('id_tagihan');
            $table->string('no_tagihan', 30)->unique();
            $table->unsignedInteger('id_kunjungan')->index();
            $table->unsignedInteger('id_pasien');
            $table->unsignedInteger('id_penjamin')->nullable();
            $table->double('subtotal_tindakan')->default(0);
            $table->double('subtotal_obat')->default(0);
            $table->double('subtotal_lain')->default(0);
            $table->double('diskon')->default(0);
            $table->string('alasan_diskon', 255)->nullable();
            $table->double('total')->default(0);
            $table->double('ditanggung_persen')->default(0);
            $table->double('ditanggung')->default(0);
            $table->double('dibayar_pasien')->default(0);
            $table->unsignedInteger('id_carabayar')->nullable();
            $table->double('bayar')->default(0);
            $table->double('kembalian')->default(0);
            $table->enum('status', ['lunas', 'batal'])->default('lunas');
            $table->enum('status_klaim', ['tidak_ada', 'belum', 'lunas'])->default('tidak_ada');
            $table->dateTime('tgl_klaim_lunas')->nullable();
            $table->string('ket_klaim', 255)->nullable();
            $table->dateTime('tgl_bayar');
            $table->unsignedInteger('shift')->default(0);
            $table->unsignedInteger('id_admin');
            $table->string('alasan_batal', 255)->nullable();
            $table->timestamps();

            $table->index(['status', 'tgl_bayar'], 'idx_tagihan_status_tgl');
            $table->index(['status_klaim', 'id_penjamin'], 'idx_tagihan_klaim');
        });

        Schema::create('tagihan_detail', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_tagihan');
            $table->enum('jenis', ['tindakan', 'obat', 'lain']);
            $table->string('ref', 50)->nullable();
            $table->string('uraian', 150);
            $table->double('qty')->default(1);
            $table->double('harga')->default(0);
            $table->double('subtotal')->default(0);

            $table->foreign('id_tagihan')->references('id_tagihan')->on('tagihan')->cascadeOnDelete();
        });

        // Jenis jurnal untuk pendapatan klinik (tipe 2 = pemasukan/kredit, mengikuti modul Jurnal Kas)
        foreach (['Pendapatan Jasa Klinik', 'Pelunasan Klaim Penjamin'] as $nama) {
            if (! DB::table('jenis_jurnal')->where('nm_jurnal', $nama)->exists()) {
                DB::table('jenis_jurnal')->insert(['nm_jurnal' => $nama, 'tipe' => 2]);
            }
        }
        // Cara bayar khusus nota obat yang (sebagian) ditanggung penjamin -> tidak ikut dihitung tutup shift
        // + cara bayar penanda nota RSP- yang belum dibayar di kasir klinik -> juga tidak ikut tutup shift
        foreach (['BELUM DIBAYAR' => 98, 'PIUTANG PENJAMIN' => 99] as $nama => $urut) {
            if (! DB::table('carabayar')->where('nm_carabayar', $nama)->exists()) {
                DB::table('carabayar')->insert(['nm_carabayar' => $nama, 'urutan' => $urut]);
            }
        }
        $idBelum = DB::table('carabayar')->where('nm_carabayar', 'BELUM DIBAYAR')->value('id_carabayar');
        DB::table('trkasir')->where('kd_trkasir', 'like', 'RSP-%')->where('dp_bayar', 0)->where('sisa_bayar', '>', 0)
            ->update(['id_carabayar' => $idBelum]);

        Schema::table('admin', function (Blueprint $table) {
            $table->string('kasirklinik', 1)->default('N')->after('farmasi');
        });
        DB::table('admin')->whereIn('akses_level', ['pemilik', 'apoteker'])->update(['kasirklinik' => 'Y']);
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn('kasirklinik');
        });
        Schema::dropIfExists('tagihan_detail');
        Schema::dropIfExists('tagihan');
    }
};
