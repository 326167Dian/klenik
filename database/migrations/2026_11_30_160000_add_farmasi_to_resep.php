<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MODUL KLINIK - TAHAP 3: FARMASI
 * Telaah (apoteker) -> penyiapan (stok keluar FEFO dari depo + nota penjualan "belum dibayar")
 * -> penyerahan & PIO (apoteker).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resep', function (Blueprint $table) {
            $table->enum('hasil_telaah', ['layak', 'perlu_konfirmasi'])->nullable()->after('catatan_dokter');
            $table->text('telaah')->nullable()->after('hasil_telaah');          // JSON checklist
            $table->string('catatan_telaah', 255)->nullable()->after('telaah');
            $table->unsignedInteger('id_admin_telaah')->nullable()->after('catatan_telaah');
            $table->dateTime('waktu_telaah')->nullable()->after('id_admin_telaah');
            $table->unsignedInteger('id_admin_siap')->nullable()->after('waktu_telaah');
            $table->dateTime('waktu_siap')->nullable()->after('id_admin_siap');
            $table->unsignedInteger('id_admin_serah')->nullable()->after('waktu_siap');
            $table->dateTime('waktu_serah')->nullable()->after('id_admin_serah');
            $table->string('nm_penerima', 100)->nullable()->after('waktu_serah');
            $table->string('hubungan_penerima', 50)->nullable()->after('nm_penerima');
            $table->text('pio')->nullable()->after('hubungan_penerima');        // JSON checklist PIO
            $table->string('alasan_batal', 255)->nullable()->after('pio');
            $table->double('total')->default(0)->after('alasan_batal');
        });

        Schema::table('resep_detail', function (Blueprint $table) {
            $table->double('qty_siap')->nullable()->after('qty');
            $table->string('catatan', 255)->nullable()->after('subtotal');
        });

        Schema::create('resep_detail_batch', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_resep_detail');
            $table->string('no_batch', 30)->default('-');
            $table->date('exp_date')->nullable();
            $table->double('qty');

            $table->foreign('id_resep_detail')->references('id_resep_detail')->on('resep_detail')->cascadeOnDelete();
        });

        Schema::table('admin', function (Blueprint $table) {
            $table->string('farmasi', 1)->default('N')->after('mklinis');
        });
        DB::table('admin')->whereIn('akses_level', ['pemilik', 'apoteker'])->update(['farmasi' => 'Y']);
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn('farmasi');
        });
        Schema::dropIfExists('resep_detail_batch');
        Schema::table('resep_detail', function (Blueprint $table) {
            $table->dropColumn(['qty_siap', 'catatan']);
        });
        Schema::table('resep', function (Blueprint $table) {
            $table->dropColumn(['hasil_telaah', 'telaah', 'catatan_telaah', 'id_admin_telaah', 'waktu_telaah', 'id_admin_siap',
                'waktu_siap', 'id_admin_serah', 'waktu_serah', 'nm_penerima', 'hubungan_penerima', 'pio', 'alasan_batal', 'total']);
        });
    }
};
