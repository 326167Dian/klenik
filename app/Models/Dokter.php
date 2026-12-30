<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dokter extends Model
{
    protected $table = 'dokter';
    protected $primaryKey = 'id_dokter';

    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $fillable = [
        'id_admin', 'nm_dokter', 'spesialisasi', 'no_sip', 'sip_sampai', 'no_str', 'id_poli', 'tlp', 'aktif',
    ];

    protected $casts = [
        'sip_sampai' => 'date',
        'aktif' => 'boolean',
    ];

    public function akun()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function poli()
    {
        return $this->belongsTo(Poli::class, 'id_poli', 'id_poli');
    }

    public function jadwal()
    {
        return $this->hasMany(JadwalDokter::class, 'id_dokter', 'id_dokter')->orderBy('hari')->orderBy('jam_mulai');
    }

    public function scopeAktif($q)
    {
        return $q->where('aktif', true);
    }

    public function sipHabis(): bool
    {
        return $this->sip_sampai !== null && $this->sip_sampai->isPast();
    }

    /** Dokter yang praktik di poli pada hari tsb (berdasarkan jadwal), atau semua dokter poli bila tidak ada jadwal sama sekali. */
    public static function praktikHari(int $idPoli, int $hari)
    {
        // Jadwal milik dokter yang sudah dinonaktifkan (mis. akun uji coba) sengaja tidak
        // dihitung di sini -- kalau dihitung, satu jadwal "sampah" bisa memaksa poli itu
        // masuk mode "wajib jadwal" dan membuat dokter aktif lain yang belum sempat diisi
        // jadwalnya ikut hilang dari pendaftaran setiap hari.
        $adaJadwal = JadwalDokter::where('id_poli', $idPoli)
            ->whereHas('dokter', fn ($d) => $d->aktif())
            ->exists();

        return static::aktif()
            ->when($adaJadwal,
                fn ($q) => $q->whereHas('jadwal', fn ($j) => $j->where('id_poli', $idPoli)->where('hari', $hari)),
                fn ($q) => $q->where('id_poli', $idPoli))
            ->with(['jadwal' => fn ($j) => $j->where('id_poli', $idPoli)->where('hari', $hari)])
            ->orderBy('nm_dokter')
            ->get();
    }
}
