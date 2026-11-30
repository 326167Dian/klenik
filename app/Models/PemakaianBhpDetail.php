<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PemakaianBhpDetail extends Model
{
    protected $table = 'pemakaian_bhp_detail';
    protected $primaryKey = 'id_pemakaian_bhp_detail';
    public $timestamps = false;

    protected $fillable = [
        'id_pemakaian_bhp', 'kd_barang', 'nm_barang', 'satuan', 'no_batch', 'exp_date', 'qty', 'hpp', 'subtotal',
    ];

    protected $casts = [
        'exp_date' => 'date',
        'qty' => 'double',
        'hpp' => 'double',
        'subtotal' => 'double',
    ];
}
