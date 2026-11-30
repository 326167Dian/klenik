<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * admin.akses_level semula cuma enum('pemilik','petugas'). Permintaan user: tambah
     * role 'apoteker' supaya bisa dibuatkan akun operator dengan level tsb lewat
     * halaman Inventory > Operator (lihat InventoryAdminController).
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE admin MODIFY akses_level ENUM('pemilik','petugas','apoteker') NOT NULL DEFAULT 'petugas'");
    }

    public function down(): void
    {
        // Turunkan akun apoteker ke petugas dulu supaya tidak truncated error saat enum dipersempit lagi.
        DB::table('admin')->where('akses_level', 'apoteker')->update(['akses_level' => 'petugas']);

        DB::statement("ALTER TABLE admin MODIFY akses_level ENUM('pemilik','petugas') NOT NULL DEFAULT 'petugas'");
    }
};
