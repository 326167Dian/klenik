<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pemeriksaan extends Model
{
    protected $table = 'pemeriksaan';
    protected $primaryKey = 'id_pemeriksaan';

    public const STATUS_PULANG = [
        'pulang' => 'Pulang / berobat jalan',
        'kontrol' => 'Kontrol ulang',
        'rujuk' => 'Rujuk ke FKRTL',
        'rawat_inap' => 'Rawat inap',
    ];

    protected $fillable = [
        'id_kunjungan', 'id_pasien', 'id_dokter', 'td_sistol', 'td_diastol', 'nadi', 'rr', 'suhu', 'spo2', 'bb', 'tb',
        'lingkar_perut', 'id_admin_ttv', 'waktu_ttv', 'subjektif', 'objektif', 'asesmen', 'plan', 'edukasi',
        'status_pulang', 'tgl_kontrol', 'rujuk_ke', 'selesai', 'waktu_selesai',
    ];

    protected $casts = [
        'waktu_ttv' => 'datetime',
        'waktu_selesai' => 'datetime',
        'tgl_kontrol' => 'date',
        'selesai' => 'boolean',
        'suhu' => 'float',
        'bb' => 'float',
        'tb' => 'float',
        'lingkar_perut' => 'float',
    ];

    public function kunjungan()
    {
        return $this->belongsTo(Kunjungan::class, 'id_kunjungan', 'id_kunjungan');
    }

    public function dokter()
    {
        return $this->belongsTo(Dokter::class, 'id_dokter', 'id_dokter');
    }

    public function diagnosa()
    {
        return $this->hasMany(PemeriksaanDiagnosa::class, 'id_pemeriksaan', 'id_pemeriksaan')->orderByRaw("FIELD(jenis, 'primer', 'sekunder')");
    }

    public function tindakan()
    {
        return $this->hasMany(PemeriksaanTindakan::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }

    public function resep()
    {
        return $this->hasOne(Resep::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }

    public function petugasTtv()
    {
        return $this->belongsTo(Admin::class, 'id_admin_ttv', 'id_admin');
    }

    public function imt(): ?float
    {
        return ($this->bb && $this->tb) ? round($this->bb / (($this->tb / 100) ** 2), 1) : null;
    }

    public function td(): ?string
    {
        return ($this->td_sistol && $this->td_diastol) ? "{$this->td_sistol}/{$this->td_diastol}" : null;
    }
}
