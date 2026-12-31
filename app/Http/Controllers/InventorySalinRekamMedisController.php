<?php

namespace App\Http\Controllers;

use App\Models\Dokter;
use App\Models\Fitur;
use App\Models\Icd10;
use App\Models\Kunjungan;
use App\Models\Pemeriksaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Klinik > Pemeriksaan, MODE PENYALINAN (Fitur::NAMA_PENYALINAN, module flag: pemeriksaan).
 *
 * Perawat menyalin buku status: dokter pemeriksa, tanda vital, SOAP, diagnosa, tindak lanjut. Boleh sebelum atau sesudah
 * kasir: tindakan, resep, dan status antrean/kasir TIDAK disentuh di sini. Penyalin & jamnya dicatat; dokter pemeriksa
 * menyetujui hasilnya, dan setelah disetujui salinan terkunci sampai dokter membukanya kembali.
 */
class InventorySalinRekamMedisController extends Controller
{
    private const TTV = [
        'td_sistol' => 'integer|between:40,300', 'td_diastol' => 'integer|between:20,200', 'nadi' => 'integer|between:20,250',
        'rr' => 'integer|between:5,80', 'suhu' => 'numeric|between:30,45', 'spo2' => 'integer|between:50,100',
        'bb' => 'numeric|between:0.5,400', 'tb' => 'numeric|between:30,250', 'lingkar_perut' => 'numeric|between:20,250',
    ];

    public function index(Request $request)
    {
        $this->pastikanBoleh();
        $status = $request->query('status') === 'selesai' ? 'selesai' : 'belum';
        $awal = $request->query('awal', now()->subDays(7)->toDateString());
        $akhir = $request->query('akhir', now()->toDateString());

        // Draf termasuk "belum"; yang diisi dokter sendiri termasuk "selesai".
        $selesai = fn ($p) => $p->from('pemeriksaan')->whereColumn('pemeriksaan.id_kunjungan', 'kunjungan.id_kunjungan')->where('pemeriksaan.selesai', 1);
        $daftar = fn (string $s) => Kunjungan::where('status', '!=', 'batal')->whereBetween('tgl_kunjungan', [$awal, $akhir])
            ->whereExists($selesai, 'and', $s === 'belum');

        return view('inventory.klinik.salinan.index', [
            'judul' => 'Inventory',
            'status' => $status,
            'awal' => $awal,
            'akhir' => $akhir,
            'jumlah' => ['belum' => $daftar('belum')->count(), 'selesai' => $daftar('selesai')->count()],
            'data' => $data = $daftar($status)->with(['pasien', 'poli', 'dokter'])
                ->orderBy('tgl_kunjungan', $status === 'belum' ? 'asc' : 'desc')->orderBy('no_antrian')->get(),
            'pem' => Pemeriksaan::with(['dokter', 'penyalin'])->whereIn('id_kunjungan', $data->pluck('id_kunjungan'))->get()->keyBy('id_kunjungan'),
            'jmlVerif' => ($d = $this->dokterSaya()) ? Pemeriksaan::menungguVerifikasi($d->id_dokter)->count() : null,
        ]);
    }

    public function form(Kunjungan $kunjungan)
    {
        $this->pastikanBoleh();
        abort_if($kunjungan->status === 'batal', 404, 'Kunjungan ini sudah dibatalkan.');
        $kunjungan->load(['pasien', 'poli', 'dokter', 'penjamin']);
        $pem = Pemeriksaan::with(['diagnosa', 'tindakan', 'resep.detail', 'resep.racikan', 'dokter', 'penyalin', 'pemverifikasi'])
            ->firstOrNew(['id_kunjungan' => $kunjungan->id_kunjungan], ['id_pasien' => $kunjungan->id_pasien, 'subjektif' => $kunjungan->keluhan, 'status_pulang' => 'pulang']);

        return view('inventory.klinik.salinan.form', [
            'judul' => 'Inventory',
            'k' => $kunjungan,
            'pem' => $pem,
            'dokter' => Dokter::aktif()->orderBy('nm_dokter')->get(),
            'dokterTerkunci' => $this->dokterTerkunci($kunjungan, $pem),
            'terkunci' => $this->alasanKunci($pem),
            'dokterSaya' => $this->dokterSaya(),
            'admin' => Auth::guard('admin')->user(),
            'diagnosa' => $this->diagnosaAwal($pem),
        ]);
    }

