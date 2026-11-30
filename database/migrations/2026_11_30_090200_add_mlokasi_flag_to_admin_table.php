<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->string('mlokasi', 1)->default('N')->after('mbarang');
        });

        // Pemilik langsung diberi akses modul Lokasi Stok.
        DB::table('admin')->where('akses_level', 'pemilik')->update(['mlokasi' => 'Y']);
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn('mlokasi');
        });
    }
};
