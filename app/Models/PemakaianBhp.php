<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PemakaianBhp extends Model
{
    protected $table = 'pemakaian_bhp';
    protected $primaryKey = 'id_pemakaian_bhp';

    protected $fillable = [
        'no_pemakaian', 'tgl_pemakaian', 'id_lokasi', 'id_paket_bhp', 'nm_tindakan', 'no_rm', 'nm_pasien',
        'keterangan', 'total_hpp', 'status', 'id_admin', 'id_admin_batal', 'tgl_batal', 'alasan_batal',
    ];

    protected $casts = [
        'tgl_pemakaian' => 'datetime',
        'tgl_batal' => 'datetime',
        'total_hpp' => 'double',
    ];

    public function detail()
    {
        return $this->hasMany(PemakaianBhpDetail::class, 'id_pemakaian_bhp', 'id_pemakaian_bhp');
    }

    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi', 'id_lokasi');
    }

    public function paket()
    {
        return $this->belongsTo(PaketBhp::class, 'id_paket_bhp', 'id_paket_bhp');
    }

    public function petugas()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function pembatal()
    {
        return $this->belongsTo(Admin::class, 'id_admin_batal', 'id_admin');
    }

    /** PBH-YYYYMMDD-001 */
    public static function nomorBaru(): string
    {
        $prefix = 'PBH-' . now()->format('Ymd') . '-';
        $terakhir = DB::table('pemakaian_bhp')->where('no_pemakaian', 'like', $prefix . '%')->lockForUpdate()->max('no_pemakaian');
        $urut = $terakhir ? ((int) substr($terakhir, -3)) + 1 : 1;

        return $prefix . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }
}