    public function simpan(Request $request, Kunjungan $kunjungan)
    {
        $this->pastikanBoleh();
        abort_if($kunjungan->status === 'batal', 404, 'Kunjungan ini sudah dibatalkan.');
        $selesai = $request->input('aksi') === 'selesai';

        $v = $request->validate(array_map(fn ($r) => 'nullable|' . $r, self::TTV) + [
            'aksi' => 'required|in:draft,selesai',
            'id_dokter' => 'nullable|exists:dokter,id_dokter',
            'subjektif' => 'nullable|string|max:5000',
            'objektif' => 'nullable|string|max:5000',
            'asesmen' => 'nullable|string|max:5000',
            'plan' => 'nullable|string|max:5000',
            'edukasi' => 'nullable|string|max:2000',
            'status_pulang' => 'required|in:pulang,kontrol,rujuk,rawat_inap',
            'tgl_kontrol' => ['nullable', Rule::requiredIf($selesai && $request->input('status_pulang') === 'kontrol'), 'date', 'after:' . $kunjungan->tgl_kunjungan->toDateString()],
            'rujuk_ke' => ['nullable', Rule::requiredIf($selesai && $request->input('status_pulang') === 'rujuk'), 'string', 'max:150'],
            'diagnosa' => 'nullable|array',
            'diagnosa.*.kode' => 'required|distinct|exists:icd10,kode',
            'diagnosa.*.jenis' => 'required|in:primer,sekunder',
            'diagnosa.*.kasus' => 'required|in:baru,lama',
        ], [
            'tgl_kontrol.required' => 'Isi tanggal kontrol.',
            'tgl_kontrol.after' => 'Tanggal kontrol harus setelah tanggal kunjungan.',
            'rujuk_ke.required' => 'Isi tujuan rujukan.',
            'diagnosa.*.kode.distinct' => 'Ada diagnosa yang ditulis dua kali.',
        ]);

        $diagnosa = collect($v['diagnosa'] ?? []);
        $primer = $diagnosa->where('jenis', 'primer')->count();
        if ($primer > 1) {
            throw ValidationException::withMessages(['diagnosa' => 'Diagnosa primer hanya boleh satu.']);
        }
        if ($selesai && $primer === 0) {
            throw ValidationException::withMessages(['diagnosa' => 'Isi satu diagnosa primer sebelum menandai selesai.']);
        }

        $galat = DB::transaction(function () use ($v, $kunjungan, $diagnosa, $selesai) {
            $k = Kunjungan::whereKey($kunjungan->id_kunjungan)->lockForUpdate()->firstOrFail();
            $pem = Pemeriksaan::firstOrCreate(['id_kunjungan' => $k->id_kunjungan], ['id_pasien' => $k->id_pasien]);
            if ($kunci = $this->alasanKunci($pem)) {
                return $kunci;
            }

            // Dokter yang sudah ditetapkan kasir menentukan jasa medis, jadi tidak boleh berubah dari sini.
            $idDokter = $this->dokterTerkunci($k, $pem) ? $pem->id_dokter : ($v['id_dokter'] ?? null);
            if (! $idDokter) {
                throw ValidationException::withMessages(['id_dokter' => 'Pilih dokter yang memeriksa.']);
            }

            $ttv = array_intersect_key($v, self::TTV);
            $ttvBerubah = collect($ttv)->contains(fn ($n, $f) => (float) $n !== (float) $pem->$f || ($n === null) !== ($pem->$f === null));
            $admin = Auth::guard('admin')->id();

            $pem->update([
                'id_dokter' => $idDokter,
                'subjektif' => $v['subjektif'] ?? null,
                'objektif' => $v['objektif'] ?? null,
                'asesmen' => $v['asesmen'] ?? null,
                'plan' => $v['plan'] ?? null,
                'edukasi' => $v['edukasi'] ?? null,
                'status_pulang' => $v['status_pulang'],
                'tgl_kontrol' => $v['status_pulang'] === 'kontrol' ? ($v['tgl_kontrol'] ?? null) : null,
                'rujuk_ke' => $v['status_pulang'] === 'rujuk' ? ($v['rujuk_ke'] ?? null) : null,
                'selesai' => $selesai,
                'waktu_selesai' => $selesai ? ($pem->waktu_selesai ?? now()) : null,
                'id_admin_salin' => $admin,
                'waktu_salin' => now(),
            ] + ($ttvBerubah ? $ttv + ['id_admin_ttv' => $admin, 'waktu_ttv' => now()] : []));

            $nama = Icd10::whereIn('kode', $diagnosa->pluck('kode'))->pluck('nama', 'kode');
            $pem->diagnosa()->delete();
            foreach ($diagnosa as $d) {
                $pem->diagnosa()->create(['kode_icd' => $d['kode'], 'nm_diagnosa' => $nama[$d['kode']] ?? $d['kode'], 'jenis' => $d['jenis'], 'kasus' => $d['kasus']]);
            }

            if ($k->id_dokter != $idDokter) {
                $k->update(['id_dokter' => $idDokter]);
            }
            $this->log($k, $selesai ? 'salin_selesai' : 'salin_draft');

            return null;
        });

        if ($galat) {
            return back()->withInput()->with('error', $galat);
        }

        return $selesai
            ? redirect()->route('inventory.pemeriksaan.salinan')->with('success', "Rekam medis {$kunjungan->pasien->nm_pasien} selesai disalin dan menunggu persetujuan dokter.")
            : back()->with('success', 'Draf salinan tersimpan.');
    }

