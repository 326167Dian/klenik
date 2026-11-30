<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Retur extends Model
{
    protected $table = 'retur';
    protected $primaryKey = 'id_retur';

    public const STATUS = [
        'diajukan' => ['Diajukan', 'warning'],
        'selesai' => ['Selesai', 'success'],
        'ditolak' => ['Ditolak', 'danger'],
        'batal' => ['Batal', 'secondary'],
    ];

    public const JENIS = [
        'pbf' => 'Retur ke PBF',
        'pasien' => 'Retur dari Pasien',
    ];

    public const PENYELESAIAN = [
        'potong_hutang' => 'Potong hutang (nota kredit)',
        'tukar_barang' => 'Tukar barang (diganti barang baru)',
        'refund' => 'Uang dikembalikan PBF',
    ];

    public const ALASAN = [
        'Mendekati / sudah expired',
        'Barang rusak / cacat',
        'Salah kirim / tidak sesuai pesanan',
        'Recall produsen / BPOM',
        'Kelebihan stok',
        'Salah beli / tidak jadi dipakai',
        'Lainnya',
    ];

    protected $fillable = [
        'no_retur', 'jenis', 'tgl_retur', 'id_lokasi', 'id_supplier', 'nm_supplier', 'no_faktur_ref',
        'penyelesaian', 'kd_trkasir_asal', 'nm_pelanggan', 'alasan', 'total', 'status', 'kd_nota',
        'id_admin_buat', 'id_admin_proses', 'tgl_proses', 'alasan_tolak',
    ];

    protected $casts = [
        'tgl_retur' => 'date',
        'tgl_proses' => 'datetime',
        'total' => 'double',
    ];

    public function detail()
    {
        return $this->hasMany(ReturDetail::class, 'id_retur', 'id_retur');
    }

    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi', 'id_lokasi');
    }

    public function pembuat()
    {
        return $this->belongsTo(Admin::class, 'id_admin_buat', 'id_admin');
    }

    public function pemroses()
    {
        return $this->belongsTo(Admin::class, 'id_admin_proses', 'id_admin');
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusWarna(): string
    {
        return self::STATUS[$this->status][1] ?? 'secondary';
    }

    /** RTB-YYYYMMDD-001 (PBF) / RTJ-YYYYMMDD-001 (pasien) */
    public static function nomorBaru(string $jenis): string
    {
        $prefix = ($jenis === 'pbf' ? 'RTB-' : 'RTJ-') . now()->format('Ymd') . '-';
        $terakhir = DB::table('retur')->where('no_retur', 'like', $prefix . '%')->lockForUpdate()->max('no_retur');
        $urut = $terakhir ? ((int) substr($terakhir, -3)) + 1 : 1;

        return $prefix . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }
}
