<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SuratMedis extends Model
{
    protected $table = 'surat_medis';
    protected $primaryKey = 'id_surat';

    public const JENIS = [
        'sakit' => ['Surat Keterangan Sakit', 'SKS'],
        'sehat' => ['Surat Keterangan Sehat', 'SKB'],
        'rujukan' => ['Surat Rujukan', 'SRJ'],
    ];

    protected $fillable = [
        'no_surat', 'jenis', 'id_kunjungan', 'id_pasien', 'id_dokter', 'tgl_surat', 'tgl_mulai', 'lama_hari', 'tgl_selesai',
        'tampil_diagnosa', 'keperluan', 'tujuan', 'poli_tujuan', 'alasan_rujuk', 'catatan', 'status', 'alasan_batal', 'id_admin',
        'id_admin_salin', 'no_surat_kertas',
    ];

    protected $casts = [
        'tgl_surat' => 'date', 'tgl_mulai' => 'date', 'tgl_selesai' => 'date', 'tampil_diagnosa' => 'boolean',
    ];

    public function kunjungan()
    {
        return $this->belongsTo(Kunjungan::class, 'id_kunjungan', 'id_kunjungan');
    }

    public function pasien()
    {
        return $this->belongsTo(Pasien::class, 'id_pasien', 'id_pasien');
    }

    public function dokter()
    {
        return $this->belongsTo(Dokter::class, 'id_dokter', 'id_dokter');
    }

    /** Terisi bila surat ini salinan dari surat kertas dokter (mode penyalinan). */
    public function penyalin()
    {
        return $this->belongsTo(Admin::class, 'id_admin_salin', 'id_admin');
    }

    public function namaJenis(): string
    {
        return self::JENIS[$this->jenis][0] ?? $this->jenis;
    }

    /** SKS-202611-001 (berurut per jenis per bulan) */
    public static function nomorBaru(string $jenis): string
    {
        $prefix = self::JENIS[$jenis][1] . '-' . now()->format('Ym') . '-';
        $last = DB::table('surat_medis')->where('no_surat', 'like', $prefix . '%')->lockForUpdate()->max('no_surat');

        return $prefix . str_pad((string) ($last ? ((int) substr($last, -3)) + 1 : 1), 3, '0', STR_PAD_LEFT);
    }
}
