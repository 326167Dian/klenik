<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MODE PENYALINAN tahap 2: perawat menyalin SOAP/diagnosa dari buku status dan surat dari surat kertas;
 * dokter menyetujui hasil salinannya.
 */
return new class extends Migration
{
    private const KOLOM = [
        'pemeriksaan' => ['id_admin_salin' => 'int', 'waktu_salin' => 'waktu', 'id_admin_verif' => 'int', 'waktu_verif' => 'waktu'],
        'surat_medis' => ['id_admin_salin' => 'int', 'no_surat_kertas' => 'teks'], // id_admin_salin terisi = salinan surat kertas
    ];

    public function up(): void
    {
        foreach (self::KOLOM as $tabel => $kolom) {
            foreach ($kolom as $nama => $tipe) {
                if (Schema::hasColumn($tabel, $nama)) {
                    continue;
                }
                Schema::table($tabel, fn (Blueprint $t) => match ($tipe) {
                    'int' => $t->unsignedInteger($nama)->nullable(),
                    'waktu' => $t->dateTime($nama)->nullable(),
                    'teks' => $t->string($nama, 50)->nullable(),
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::KOLOM as $tabel => $kolom) {
            Schema::table($tabel, fn (Blueprint $t) => $t->dropColumn(array_keys($kolom)));
        }
    }
};
