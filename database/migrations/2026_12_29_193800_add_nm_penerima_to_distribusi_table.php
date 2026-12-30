<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * id_admin_terima cuma mencatat akun yang login & klik konfirmasi -- belum tentu
     * itu orang yang benar-benar menerima fisik barangnya di lokasi tujuan (mis. apoteker
     * yang konfirmasi dari belakang meja, padahal yang terima barang staf lain). nm_penerima
     * menyimpan nama tertulis penerima fisik, sama pola dengan resep.nm_penerima
     * (lihat migration 2026_11_30_160000_add_farmasi_to_resep.php).
     */
    public function up(): void
    {
        Schema::table('distribusi', function (Blueprint $table) {
            $table->string('nm_penerima', 100)->nullable()->after('tgl_terima');
        });
    }

    public function down(): void
    {
        Schema::table('distribusi', function (Blueprint $table) {
            $table->dropColumn('nm_penerima');
        });
    }
};
