<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Distribusi extends Model
{
    protected $table = 'distribusi';
    protected $primaryKey = 'id_distribusi';

    public const STATUS = [
        'diajukan' => ['Diajukan', 'warning'],
        'dikirim' => ['Dikirim', 'info'],
        'diterima' => ['Diterima', 'success'],
        'ditolak' => ['Ditolak', 'danger'],
        'batal' => ['Batal', 'secondary'],
    ];

    protected $fillable = [
        'no_distribusi', 'tgl_distribusi', 'id_lokasi_asal', 'id_lokasi_tujuan', 'status', 'catatan',
        'id_admin_buat', 'id_admin_kirim', 'tgl_kirim', 'id_admin_terima', 'tgl_terima', 'nm_penerima',
        'id_admin_tolak', 'tgl_tolak', 'alasan_tolak',
    ];

    protected $casts = [
        'tgl_distribusi' => 'date',
        'tgl_kirim' => 'datetime',
        'tgl_terima' => 'datetime',
        'tgl_tolak' => 'datetime',
    ];

    public function asal()
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi_asal', 'id_lokasi');
    }

    public function tujuan()
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi_tujuan', 'id_lokasi');
    }

    public function detail()
    {
        return $this->hasMany(DistribusiDetail::class, 'id_distribusi', 'id_distribusi');
    }

    public function pembuat()
    {
        return $this->belongsTo(Admin::class, 'id_admin_buat', 'id_admin');
    }

    public function pengirim()
    {
        return $this->belongsTo(Admin::class, 'id_admin_kirim', 'id_admin');
    }

    public function penerima()
    {
        return $this->belongsTo(Admin::class, 'id_admin_terima', 'id_admin');
    }

    public function penolak()
    {
        return $this->belongsTo(Admin::class, 'id_admin_tolak', 'id_admin');
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusWarna(): string
    {
        return self::STATUS[$this->status][1] ?? 'secondary';
    }

    /** DST-YYYYMMDD-001 */
    public static function nomorBaru(): string
    {
        $prefix = 'DST-' . now()->format('Ymd') . '-';
        $terakhir = DB::table('distribusi')->where('no_distribusi', 'like', $prefix . '%')
            ->lockForUpdate()->max('no_distribusi');
        $urut = $terakhir ? ((int) substr($terakhir, -3)) + 1 : 1;

        return $prefix . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }
}
