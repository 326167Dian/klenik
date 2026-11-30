<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokLokasi extends Model
{
    protected $table = 'stok_lokasi';
    protected $primaryKey = 'id_stok_lokasi';

    const CREATED_AT = null;

    protected $fillable = [
        'id_lokasi',
        'kd_barang',
        'no_batch',
        'exp_date',
        'qty',
    ];

    protected $casts = [
        'qty' => 'double',
        'exp_date' => 'date',
    ];

    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi', 'id_lokasi');
    }

    public function barang()
    {
        return $this->belongsTo(Product::class, 'kd_barang', 'kd_barang');
    }
}
