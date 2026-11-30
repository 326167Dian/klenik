<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lokasi extends Model
{
    protected $table = 'lokasi';
    protected $primaryKey = 'id_lokasi';

    public const JENIS = [
        'gudang' => 'Gudang',
        'depo' => 'Depo Farmasi',
        'ruangan' => 'Ruangan / Unit Layanan',
    ];

    protected $fillable = [
        'kd_lokasi',
        'nm_lokasi',
        'jenis',
        'keterangan',
        'default_masuk',
        'default_keluar',
        'aktif',
    ];

    protected $casts = [
        'default_masuk' => 'boolean',
        'default_keluar' => 'boolean',
        'aktif' => 'boolean',
    ];

    public function stok()
    {
        return $this->hasMany(StokLokasi::class, 'id_lokasi', 'id_lokasi');
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public static function defaultMasuk(): ?self
    {
        return static::aktif()->where('default_masuk', true)->first();
    }

    public static function defaultKeluar(): ?self
    {
        return static::aktif()->where('default_keluar', true)->first();
    }
}
