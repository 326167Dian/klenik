<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * icd10.induk = kelompok penyakit ("Diagnosa Induk" di eClinic).
 * Kolom bisa sudah dibuat lebih dulu oleh file SQL impor, karena itu dicek dulu.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('icd10', 'induk')) {
            Schema::table('icd10', fn (Blueprint $table) => $table->string('induk', 255)->nullable()->after('nama_en'));
        }
    }

    public function down(): void
    {
        Schema::table('icd10', fn (Blueprint $table) => $table->dropColumn('induk'));
    }
};
