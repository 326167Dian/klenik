<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturDetail extends Model
{
    protected $table = 'retur_detail';
    protected $primaryKey = 'id_retur_detail';
    public $timestamps = false;

    protected $fillable = [
        'id_retur', 'kd_barang', 'nm_barang', 'satuan', 'no_batch', 'exp_date', 'qty',
        'harga', 'subtotal', 'id_dtrkasir_asal', 'modal', 'keterangan',
    ];

    protected $casts = [
        'exp_date' => 'date',
        'qty' => 'double',
        'harga' => 'double',
        'subtotal' => 'double',
        'modal' => 'double',
    ];
}
