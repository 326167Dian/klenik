<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResepRacikan extends Model
{
    protected $table = 'resep_racikan';
    protected $primaryKey = 'id_racikan';
    public $timestamps = false;

    public const BENTUK = ['puyer' => 'Puyer', 'kapsul' => 'Kapsul', 'salep' => 'Salep/Krim', 'sirup' => 'Sirup', 'lainnya' => 'Lainnya'];

    protected $fillable = ['id_resep', 'nm_racikan', 'bentuk', 'jumlah', 'signa', 'aturan'];

    public function bahan()
    {
        return $this->hasMany(ResepDetail::class, 'id_racikan', 'id_racikan');
    }
}
