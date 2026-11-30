<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Lokasi bawaan + saldo awal:
 *  - GDG  Gudang Farmasi              (default_masuk)
 *  - FRJ  Depo Farmasi Rawat Jalan    (default_keluar)
 * Seluruh barang.stok_barang yang ada saat ini dipindahkan sebagai saldo awal
 * ke Gudang Farmasi (no_batch '-'). Selanjutnya bisa dipindah ke depo lewat
 * modul Distribusi (poin 2).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (! DB::table('lokasi')->where('kd_lokasi', 'GDG')->exists()) {
            DB::table('lokasi')->insert([
                'kd_lokasi' => 'GDG',
                'nm_lokasi' => 'Gudang Farmasi',
                'jenis' => 'gudang',
                'keterangan' => 'Gudang utama, tujuan penerimaan barang dari PBF',
                'default_masuk' => true,
                'default_keluar' => false,
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (! DB::table('lokasi')->where('kd_lokasi', 'FRJ')->exists()) {
            DB::table('lokasi')->insert([
                'kd_lokasi' => 'FRJ',
                'nm_lokasi' => 'Depo Farmasi Rawat Jalan',
                'jenis' => 'depo',
                'keterangan' => 'Sumber stok penjualan kasir & penyerahan resep',
                'default_masuk' => false,
                'default_keluar' => true,
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $idGudang = DB::table('lokasi')->where('kd_lokasi', 'GDG')->value('id_lokasi');

        DB::statement("
            INSERT INTO stok_lokasi (id_lokasi, kd_barang, no_batch, exp_date, qty, updated_at)
            SELECT ?, CAST(b.kd_barang AS CHAR), '-', NULL, b.stok_barang, ?
            FROM barang b
            WHERE b.stok_barang > 0
              AND NOT EXISTS (
                  SELECT 1 FROM stok_lokasi s WHERE s.kd_barang = CAST(b.kd_barang AS CHAR)
              )
        ", [$idGudang, $now]);
    }

    public function down(): void
    {
        DB::table('stok_lokasi')->delete();
        DB::table('lokasi')->whereIn('kd_lokasi', ['GDG', 'FRJ'])->delete();
    }
};
