<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResepDetail extends Model
{
    protected $table = 'resep_detail';
    protected $primaryKey = 'id_resep_detail';
    public $timestamps = false;

    protected $fillable = ['id_resep', 'id_racikan', 'kd_barang', 'nm_barang', 'satuan', 'qty', 'qty_siap', 'signa', 'aturan', 'harga', 'subtotal', 'catatan'];

    protected $casts = ['qty' => 'double', 'qty_siap' => 'double', 'harga' => 'double', 'subtotal' => 'double'];

    public function batch()
    {
        return $this->hasMany(ResepDetailBatch::class, 'id_resep_detail', 'id_resep_detail');
    }

    public function racikan()
    {
        return $this->belongsTo(ResepRacikan::class, 'id_racikan', 'id_racikan');
    }
}
