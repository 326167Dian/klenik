<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Poli extends Model
{
    protected $table = 'poli';
    protected $primaryKey = 'id_poli';

    protected $fillable = ['kd_poli', 'nm_poli', 'kode_antrian', 'id_lokasi_depo', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function depo()
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi_depo', 'id_lokasi');
    }

    public function dokter()
    {
        return $this->hasMany(Dokter::class, 'id_poli', 'id_poli');
    }

    public function scopeAktif($q)
    {
        return $q->where('aktif', true);
    }
}
