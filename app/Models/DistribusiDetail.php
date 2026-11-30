<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistribusiDetail extends Model
{
    protected $table = 'distribusi_detail';
    protected $primaryKey = 'id_distribusi_detail';
    public $timestamps = false;

    protected $fillable = [
        'id_distribusi', 'kd_barang', 'nm_barang', 'satuan', 'qty_minta', 'qty_kirim', 'keterangan',
    ];

    protected $casts = [
        'qty_minta' => 'double',
        'qty_kirim' => 'double',
    ];

    public function distribusi()
    {
        return $this->belongsTo(Distribusi::class, 'id_distribusi', 'id_distribusi');
    }

    public function batch()
    {
        return $this->hasMany(DistribusiBatch::class, 'id_distribusi_detail', 'id_distribusi_detail');
    }
}
