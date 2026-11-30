<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarginPenjamin extends Model
{
    protected $table = 'margin_penjamin';
    protected $primaryKey = 'id_margin_penjamin';
    public $timestamps = false;

    protected $fillable = ['id_penjamin', 'jenisobat', 'margin_persen'];

    protected $casts = ['margin_persen' => 'double'];
}
