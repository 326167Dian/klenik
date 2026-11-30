<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResepDetail extends Model
{
    protected $table = 'resep_detail';
    protected $primaryKey = 'id_resep_detail';
    public $timestamps = false;

    protected $fillable = ['id_resep', 'id_racikan', 'kd_barang', 'nm_barang', 'satuan', 'qty', 'signa', 'aturan', 'harga', 'subtotal'];

    protected $casts = ['qty' => 'double', 'harga' => 'double', 'subtotal' => 'double'];
}
