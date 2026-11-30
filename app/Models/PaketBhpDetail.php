<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaketBhpDetail extends Model
{
    protected $table = 'paket_bhp_detail';
    protected $primaryKey = 'id_paket_bhp_detail';
    public $timestamps = false;

    protected $fillable = ['id_paket_bhp', 'kd_barang', 'qty'];

    protected $casts = ['qty' => 'double'];

    public function barang()
    {
        return $this->belongsTo(Product::class, 'kd_barang', 'kd_barang');
    }
}
