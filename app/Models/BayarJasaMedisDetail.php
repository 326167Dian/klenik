<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BayarJasaMedisDetail extends Model
{
    protected $table = 'bayar_jasa_medis_detail';
    public $timestamps = false;

    protected $fillable = ['id_bayar', 'id_tagihan', 'nilai'];

    protected $casts = ['nilai' => 'double'];

    public function tagihan()
    {
        return $this->belongsTo(Tagihan::class, 'id_tagihan', 'id_tagihan');
    }
}