    // ===================== PERSETUJUAN DOKTER =====================

    public function verifikasi()
    {
        $dokter = $this->wajibDokter();

        return view('inventory.klinik.salinan.verifikasi', [
            'judul' => 'Inventory',
            'd' => $dokter,
            'data' => Pemeriksaan::menungguVerifikasi($dokter->id_dokter)
                ->with(['kunjungan.pasien', 'diagnosa', 'tindakan', 'resep.detail', 'resep.racikan', 'penyalin'])->orderBy('waktu_salin')->limit(100)->get(),
        ]);
    }

    public function setujui(Request $request)
    {
        $dokter = $this->wajibDokter();
        $v = $request->validate(['id' => 'required|array|min:1', 'id.*' => 'integer', 'waktu' => 'array'], ['id.required' => 'Pilih minimal satu pasien.']);

        $jumlah = DB::transaction(function () use ($v, $dokter) {
            $n = 0;
            foreach (Pemeriksaan::menungguVerifikasi($dokter->id_dokter)->with('kunjungan')->whereIn('id_pemeriksaan', $v['id'])->lockForUpdate()->get() as $pem) {
                // Salinan berubah setelah halaman dibuka -> jangan disetujui tanpa dilihat lagi.
                if (($v['waktu'][$pem->id_pemeriksaan] ?? null) !== $pem->waktu_salin->format('Y-m-d H:i:s')) {
                    continue;
                }
                $pem->update(['id_admin_verif' => Auth::guard('admin')->id(), 'waktu_verif' => now()]);
                $this->log($pem->kunjungan, 'setujui_salinan');
                $n++;
            }

            return $n;
        });

        $lewat = count(array_unique($v['id'])) - $jumlah;

        return back()->with('success', "{$jumlah} salinan disetujui.")
            ->with('error', $lewat > 0 ? "{$lewat} salinan tidak disetujui karena baru saja berubah. Periksa lagi isinya." : null);
    }

