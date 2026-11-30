<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistribusiBatch extends Model
{
    protected $table = 'distribusi_batch';
    protected $primaryKey = 'id_distribusi_batch';
    public $timestamps = false;

    protected $fillable = ['id_distribusi_detail', 'no_batch', 'exp_date', 'qty'];

    protected $casts = [
        'exp_date' => 'date',
        'qty' => 'double',
    ];
}
