<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penjamin extends Model
{
    protected $table = 'penjamin';
    protected $primaryKey = 'id_penjamin';

    public const JENIS = [
        'umum' => 'Umum / Pribadi',
        'bpjs' => 'BPJS Kesehatan',
        'asuransi' => 'Asuransi Swasta',
        'perusahaan' => 'Perusahaan / Kontrak',
    ];

    public const DASAR = [
        'harga_jual' => 'Harga Jual Reguler',
        'hpp' => 'HPP (Harga Pokok)',
        'hna' => 'HNA',
    ];

    protected $fillable = [
        'kd_penjamin', 'nm_penjamin', 'jenis', 'dasar_harga', 'margin_persen', 'pembulatan',
        'ditanggung_persen', 'no_kontrak', 'kontrak_sampai', 'kontak', 'keterangan', 'aktif',
    ];

    protected $casts = [
        'margin_persen' => 'double',
        'ditanggung_persen' => 'double',
        'pembulatan' => 'integer',
        'kontrak_sampai' => 'date',
        'aktif' => 'boolean',
    ];

    public function margin()
    {
        return $this->hasMany(MarginPenjamin::class, 'id_penjamin', 'id_penjamin');
    }

    public function hargaKhusus()
    {
        return $this->hasMany(HargaPenjamin::class, 'id_penjamin', 'id_penjamin');
    }

    public function scopeAktif($q)
    {
        return $q->where('aktif', true);
    }

    public function kontrakHabis(): bool
    {
        return $this->kontrak_sampai !== null && $this->kontrak_sampai->isPast();
    }
}
