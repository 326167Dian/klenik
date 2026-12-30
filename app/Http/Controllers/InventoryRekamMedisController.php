<?php

namespace App\Http\Controllers;

use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Models\Pemeriksaan;
use App\Models\SuratMedis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Klinik > Rekam Medis (module flag: rekammedis).
 *  - cari pasien, riwayat lengkap per pasien (TTV, SOAP, diagnosa, tindakan, resep, surat)
 *  - cetak resume medis per kunjungan
 *  - surat keterangan sakit / sehat / rujukan (akun dokter; pada mode penyalinan perawat menyalin surat kertas dokter)
 * Setiap buka/cetak dicatat ke log_akses_rm.
 */
class InventoryRekamMedisController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $pasien = Pasien::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nm_pasien', 'like', "%{$q}%")
                ->orWhere('no_rm', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%")->orWhere('tlp', 'like', "%{$q}%")))
            ->withCount(['kunjungan as jml_kunjungan' => fn ($k) => $k->reorder()->where('status', '!=', 'batal')])
            ->withMax(['kunjungan as kunjungan_terakhir' => fn ($k) => $k->reorder()->where('status', '!=', 'batal')], 'tgl_kunjungan')
            ->orderByDesc('kunjungan_terakhir')->orderBy('nm_pasien')
            ->limit($q === '' ? 50 : 200)
            ->get();

        return view('inventory.klinik.rekammedis.index', ['judul' => 'Inventory', 'q' => $q, 'pasien' => $pasien]);
    }

    public function show(Pasien $pasien)
    {
        $this->log($pasien->id_pasien, null, 'lihat');

        $kunjungan = Kunjungan::with(['poli', 'dokter', 'penjamin'])
            ->where('id_pasien', $pasien->id_pasien)->where('status', '!=', 'batal')
            ->orderByDesc('tgl_kunjungan')->orderByDesc('id_kunjungan')->get();

        $pem = Pemeriksaan::with(['diagnosa', 'tindakan', 'resep.detail', 'resep.racikan', 'dokter', 'petugasTtv', 'penyalin', 'pemverifikasi'])
            ->whereIn('id_kunjungan', $kunjungan->pluck('id_kunjungan'))->get()->keyBy('id_kunjungan');

        $surat = SuratMedis::with(['dokter', 'penyalin'])->where('id_pasien', $pasien->id_pasien)->orderByDesc('id_surat')->get();

        $sering = DB::table('pemeriksaan_diagnosa as pd')->join('pemeriksaan as pm', 'pm.id_pemeriksaan', '=', 'pd.id_pemeriksaan')
            ->where('pm.id_pasien', $pasien->id_pasien)
            ->groupBy('pd.kode_icd')->selectRaw('pd.kode_icd, MAX(pd.nm_diagnosa) AS nm, COUNT(*) AS jml, MAX(pm.created_at) AS terakhir')
            ->orderByDesc('jml')->limit(8)->get();

        return view('inventory.klinik.rekammedis.show', [
            'judul' => 'Inventory',
            'p' => $pasien->load('penjamin'),
            'kunjungan' => $kunjungan,
            'pem' => $pem,
            'surat' => $surat,
            'sering' => $sering,
            'ttv' => $pem->filter(fn ($x) => $x->td() || $x->bb || $x->suhu)->sortBy(fn ($x) => $x->waktu_ttv ?? $x->created_at)->values(),
            'admin' => Auth::guard('admin')->user(),
            'log' => DB::table('log_akses_rm as l')->leftJoin('admin as a', 'a.id_admin', '=', 'l.id_admin')
                ->where('l.id_pasien', $pasien->id_pasien)->orderByDesc('l.id')->limit(20)
                ->get(['l.aksi', 'l.waktu', 'a.nama_lengkap']),
        ]);
    }

    public function resume(Kunjungan $kunjungan)
    {
        $kunjungan->load(['pasien', 'poli', 'dokter', 'penjamin']);
        $pem = Pemeriksaan::with(['diagnosa', 'tindakan', 'resep.detail', 'resep.racikan', 'dokter', 'penyalin', 'pemverifikasi'])
            ->where('id_kunjungan', $kunjungan->id_kunjungan)->firstOrFail();
        $this->log($kunjungan->id_pasien, $kunjungan->id_kunjungan, 'cetak_resume');

        return view('inventory.klinik.rekammedis.resume', [
            'k' => $kunjungan, 'pem' => $pem, 'header' => DB::table('setheader')->first(),
        ]);
    }

    // ===================== SURAT =====================

    public function suratForm(Request $request, Kunjungan $kunjungan)
    {
        $dokter = $this->dokterSurat($kunjungan);
        $jenis = $request->query('jenis', 'sakit');
        abort_unless(isset(SuratMedis::JENIS[$jenis]), 404);
        $kunjungan->load(['pasien', 'poli', 'dokter']);
        $pem = Pemeriksaan::with(['diagnosa', 'resep.detail', 'resep.racikan'])->where('id_kunjungan', $kunjungan->id_kunjungan)->firstOrFail();

        return view('inventory.klinik.rekammedis.surat-form', [
            'judul' => 'Inventory', 'k' => $kunjungan, 'pem' => $pem, 'jenis' => $jenis, 'dokter' => $dokter,
            'salinan' => $this->menyalin(),
        ]);
    }

    public function suratStore(Request $request, Kunjungan $kunjungan)
    {
        $dokter = $this->dokterSurat($kunjungan);
        $salinan = $this->menyalin();
        abort_if($kunjungan->status === 'batal', 422, 'Kunjungan dibatalkan.');
        Pemeriksaan::where('id_kunjungan', $kunjungan->id_kunjungan)->firstOrFail();

        $v = $request->validate([
            'jenis' => 'required|in:sakit,sehat,rujukan',
            'tgl_mulai' => 'required_if:jenis,sakit|nullable|date',
            'lama_hari' => 'required_if:jenis,sakit|nullable|integer|min:1|max:30',
            'tampil_diagnosa' => 'nullable|boolean',
            'keperluan' => 'required_if:jenis,sehat|nullable|string|max:150',
            'tujuan' => 'required_if:jenis,rujukan|nullable|string|max:150',
            'poli_tujuan' => 'nullable|string|max:100',
            'alasan_rujuk' => 'required_if:jenis,rujukan|nullable|string|max:2000',
            'catatan' => 'nullable|string|max:2000',
            'tgl_surat' => [$salinan ? 'required' : 'nullable', 'date', 'before_or_equal:today'],
            'no_surat_kertas' => 'nullable|string|max:50',
        ], [
            'tgl_surat.required' => 'Isi tanggal yang tertulis di surat kertas.',
            'tgl_surat.before_or_equal' => 'Tanggal surat tidak boleh setelah hari ini.',
            'tgl_mulai.required_if' => 'Isi tanggal mulai istirahat.',
            'lama_hari.required_if' => 'Isi lama istirahat (hari).',
            'keperluan.required_if' => 'Isi keperluan surat sehat.',
            'tujuan.required_if' => 'Isi faskes tujuan rujukan.',
            'alasan_rujuk.required_if' => 'Isi alasan rujukan.',
        ]);

        $s = DB::transaction(function () use ($v, $kunjungan, $dokter, $salinan) {
            $data = [
                'no_surat' => SuratMedis::nomorBaru($v['jenis']),
                'jenis' => $v['jenis'],
                'id_kunjungan' => $kunjungan->id_kunjungan,
                'id_pasien' => $kunjungan->id_pasien,
                'id_dokter' => $dokter->id_dokter,
                'tgl_surat' => $salinan ? $v['tgl_surat'] : now()->toDateString(),
                'catatan' => $v['catatan'] ?? null,
                'id_admin' => Auth::guard('admin')->id(),
                'id_admin_salin' => $salinan ? Auth::guard('admin')->id() : null,
                'no_surat_kertas' => $salinan ? ($v['no_surat_kertas'] ?? null) : null,
            ];
            if ($v['jenis'] === 'sakit') {
                $mulai = \Carbon\Carbon::parse($v['tgl_mulai']);
                $data += [
                    'tgl_mulai' => $mulai->toDateString(),
                    'lama_hari' => (int) $v['lama_hari'],
                    'tgl_selesai' => $mulai->copy()->addDays((int) $v['lama_hari'] - 1)->toDateString(),
                    'tampil_diagnosa' => (bool) ($v['tampil_diagnosa'] ?? false),
                ];
            } elseif ($v['jenis'] === 'sehat') {
                $data['keperluan'] = $v['keperluan'];
            } else {
                $data += ['tujuan' => $v['tujuan'], 'poli_tujuan' => $v['poli_tujuan'] ?? null, 'alasan_rujuk' => $v['alasan_rujuk'],
                    'tampil_diagnosa' => true];
            }

            return SuratMedis::create($data);
        });
        $this->log($kunjungan->id_pasien, $kunjungan->id_kunjungan, 'surat');

        return redirect()->route('inventory.rekam-medis.show', $kunjungan->id_pasien)
            ->with('success', "{$s->namaJenis()} {$s->no_surat} " . ($salinan ? 'disalin.' : 'dibuat.'))
            ->with('cetak_surat', $salinan ? null : $s->id_surat); // pasien sudah memegang surat aslinya
    }

    public function suratCetak(SuratMedis $surat)
    {
        $surat->load(['pasien', 'dokter', 'kunjungan.poli', 'penyalin']);
        $pem = Pemeriksaan::with(['diagnosa', 'resep.detail', 'resep.racikan'])->where('id_kunjungan', $surat->id_kunjungan)->first();
        $this->log($surat->id_pasien, $surat->id_kunjungan, 'cetak_surat');

        return view('inventory.klinik.rekammedis.surat-cetak', ['s' => $surat, 'pem' => $pem, 'header' => DB::table('setheader')->first()]);
    }

    public function suratBatal(Request $request, SuratMedis $surat)
    {
        $admin = Auth::guard('admin')->user();
        $dokter = $admin->isDokter() ? Dokter::where('id_admin', $admin->id_admin)->first() : null;
        $penyalin = $surat->id_admin_salin && $surat->id_admin_salin === $admin->id_admin;
        abort_unless($admin->isPemilik() || $penyalin || ($dokter && $dokter->id_dokter === $surat->id_dokter), 403,
            'Hanya dokter pembuat surat, penyalinnya, atau pemilik yang dapat membatalkan.');
        $v = $request->validate(['alasan_batal' => 'required|string|max:255']);
        if ($surat->status === 'batal') {
            return back()->with('error', 'Surat sudah dibatalkan.');
        }
        $surat->update(['status' => 'batal', 'alasan_batal' => $v['alasan_batal']]);

        return back()->with('success', "Surat {$surat->no_surat} dibatalkan.");
    }

    // ===================== INTERNAL =====================

    /** Mode penyalinan & bukan dokter: yang dibuat adalah salinan surat kertas, atas nama dokter pemeriksa. */
    private function menyalin(): bool
    {
        $admin = Auth::guard('admin')->user();

        return ! $admin->isDokter() && $admin->bolehMenyalinRm();
    }

    private function dokterSurat(Kunjungan $kunjungan): Dokter
    {
        if (! $this->menyalin()) {
            return $this->dokterSaya();
        }
        $dokter = Pemeriksaan::where('id_kunjungan', $kunjungan->id_kunjungan)->first()?->dokter;
        abort_unless($dokter, 422, 'Dokter pemeriksa belum dipilih. Isi dulu di Salin Buku Status.');

        return $dokter;
    }

    private function dokterSaya(): Dokter
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isDokter(), 403, 'Surat medis hanya dapat dibuat oleh akun dokter.');
        $dokter = Dokter::where('id_admin', $admin->id_admin)->first();
        abort_unless($dokter, 403, 'Akun Anda belum ditautkan ke data dokter (menu Poli & Dokter).');

        return $dokter;
    }

    private function log(int $idPasien, ?int $idKunjungan, string $aksi): void
    {
        DB::table('log_akses_rm')->insert([
            'id_pasien' => $idPasien,
            'id_kunjungan' => $idKunjungan,
            'id_admin' => Auth::guard('admin')->id(),
            'aksi' => $aksi,
            'ip' => request()->ip(),
            'waktu' => now(),
        ]);
    }
}
