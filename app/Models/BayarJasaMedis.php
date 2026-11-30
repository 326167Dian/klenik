<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class BayarJasaMedis extends Model
{
    protected $table = 'bayar_jasa_medis';
    protected $primaryKey = 'id_bayar';

    protected $fillable = [
        'no_bayar', 'id_dokter', 'tgl_awal', 'tgl_akhir', 'jml_tagihan', 'total_jasa', 'potongan', 'ket_potongan',
        'dibayar', 'carabayar', 'keterangan', 'status', 'alasan_batal', 'tgl_bayar', 'id_admin',
    ];

    protected $casts = [
        'tgl_awal' => 'date', 'tgl_akhir' => 'date', 'tgl_bayar' => 'datetime',
        'total_jasa' => 'double', 'potongan' => 'double', 'dibayar' => 'double',
    ];

    public function dokter()
    {
        return $this->belongsTo(Dokter::class, 'id_dokter', 'id_dokter');
    }

    public function petugas()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function detail()
    {
        return $this->hasMany(BayarJasaMedisDetail::class, 'id_bayar', 'id_bayar');
    }

    /** JM-YYYYMMDD-001 */
    public static function nomorBaru(): string
    {
        $prefix = 'JM-' . now()->format('Ymd') . '-';
        $last = DB::table('bayar_jasa_medis')->where('no_bayar', 'like', $prefix . '%')->lockForUpdate()->max('no_bayar');

        return $prefix . str_pad((string) ($last ? ((int) substr($last, -3)) + 1 : 1), 3, '0', STR_PAD_LEFT);
    }
}
