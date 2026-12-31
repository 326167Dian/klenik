<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Tagihan extends Model
{
    protected $table = 'tagihan';
    protected $primaryKey = 'id_tagihan';

    protected $fillable = [
        'no_tagihan', 'id_kunjungan', 'id_pasien', 'id_penjamin', 'subtotal_tindakan', 'subtotal_obat', 'subtotal_lain',
        'diskon', 'alasan_diskon', 'total', 'ditanggung_persen', 'ditanggung', 'dibayar_pasien', 'id_carabayar', 'bayar',
        'kembalian', 'status', 'status_klaim', 'tgl_klaim_lunas', 'ket_klaim', 'tgl_bayar', 'shift', 'id_admin', 'alasan_batal',
    ];

    protected $casts = [
        'tgl_bayar' => 'datetime',
        'tgl_klaim_lunas' => 'datetime',
        'subtotal_tindakan' => 'double', 'subtotal_obat' => 'double', 'subtotal_lain' => 'double', 'diskon' => 'double',
        'total' => 'double', 'ditanggung' => 'double', 'dibayar_pasien' => 'double', 'bayar' => 'double', 'kembalian' => 'double',
    ];

    public function detail()
    {
        return $this->hasMany(TagihanDetail::class, 'id_tagihan', 'id_tagihan');
    }

    public function kunjungan()
    {
        return $this->belongsTo(Kunjungan::class, 'id_kunjungan', 'id_kunjungan');
    }

    public function pasien()
    {
        return $this->belongsTo(Pasien::class, 'id_pasien', 'id_pasien');
    }

    public function penjamin()
    {
        return $this->belongsTo(Penjamin::class, 'id_penjamin', 'id_penjamin');
    }

    public function kasir()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function carabayar()
    {
        return $this->belongsTo(CaraBayar::class, 'id_carabayar', 'id_carabayar');
    }

    /** INV-YYYYMMDD-001 */
    public static function nomorBaru(): string
    {
        $prefix = 'INV-' . now()->format('Ymd') . '-';
        $terakhir = DB::table('tagihan')->where('no_tagihan', 'like', $prefix . '%')->lockForUpdate()->max('no_tagihan');

        return $prefix . str_pad((string) ($terakhir ? ((int) substr($terakhir, -3)) + 1 : 1), 3, '0', STR_PAD_LEFT);
    }

    /** Keterangan global di kuitansi, sesuai isi tagihan: "Konsultasi, tindakan dan obat-obatan". */
    public function untukPembayaran(): string
    {
        $tindakan = $this->detail->where('jenis', 'tindakan');
        $id = $tindakan->map(fn ($d) => (int) ltrim((string) $d->ref, 'T'))->filter();
        $konsultasi = Tindakan::whereIn('id_tindakan', $id)->where('kategori', 'konsultasi')->pluck('id_tindakan')->all();
        $isKonsultasi = fn ($d) => in_array((int) ltrim((string) $d->ref, 'T'), $konsultasi) || stripos($d->uraian, 'konsul') !== false;

        $isi = array_keys(array_filter([
            'konsultasi' => $tindakan->contains($isKonsultasi),
            'tindakan' => $tindakan->contains(fn ($d) => ! $isKonsultasi($d)),
            'obat-obatan' => $this->detail->contains('jenis', 'obat'),
            'biaya lain' => $this->detail->contains('jenis', 'lain'),
        ]));
        $akhir = array_pop($isi);

        return ucfirst($isi ? implode(', ', $isi) . ' dan ' . $akhir : ($akhir ?? 'pelayanan klinik'));
    }
}
