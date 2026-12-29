<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Komponen tarif seperti di eClinic: jasa sarana, pelayanan, dokter, bidan, perawat.
 *  - jasa dokter tetap memakai kolom lama `jasa_medis` (dasar pembayaran jasa medis dokter)
 *  - tarif = jumlah kelima komponen
 *  - di pemeriksaan_tindakan nilainya dibekukan saat dokter mencatat tindakan (sudah dikali qty)
 * Kolom bisa sudah dibuat lebih dulu oleh file SQL impor, karena itu dicek satu per satu.
 */
return new class extends Migration
{
    private const KOLOM = ['jasa_sarana', 'jasa_pelayanan', 'jasa_bidan', 'jasa_perawat'];

    public function up(): void
    {
        foreach (['tindakan', 'pemeriksaan_tindakan'] as $tabel) {
            foreach (self::KOLOM as $kolom) {
                if (! Schema::hasColumn($tabel, $kolom)) {
                    Schema::table($tabel, fn (Blueprint $table) => $table->double($kolom)->default(0));
                }
            }
        }
        if (! Schema::hasColumn('tindakan', 'tipe')) {
            Schema::table('tindakan', fn (Blueprint $table) => $table->string('tipe', 20)->default('REGULER')->after('kategori'));
        }

        // Data lama: sisa tarif di luar jasa dokter dianggap jasa sarana.
        $kosong = 'jasa_sarana = 0 AND jasa_pelayanan = 0 AND jasa_bidan = 0 AND jasa_perawat = 0';
        DB::statement("UPDATE tindakan SET jasa_sarana = tarif - jasa_medis WHERE $kosong AND tarif > jasa_medis");
        DB::statement("UPDATE pemeriksaan_tindakan SET jasa_sarana = subtotal - jasa_medis WHERE $kosong AND subtotal > jasa_medis");
    }

    public function down(): void
    {
        Schema::table('pemeriksaan_tindakan', fn (Blueprint $table) => $table->dropColumn(self::KOLOM));
        Schema::table('tindakan', fn (Blueprint $table) => $table->dropColumn([...self::KOLOM, 'tipe']));
    }
};
