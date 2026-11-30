<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HargaPenjamin extends Model
{
    protected $table = 'harga_penjamin';
    protected $primaryKey = 'id_harga_penjamin';

    const CREATED_AT = null;

    protected $fillable = ['id_penjamin', 'kd_barang', 'harga', 'keterangan', 'id_admin'];

    protected $casts = ['harga' => 'double'];

    public function barang()
    {
        return $this->belongsTo(Product::class, 'kd_barang', 'kd_barang');
    }
}
