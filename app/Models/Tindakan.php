<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tindakan extends Model
{
    protected $table = 'tindakan';
    protected $primaryKey = 'id_tindakan';

    public const KATEGORI = [
        'konsultasi' => 'Konsultasi',
        'tindakan' => 'Tindakan Medis',
        'laboratorium' => 'Laboratorium Sederhana',
        'lainnya' => 'Lainnya',
    ];

    /** Komponen tarif (sama dengan eClinic). Tarif = jumlah semuanya; jasa_medis = jasa dokter. */
    public const KOMPONEN = [
        'jasa_sarana' => 'Jasa Sarana',
        'jasa_pelayanan' => 'Jasa Pelayanan',
        'jasa_medis' => 'Jasa Dokter',
        'jasa_bidan' => 'Jasa Bidan',
        'jasa_perawat' => 'Jasa Perawat',
    ];

    protected $fillable = [
        'kd_tindakan', 'nm_tindakan', 'kategori', 'tipe', 'tarif', 'jasa_sarana', 'jasa_pelayanan', 'jasa_medis',
        'jasa_bidan', 'jasa_perawat', 'id_paket_bhp', 'kode_icd9', 'aktif',
    ];

    protected $casts = [
        'tarif' => 'double', 'jasa_sarana' => 'double', 'jasa_pelayanan' => 'double', 'jasa_medis' => 'double',
        'jasa_bidan' => 'double', 'jasa_perawat' => 'double', 'aktif' => 'boolean',
    ];

    /**
     * Pecah tarif yang benar-benar dipakai menjadi kelima komponen (sudah dikali qty).
     * Selisih terhadap tarif standar masuk ke jasa dokter. Bila tarif turun, jasa dokter berkurang lebih dulu,
     * baru komponen lain secara proporsional. Tindakan di luar daftar ($m = null) seluruhnya jasa dokter.
     *
     * @return array<string, float>
     */
    public static function pecahTarif(?self $m, float $tarif, float $qty): array
    {
        $k = [];
        foreach (array_keys(self::KOMPONEN) as $kolom) {
            $k[$kolom] = (float) ($m?->{$kolom} ?? 0);
        }

        $k['jasa_medis'] += $tarif - array_sum($k);
        if ($k['jasa_medis'] < 0) {
            $k['jasa_medis'] = 0.0;
            $lain = array_sum($k);
            $k = array_map(fn ($n) => $lain > 0 ? $n * $tarif / $lain : 0.0, $k);
        }

        return array_map(fn ($n) => round($n * $qty, 2), $k);
    }

    public function paketBhp()
    {
        return $this->belongsTo(PaketBhp::class, 'id_paket_bhp', 'id_paket_bhp');
    }
}
