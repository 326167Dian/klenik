<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom tambahan pasien untuk migrasi dari eClinic:
 *  - catatan: catatan bebas (mis. isian "No. Dok. RM" di eClinic)
 *  - sumber : asal data, 'eclinic' untuk pasien pindahan; null = didaftarkan di aplikasi ini
 * Kolom bisa sudah dibuat lebih dulu oleh file SQL impor, karena itu dicek satu per satu.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pasien', 'catatan')) {
            Schema::table('pasien', fn (Blueprint $table) => $table->string('catatan', 500)->nullable()->after('alergi'));
        }
        if (! Schema::hasColumn('pasien', 'sumber')) {
            Schema::table('pasien', fn (Blueprint $table) => $table->string('sumber', 20)->nullable()->after('id_admin'));
        }
    }

    public function down(): void
    {
        Schema::table('pasien', fn (Blueprint $table) => $table->dropColumn(['catatan', 'sumber']));
    }
};
