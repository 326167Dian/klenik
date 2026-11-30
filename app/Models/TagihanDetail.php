<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TagihanDetail extends Model
{
    protected $table = 'tagihan_detail';
    public $timestamps = false;

    protected $fillable = ['id_tagihan', 'jenis', 'ref', 'uraian', 'qty', 'harga', 'subtotal'];

    protected $casts = ['qty' => 'double', 'harga' => 'double', 'subtotal' => 'double'];
}
