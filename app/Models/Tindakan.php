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

    protected $fillable = ['kd_tindakan', 'nm_tindakan', 'kategori', 'tarif', 'jasa_medis', 'id_paket_bhp', 'kode_icd9', 'aktif'];

    protected $casts = ['tarif' => 'double', 'jasa_medis' => 'double', 'aktif' => 'boolean'];

    public function paketBhp()
    {
        return $this->belongsTo(PaketBhp::class, 'id_paket_bhp', 'id_paket_bhp');
    }
}
