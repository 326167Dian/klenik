<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaketBhp extends Model
{
    protected $table = 'paket_bhp';
    protected $primaryKey = 'id_paket_bhp';

    protected $fillable = ['nm_paket', 'keterangan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function detail()
    {
        return $this->hasMany(PaketBhpDetail::class, 'id_paket_bhp', 'id_paket_bhp');
    }
}