    /** Dokter pemeriksa membuka kembali salinan yang sudah disetujui supaya bisa dikoreksi. */
    public function bukaKembali(Kunjungan $kunjungan)
    {
        $dokter = $this->wajibDokter();
        $pem = Pemeriksaan::where('id_kunjungan', $kunjungan->id_kunjungan)->firstOrFail();
        abort_unless($pem->id_dokter === $dokter->id_dokter, 403, 'Hanya dokter pemeriksa yang dapat membuka kembali.');
        $pem->update(['id_admin_verif' => null, 'waktu_verif' => null]);
        $this->log($kunjungan, 'buka_salinan');

        return back()->with('success', 'Salinan dibuka kembali untuk dikoreksi.');
    }

    // ===================== INTERNAL =====================

    private function pastikanBoleh(): void
    {
        abort_unless(Fitur::isPenyalinanAktif(), 404);
        abort_unless(Auth::guard('admin')->user()->bolehMenyalinRm(), 403, 'Hanya akun berlevel perawat atau dokter yang dapat menyalin rekam medis.');
    }

    private function dokterSaya(): ?Dokter
    {
        $admin = Auth::guard('admin')->user();

        return $admin->isDokter() ? Dokter::where('id_admin', $admin->id_admin)->first() : null;
    }

    private function wajibDokter(): Dokter
    {
        abort_unless(Fitur::isPenyalinanAktif(), 404);
        $dokter = $this->dokterSaya();
        abort_unless($dokter, 403, 'Hanya akun dokter yang tertaut ke data dokter (menu Poli & Dokter) yang dapat menyetujui salinan.');

        return $dokter;
    }

    private function alasanKunci(Pemeriksaan $pem): ?string
    {
        if ($pem->id_admin_verif) {
            return 'Salinan ini sudah disetujui dokter. Minta dokter pemeriksa membukanya kembali bila ada yang perlu dikoreksi.';
        }
        if ($pem->selesai && ! $pem->id_admin_salin) {
            return 'Rekam medis ini diisi langsung oleh dokter, jadi tidak bisa ditimpa salinan.';
        }

        return null;
    }

    private function dokterTerkunci(Kunjungan $k, Pemeriksaan $pem): bool
    {
        return $pem->exists && $pem->id_dokter && (
            $pem->tindakan()->whereNotNull('id_admin_input')->exists()
            || $pem->resep()->whereNotNull('id_admin_input')->exists()
            || DB::table('tagihan')->where('id_kunjungan', $k->id_kunjungan)->where('status', 'lunas')->exists()
        );
    }

    private function diagnosaAwal(Pemeriksaan $pem): array
    {
        if (session()->hasOldInput('aksi')) {
            $lama = collect(old('diagnosa', []))->filter(fn ($d) => ! empty($d['kode']));
            $nama = Icd10::whereIn('kode', $lama->pluck('kode'))->pluck('nama', 'kode');

            return $lama->map(fn ($d) => $d + ['nama' => $nama[$d['kode']] ?? ''])->values()->all();
        }

        return $pem->exists ? $pem->diagnosa->map(fn ($d) => ['kode' => $d->kode_icd, 'nama' => $d->nm_diagnosa, 'jenis' => $d->jenis, 'kasus' => $d->kasus])->values()->all() : [];
    }

    private function log(Kunjungan $k, string $aksi): void
    {
        DB::table('log_akses_rm')->insert([
            'id_pasien' => $k->id_pasien, 'id_kunjungan' => $k->id_kunjungan, 'id_admin' => Auth::guard('admin')->id(),
            'aksi' => $aksi, 'ip' => request()->ip(), 'waktu' => now(),
        ]);
    }
}
