<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResepDetailBatch extends Model
{
    protected $table = 'resep_detail_batch';
    public $timestamps = false;

    protected $fillable = ['id_resep_detail', 'no_batch', 'exp_date', 'qty'];

    protected $casts = ['exp_date' => 'date', 'qty' => 'double'];
}
