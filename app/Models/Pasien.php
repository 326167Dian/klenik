<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pasien extends Model
{
    protected $table = 'pasien';
    protected $primaryKey = 'id_pasien';

    protected $fillable = [
        'no_rm', 'nik', 'nm_pasien', 'jk', 'tempat_lahir', 'tgl_lahir', 'gol_darah', 'tlp', 'alamat',
        'pekerjaan', 'nm_penanggung', 'alergi', 'catatan', 'id_penjamin', 'no_kartu', 'id_pelanggan', 'id_admin',
    ];

    protected $casts = ['tgl_lahir' => 'date'];

    public function penjamin()
    {
        return $this->belongsTo(Penjamin::class, 'id_penjamin', 'id_penjamin');
    }

    public function kunjungan()
    {
        return $this->hasMany(Kunjungan::class, 'id_pasien', 'id_pasien')->orderByDesc('id_kunjungan');
    }

    /**
     * No RM 6 digit berurutan: 000001, 000002, ...
     * Pasien pindahan eClinic memakai No eRM lama (8 digit) dan tidak ikut dihitung,
     * supaya nomor baru tidak bentrok dengan No eRM lain yang menyusul diimpor.
     */
    public static function noRmBaru(): string
    {
        $max = DB::table('pasien')->whereRaw('CHAR_LENGTH(no_rm) <= 6')->lockForUpdate()->max(DB::raw('CAST(no_rm AS UNSIGNED)'));

        return str_pad((string) (((int) $max) + 1), 6, '0', STR_PAD_LEFT);
    }

    /** "34 th 2 bl" */
    public function umur(?Carbon $per = null): string
    {
        if (! $this->tgl_lahir) {
            return '-';
        }
        $d = $this->tgl_lahir->diff($per ?? now());

        return $d->y > 0 ? "{$d->y} th {$d->m} bl" : ($d->m > 0 ? "{$d->m} bl {$d->d} hr" : "{$d->d} hr");
    }
}
