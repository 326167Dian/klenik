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
        'tgl_resep', 'status', 'catatan_dokter', 'hasil_telaah', 'telaah', 'catatan_telaah', 'id_admin_telaah', 'waktu_telaah',
        'id_admin_siap', 'waktu_siap', 'id_admin_serah', 'waktu_serah', 'nm_penerima', 'hubungan_penerima', 'pio', 'alasan_batal', 'total',
        'id_admin_input', 'id_admin_catat_serah',
    ];

    /** Checklist telaah resep (Permenkes 73/2016 & 26/2020): administratif, farmasetik, klinis. */
    public const TELAAH = [
        'Administratif' => [
            'identitas_pasien' => 'Nama, umur, jenis kelamin, BB pasien jelas',
            'identitas_dokter' => 'Nama dokter, SIP, paraf/tanda tangan',
            'tanggal' => 'Tanggal penulisan resep',
        ],
        'Farmasetik' => [
            'nama_kekuatan' => 'Nama obat, bentuk & kekuatan sediaan',
            'jumlah' => 'Jumlah obat sesuai',
            'stabilitas' => 'Stabilitas & kompatibilitas (racikan)',
            'aturan_pakai' => 'Aturan & cara pakai jelas',
        ],
        'Klinis' => [
            'indikasi_dosis' => 'Ketepatan indikasi & dosis',
            'duplikasi' => 'Tidak ada duplikasi pengobatan',
            'alergi' => 'Tidak ada riwayat alergi / ROTD terhadap obat',
            'interaksi' => 'Tidak ada interaksi obat yang bermakna',
            'kontraindikasi' => 'Tidak ada kontraindikasi',
        ],
    ];

    /** Checklist Pelayanan Informasi Obat saat penyerahan. */
    public const PIO = [
        'nama_kegunaan' => 'Nama & kegunaan obat',
        'cara_pakai' => 'Cara, waktu & lama penggunaan',
        'efek_samping' => 'Efek samping yang mungkin & cara mengatasi',
        'penyimpanan' => 'Cara penyimpanan',
        'pantangan' => 'Makanan/minuman/aktivitas yang dihindari',
        'konfirmasi' => 'Pasien mengulang kembali informasi (konfirmasi paham)',
    ];

    protected $casts = [
        'tgl_resep' => 'datetime',
        'waktu_telaah' => 'datetime',
        'waktu_siap' => 'datetime',
        'waktu_serah' => 'datetime',
        'telaah' => 'array',
        'pio' => 'array',
        'total' => 'double',
    ];

    public function penelaah()
    {
        return $this->belongsTo(Admin::class, 'id_admin_telaah', 'id_admin');
    }

    public function penyiap()
    {
        return $this->belongsTo(Admin::class, 'id_admin_siap', 'id_admin');
    }

    public function penyerah()
    {
        return $this->belongsTo(Admin::class, 'id_admin_serah', 'id_admin');
    }

    /** Petugas yang menyalin resep kertas (mode penyalinan). */
    public function penyalin()
    {
        return $this->belongsTo(Admin::class, 'id_admin_input', 'id_admin');
    }

    public function pencatatSerah()
    {
        return $this->belongsTo(Admin::class, 'id_admin_catat_serah', 'id_admin');
    }

    /** Resep salinan yang obatnya sudah disiapkan/diserahkan tetapi belum ditelaah apoteker. */
    public function scopeBelumDitelaah($q)
    {
        return $q->whereNotNull('id_admin_input')->whereNull('id_admin_telaah')->whereIn('status', ['disiapkan', 'diserahkan']);
    }

    public function perluTelaahSusulan(): bool
    {
        return $this->id_admin_input && ! $this->id_admin_telaah && in_array($this->status, ['disiapkan', 'diserahkan'], true);
    }

    /** Menit dari resep dikirim dokter sampai diserahkan. */
    public function waktuTunggu(): ?int
    {
        return $this->waktu_serah ? (int) $this->tgl_resep->diffInMinutes($this->waktu_serah) : null;
    }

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
