<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Kunjungan extends Model
{
    protected $table = 'kunjungan';
    protected $primaryKey = 'id_kunjungan';

    public const STATUS = [
        'menunggu' => ['Menunggu', 'warning'],
        'dipanggil' => ['Dipanggil', 'primary'],
        'diperiksa' => ['Diperiksa', 'danger'],
        'farmasi' => ['Di Farmasi', 'info'],
        'kasir' => ['Di Kasir', 'dark'],
        'selesai' => ['Selesai', 'success'],
        'batal' => ['Batal', 'secondary'],
    ];

    protected $fillable = [
        'no_kunjungan', 'tgl_kunjungan', 'id_pasien', 'id_poli', 'id_dokter', 'id_penjamin', 'no_kartu',
        'no_antrian', 'jenis', 'keluhan', 'status', 'waktu_daftar', 'waktu_panggil', 'waktu_mulai_periksa',
        'waktu_selesai_periksa', 'waktu_selesai', 'alasan_batal', 'id_admin_daftar',
    ];

    protected $casts = [
        'tgl_kunjungan' => 'date',
        'waktu_daftar' => 'datetime',
        'waktu_panggil' => 'datetime',
        'waktu_mulai_periksa' => 'datetime',
        'waktu_selesai_periksa' => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    public function pasien()
    {
        return $this->belongsTo(Pasien::class, 'id_pasien', 'id_pasien');
    }

    public function poli()
    {
        return $this->belongsTo(Poli::class, 'id_poli', 'id_poli');
    }

    public function dokter()
    {
        return $this->belongsTo(Dokter::class, 'id_dokter', 'id_dokter');
    }

    public function penjamin()
    {
        return $this->belongsTo(Penjamin::class, 'id_penjamin', 'id_penjamin');
    }

    public function pendaftar()
    {
        return $this->belongsTo(Admin::class, 'id_admin_daftar', 'id_admin');
    }

    /**
     * Mode penyalinan: sudah ditandai selesai diperiksa (status "kasir") tetapi tindakan & resepnya belum diinput kasir.
     * Kunjungan yang diselesaikan dokter sendiri di aplikasi tidak termasuk.
     */
    public function scopeBelumDisalinKasir($q)
    {
        $ada = fn (string $tabel, \Closure $syarat) => fn ($s) => $syarat($s->from($tabel)->whereColumn("$tabel.id_kunjungan", 'kunjungan.id_kunjungan'));

        return $q->where('kunjungan.status', 'kasir')
            ->whereNotExists($ada('tagihan', fn ($s) => $s->where('tagihan.status', 'lunas')))
            ->whereNotExists($ada('resep', fn ($s) => $s->whereNotIn('resep.status', ['draft', 'batal'])))
            ->whereNotExists($ada('pemeriksaan', fn ($s) => $s->where(fn ($p) => $p
                ->where(fn ($d) => $d->where('pemeriksaan.selesai', 1)->whereNull('pemeriksaan.id_admin_salin'))
                ->orWhereExists(fn ($t) => $t->from('pemeriksaan_tindakan')->whereColumn('pemeriksaan_tindakan.id_pemeriksaan', 'pemeriksaan.id_pemeriksaan')))));
    }

    public function menungguInputKasir(): bool
    {
        return $this->status === 'kasir' && static::whereKey($this->id_kunjungan)->scopes('belumDisalinKasir')->exists();
    }

    public function kodeAntrian(): string
    {
        return ($this->poli->kode_antrian ?? 'A') . '-' . str_pad((string) $this->no_antrian, 3, '0', STR_PAD_LEFT);
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusWarna(): string
    {
        return self::STATUS[$this->status][1] ?? 'secondary';
    }

    /** KJ-YYYYMMDD-001 */
    public static function nomorBaru(): string
    {
        $prefix = 'KJ-' . now()->format('Ymd') . '-';
        $terakhir = DB::table('kunjungan')->where('no_kunjungan', 'like', $prefix . '%')->lockForUpdate()->max('no_kunjungan');

        return $prefix . str_pad((string) ($terakhir ? ((int) substr($terakhir, -3)) + 1 : 1), 3, '0', STR_PAD_LEFT);
    }

    public static function antrianBaru(int $idPoli, string $tgl): int
    {
        return ((int) DB::table('kunjungan')->where('id_poli', $idPoli)->where('tgl_kunjungan', $tgl)->lockForUpdate()->max('no_antrian')) + 1;
    }
}
