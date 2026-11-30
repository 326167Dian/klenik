<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PemeriksaanTindakan extends Model
{
    protected $table = 'pemeriksaan_tindakan';
    public $timestamps = false;

    protected $fillable = ['id_pemeriksaan', 'id_tindakan', 'nm_tindakan', 'qty', 'tarif', 'subtotal', 'jasa_medis', 'keterangan'];

    protected $casts = ['qty' => 'double', 'tarif' => 'double', 'subtotal' => 'double', 'jasa_medis' => 'double'];
}
