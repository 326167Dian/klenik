<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PemeriksaanTindakan extends Model
{
    protected $table = 'pemeriksaan_tindakan';
    public $timestamps = false;

    protected $fillable = ['id_pemeriksaan', 'id_tindakan', 'nm_tindakan', 'qty', 'tarif', 'tarif_standar', 'subtotal', 'jasa_sarana', 'jasa_pelayanan', 'jasa_medis', 'jasa_bidan', 'jasa_perawat', 'keterangan',
        'alasan_tarif', 'id_admin_input', 'waktu_input'];

    protected $casts = [
        'qty' => 'double', 'tarif' => 'double', 'tarif_standar' => 'double', 'waktu_input' => 'datetime', 'subtotal' => 'double', 'jasa_sarana' => 'double', 'jasa_pelayanan' => 'double',
        'jasa_medis' => 'double', 'jasa_bidan' => 'double', 'jasa_perawat' => 'double',
    ];
}
