<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PemeriksaanDiagnosa extends Model
{
    protected $table = 'pemeriksaan_diagnosa';
    public $timestamps = false;

    protected $fillable = ['id_pemeriksaan', 'kode_icd', 'nm_diagnosa', 'jenis', 'kasus'];
}
