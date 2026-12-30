<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MODE PENYALINAN (per klinik, bawaan: tidak aktif).
 * Untuk klinik yang dokternya menulis di buku status & resep kertas: kasir menyalin tindakan (tarif bisa diubah
 * sesuai tulisan dokter) dan resep, lalu menerima pembayaran.
 */
return new class extends Migration
{
    private const KOLOM = [
        'pemeriksaan_tindakan' => ['tarif_standar', 'alasan_tarif', 'id_admin_input', 'waktu_input'],
        'resep' => ['id_admin_input', 'id_admin_catat_serah'],
    ];

    public function up(): void
    {
        Schema::table('pemeriksaan_tindakan', function (Blueprint $table) {
            if (! Schema::hasColumn('pemeriksaan_tindakan', 'tarif_standar')) {
                $table->double('tarif_standar')->nullable()->after('tarif'); // null = tidak ada di daftar tarif
            }
            if (! Schema::hasColumn('pemeriksaan_tindakan', 'alasan_tarif')) {
                $table->string('alasan_tarif', 255)->nullable();
            }
            if (! Schema::hasColumn('pemeriksaan_tindakan', 'id_admin_input')) {
                $table->unsignedInteger('id_admin_input')->nullable(); // terisi = disalin kasir
            }
            if (! Schema::hasColumn('pemeriksaan_tindakan', 'waktu_input')) {
                $table->dateTime('waktu_input')->nullable();
            }
        });

        Schema::table('resep', function (Blueprint $table) {
            if (! Schema::hasColumn('resep', 'id_admin_input')) {
                $table->unsignedInteger('id_admin_input')->nullable(); // terisi = disalin dari resep kertas
            }
            if (! Schema::hasColumn('resep', 'id_admin_catat_serah')) {
                $table->unsignedInteger('id_admin_catat_serah')->nullable(); // akun yang mencatat penyerahan
            }
        });

        if (! DB::table('fitur')->where('fitur', 'Mode Penyalinan')->exists()) {
            DB::table('fitur')->insert(['fitur' => 'Mode Penyalinan', 'acc' => 'N']);
        }
    }

    public function down(): void
    {
        DB::table('fitur')->where('fitur', 'Mode Penyalinan')->delete();
        foreach (self::KOLOM as $tabel => $kolom) {
            Schema::table($tabel, fn (Blueprint $table) => $table->dropColumn($kolom));
        }
    }
};
