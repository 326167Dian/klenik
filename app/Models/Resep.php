<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Resep extends Model
{
    protected $table = 'resep';
    protected $primaryKey = 'id_resep';

    public const STATUS = [
        'draft' => ['Draft', 'secondary'],
        'dikirim' => ['Menunggu Farmasi', 'warning'],
        'ditelaah' => ['Ditelaah', 'info'],
        'disiapkan' => ['Disiapkan', 'primary'],
        'diserahkan' => ['Diserahkan', 'success'],
        'batal' => ['Batal', 'dark'],
    ];

    protected $fillable = [
        'no_resep', 'id_kunjungan', 'id_pemeriksaan', 'id_pasien', 'id_dokter', 'id_lokasi_depo', 'id_penjamin',
        'tgl_resep', 'status', 'catatan_dokter',
    ];

    protected $casts = ['tgl_resep' => 'datetime'];

    public function detail()
    {
        return $this->hasMany(ResepDetail::class, 'id_resep', 'id_resep');
    }

    public function racikan()
    {
        return $this->hasMany(ResepRacikan::class, 'id_resep', 'id_resep');
    }

    public function pasien()
    {
        return $this->belongsTo(Pasien::class, 'id_pasien', 'id_pasien');
    }

    public function dokter()
    {
        return $this->belongsTo(Dokter::class, 'id_dokter', 'id_dokter');
    }

    public function kunjungan()
    {
        return $this->belongsTo(Kunjungan::class, 'id_kunjungan', 'id_kunjungan');
    }

    public function depo()
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi_depo', 'id_lokasi');
    }

    public function penjamin()
    {
        return $this->belongsTo(Penjamin::class, 'id_penjamin', 'id_penjamin');
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusWarna(): string
    {
        return self::STATUS[$this->status][1] ?? 'secondary';
    }

    /** RSP-YYYYMMDD-001 */
    public static function nomorBaru(): string
    {
        $prefix = 'RSP-' . now()->format('Ymd') . '-';
        $terakhir = DB::table('resep')->where('no_resep', 'like', $prefix . '%')->lockForUpdate()->max('no_resep');

        return $prefix . str_pad((string) ($terakhir ? ((int) substr($terakhir, -3)) + 1 : 1), 3, '0', STR_PAD_LEFT);
    }
}
