<?php

namespace App\Http\Controllers;

use App\Models\Dokter;
use App\Models\Icd10;
use App\Models\Kunjungan;
use App\Models\Pemeriksaan;
use App\Models\Penjamin;
use App\Models\Product;
use App\Models\Resep;
use App\Models\Tindakan;
use App\Services\HargaPenjaminService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Klinik > Pemeriksaan Dokter (module flag: pemeriksaan).
 *  - Perawat/dokter: isi TTV
 *  - KHUSUS DOKTER: SOAP, diagnosa ICD-10, tindakan, e-resep, selesai periksa (resep terkirim ke farmasi)
 */
class InventoryPemeriksaanController extends Controller
{
    public function __construct(private HargaPenjaminService $harga)
    {
    }

    public function index()
    {
        return redirect()->route('inventory.antrean.index');
    }

    public function show(Kunjungan $kunjungan)
    {
        $admin = Auth::guard('admin')->user();
        $kunjungan->load(['pasien.penjamin', 'poli.depo', 'dokter', 'penjamin']);
        abort_if($kunjungan->status === 'batal', 404, 'Kunjungan ini sudah dibatalkan.');

        $dokterSaya = $admin->isDokter() ? Dokter::where('id_admin', $admin->id_admin)->first() : null;

        $pem = DB::transaction(function () use ($kunjungan, $dokterSaya) {
            $pem = Pemeriksaan::firstOrCreate(
                ['id_kunjungan' => $kunjungan->id_kunjungan],
                ['id_pasien' => $kunjungan->id_pasien, 'id_dokter' => $kunjungan->id_dokter, 'subjektif' => $kunjungan->keluhan]
            );

            // Dokter membuka pasien -> status "diperiksa"
            if ($dokterSaya && in_array($kunjungan->status, ['menunggu', 'dipanggil'], true)) {
                $kunjungan->update([
                    'status' => 'diperiksa',
                    'waktu_mulai_periksa' => now(),
                    'id_dokter' => $kunjungan->id_dokter ?: $dokterSaya->id_dokter,
                ]);
                if (! $pem->id_dokter) {
                    $pem->update(['id_dokter' => $dokterSaya->id_dokter]);
                }
            }

            return $pem;
        });

        $pem->load(['diagnosa', 'tindakan', 'resep.detail', 'resep.racikan', 'petugasTtv']);

        $riwayat = Pemeriksaan::with(['kunjungan.poli', 'dokter', 'diagnosa', 'resep.detail', 'resep.racikan'])
            ->where('id_pasien', $kunjungan->id_pasien)
            ->where('id_pemeriksaan', '!=', $pem->id_pemeriksaan)
            ->where('selesai', true)
            ->orderByDesc('id_pemeriksaan')
            ->limit(5)
            ->get();

        return view('inventory.klinik.pemeriksaan.show', [
            'judul' => 'Inventory',
            'k' => $kunjungan,
            'pem' => $pem,
            'riwayat' => $riwayat,
            'admin' => $admin,
            'bisaDokter' => $admin->isDokter(),
            'terkunci' => $this->resepTerkunci($pem),
            'tindakanList' => Tindakan::where('aktif', true)->orderBy('kategori')->orderBy('nm_tindakan')->get(),
            'awal' => $this->dataAwal($pem),
        ]);
    }

    /** TTV boleh diisi perawat maupun dokter. */
    public function simpanTtv(Request $request, Kunjungan $kunjungan)
    {
        $v = $request->validate([
            'td_sistol' => 'nullable|integer|between:40,300',
            'td_diastol' => 'nullable|integer|between:20,200',
            'nadi' => 'nullable|integer|between:20,250',
            'rr' => 'nullable|integer|between:5,80',
            'suhu' => 'nullable|numeric|between:30,45',
            'spo2' => 'nullable|integer|between:50,100',
            'bb' => 'nullable|numeric|between:0.5,400',
            'tb' => 'nullable|numeric|between:30,250',
            'lingkar_perut' => 'nullable|numeric|between:20,250',
        ]);

        $pem = Pemeriksaan::firstOrCreate(['id_kunjungan' => $kunjungan->id_kunjungan], ['id_pasien' => $kunjungan->id_pasien]);
        $pem->update($v + ['id_admin_ttv' => Auth::guard('admin')->id(), 'waktu_ttv' => now()]);

        return back()->with('success', 'Tanda-tanda vital tersimpan.');
    }

    /** KHUSUS DOKTER: simpan SOAP, diagnosa, tindakan, resep. aksi = draft | selesai */
    public function simpan(Request $request, Kunjungan $kunjungan)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isDokter(), 403, 'Hanya dokter yang dapat menyimpan hasil pemeriksaan dan resep.');
        $dokter = Dokter::where('id_admin', $admin->id_admin)->first();
        abort_unless($dokter, 403, 'Akun Anda belum ditautkan ke data dokter. Hubungi admin (menu Poli & Dokter).');

        $v = $request->validate([
            'aksi' => 'required|in:draft,selesai',
            'subjektif' => 'nullable|string|max:5000',
            'objektif' => 'nullable|string|max:5000',
            'asesmen' => 'nullable|string|max:5000',
            'plan' => 'nullable|string|max:5000',
            'edukasi' => 'nullable|string|max:2000',
            'status_pulang' => 'required|in:pulang,kontrol,rujuk,rawat_inap',
            'tgl_kontrol' => 'nullable|required_if:status_pulang,kontrol|date|after:today',
            'rujuk_ke' => 'nullable|required_if:status_pulang,rujuk|string|max:150',
            'diagnosa' => 'nullable|array',
            'diagnosa.*.kode' => 'required|exists:icd10,kode',
            'diagnosa.*.jenis' => 'required|in:primer,sekunder',
            'diagnosa.*.kasus' => 'required|in:baru,lama',
            'tindakan' => 'nullable|array',
            'tindakan.*.id_tindakan' => 'required|exists:tindakan,id_tindakan',
            'tindakan.*.qty' => 'required|numeric|gt:0',
            'tindakan.*.keterangan' => 'nullable|string|max:255',
            'catatan_dokter' => 'nullable|string|max:255',
            'obat' => 'nullable|array',
            'obat.*.kd_barang' => 'required|string|max:50',
            'obat.*.qty' => 'required|numeric|gt:0',
            'obat.*.signa' => 'required|string|max:100',
            'obat.*.aturan' => 'nullable|string|max:100',
            'racikan' => 'nullable|array',
            'racikan.*.nm_racikan' => 'required|string|max:100',
            'racikan.*.bentuk' => 'required|in:puyer,kapsul,salep,sirup,lainnya',
            'racikan.*.jumlah' => 'required|integer|min:1|max:999',
            'racikan.*.signa' => 'required|string|max:100',
            'racikan.*.aturan' => 'nullable|string|max:100',
            'racikan.*.bahan' => 'required|array|min:1',
            'racikan.*.bahan.*.kd_barang' => 'required|string|max:50',
            'racikan.*.bahan.*.qty' => 'required|numeric|gt:0',
        ], [
            'tgl_kontrol.required_if' => 'Isi tanggal kontrol.',
            'rujuk_ke.required_if' => 'Isi tujuan rujukan.',
            'racikan.*.bahan.required' => 'Setiap racikan harus punya minimal satu bahan.',
            'obat.*.signa.required' => 'Signa (aturan pakai) obat wajib diisi.',
        ]);

        $diagnosa = collect($v['diagnosa'] ?? []);
        if ($v['aksi'] === 'selesai' && ! $diagnosa->contains('jenis', 'primer')) {
            throw ValidationException::withMessages(['diagnosa' => 'Isi minimal satu diagnosa primer sebelum menyelesaikan pemeriksaan.']);
        }
        if ($diagnosa->where('jenis', 'primer')->count() > 1) {
            throw ValidationException::withMessages(['diagnosa' => 'Diagnosa primer hanya boleh satu.']);
        }

        $pem = Pemeriksaan::firstOrCreate(['id_kunjungan' => $kunjungan->id_kunjungan], ['id_pasien' => $kunjungan->id_pasien]);
        $pem->load('resep');
        if ($this->resepTerkunci($pem)) {
            return back()->with('error', 'Resep sudah diproses farmasi, pemeriksaan tidak bisa diubah lagi.');
        }

        $penjamin = Penjamin::find($kunjungan->id_penjamin) ?? Penjamin::where('kd_penjamin', 'UMUM')->first();
        $kdSemua = collect($v['obat'] ?? [])->pluck('kd_barang')
            ->merge(collect($v['racikan'] ?? [])->flatMap(fn ($r) => collect($r['bahan'])->pluck('kd_barang')))
            ->unique()->values();
        $barang = Product::whereIn('kd_barang', $kdSemua->all())->get()->keyBy(fn ($b) => (string) $b->kd_barang);
        if ($barang->count() !== $kdSemua->count()) {
            throw ValidationException::withMessages(['obat' => 'Ada obat yang tidak ditemukan di master barang.']);
        }

        DB::transaction(function () use ($v, $pem, $kunjungan, $dokter, $penjamin, $barang, $diagnosa) {
            $selesai = $v['aksi'] === 'selesai';

            $pem->update([
                'id_dokter' => $dokter->id_dokter,
                'subjektif' => $v['subjektif'] ?? null,
                'objektif' => $v['objektif'] ?? null,
                'asesmen' => $v['asesmen'] ?? null,
                'plan' => $v['plan'] ?? null,
                'edukasi' => $v['edukasi'] ?? null,
                'status_pulang' => $v['status_pulang'],
                'tgl_kontrol' => $v['status_pulang'] === 'kontrol' ? ($v['tgl_kontrol'] ?? null) : null,
                'rujuk_ke' => $v['status_pulang'] === 'rujuk' ? ($v['rujuk_ke'] ?? null) : null,
                'selesai' => $selesai,
                'waktu_selesai' => $selesai ? now() : null,
            ]);

            // Diagnosa (ganti semua)
            $pem->diagnosa()->delete();
            $nama = Icd10::whereIn('kode', $diagnosa->pluck('kode'))->pluck('nama', 'kode');
            foreach ($diagnosa as $d) {
                $pem->diagnosa()->create(['kode_icd' => $d['kode'], 'nm_diagnosa' => $nama[$d['kode']] ?? $d['kode'],
                    'jenis' => $d['jenis'], 'kasus' => $d['kasus']]);
            }

            // Tindakan (ganti semua) -- tarif dibekukan saat dicatat
            $pem->tindakan()->delete();
            $master = Tindakan::whereIn('id_tindakan', collect($v['tindakan'] ?? [])->pluck('id_tindakan'))->get()->keyBy('id_tindakan');
            foreach ($v['tindakan'] ?? [] as $t) {
                $m = $master[$t['id_tindakan']];
                // Komponen tarif (sarana, pelayanan, dokter, bidan, perawat) ikut dibekukan, dikali qty.
                $jasa = collect(Tindakan::KOMPONEN)->map(fn ($label, $kolom) => round($t['qty'] * $m->{$kolom}, 2))->all();
                $pem->tindakan()->create(['id_tindakan' => $m->id_tindakan, 'nm_tindakan' => $m->nm_tindakan, 'qty' => $t['qty'],
                    'tarif' => $m->tarif, 'subtotal' => round($t['qty'] * $m->tarif, 2), 'keterangan' => $t['keterangan'] ?? null] + $jasa);
            }

            // Resep (ganti semua isi selama belum diproses farmasi)
            $adaObat = ! empty($v['obat']) || ! empty($v['racikan']);
            $resep = $pem->resep;
            if ($adaObat && ! $resep) {
                $resep = Resep::create([
                    'no_resep' => Resep::nomorBaru(),
                    'id_kunjungan' => $kunjungan->id_kunjungan,
                    'id_pemeriksaan' => $pem->id_pemeriksaan,
                    'id_pasien' => $kunjungan->id_pasien,
                    'id_dokter' => $dokter->id_dokter,
                    'id_lokasi_depo' => $kunjungan->poli->id_lokasi_depo,
                    'id_penjamin' => $penjamin?->id_penjamin,
                    'tgl_resep' => now(),
                    'status' => 'draft',
                ]);
            }
            if ($resep) {
                $resep->detail()->delete();
                $resep->racikan()->delete();
                $hargaOf = fn ($kd) => $penjamin ? $this->harga->harga($barang[$kd], $penjamin)['harga'] : (float) $barang[$kd]->hrgjual_barang;

                foreach ($v['obat'] ?? [] as $o) {
                    $b = $barang[(string) $o['kd_barang']];
                    $h = $hargaOf((string) $o['kd_barang']);
                    $resep->detail()->create(['kd_barang' => (string) $b->kd_barang, 'nm_barang' => $b->nm_barang, 'satuan' => $b->sat_barang,
                        'qty' => $o['qty'], 'signa' => $o['signa'], 'aturan' => $o['aturan'] ?? null, 'harga' => $h, 'subtotal' => round($h * $o['qty'], 2)]);
                }
                foreach ($v['racikan'] ?? [] as $r) {
                    $rac = $resep->racikan()->create(['nm_racikan' => $r['nm_racikan'], 'bentuk' => $r['bentuk'], 'jumlah' => $r['jumlah'],
                        'signa' => $r['signa'], 'aturan' => $r['aturan'] ?? null]);
                    foreach ($r['bahan'] as $bh) {
                        $b = $barang[(string) $bh['kd_barang']];
                        $h = $hargaOf((string) $bh['kd_barang']);
                        $resep->detail()->create(['id_racikan' => $rac->id_racikan, 'kd_barang' => (string) $b->kd_barang, 'nm_barang' => $b->nm_barang,
                            'satuan' => $b->sat_barang, 'qty' => $bh['qty'], 'harga' => $h, 'subtotal' => round($h * $bh['qty'], 2)]);
                    }
                }

                $resep->update([
                    'catatan_dokter' => $v['catatan_dokter'] ?? null,
                    'id_penjamin' => $penjamin?->id_penjamin,
                    'status' => ! $adaObat ? 'batal' : ($selesai ? 'dikirim' : 'draft'),
                    'tgl_resep' => now(),
                ]);
            }

            if ($selesai) {
                $kunjungan->update([
                    'status' => $adaObat ? 'farmasi' : 'kasir',
                    'waktu_selesai_periksa' => now(),
                    'id_dokter' => $kunjungan->id_dokter ?: $dokter->id_dokter,
                ]);
            } elseif (in_array($kunjungan->status, ['menunggu', 'dipanggil'], true)) {
                $kunjungan->update(['status' => 'diperiksa', 'waktu_mulai_periksa' => $kunjungan->waktu_mulai_periksa ?? now()]);
            }
        });

        if ($v['aksi'] === 'selesai') {
            $pem->refresh()->load('resep');
            $pesan = $pem->resep && $pem->resep->status === 'dikirim'
                ? "Pemeriksaan selesai. Resep {$pem->resep->no_resep} terkirim ke farmasi."
                : 'Pemeriksaan selesai. Pasien diarahkan ke kasir.';

            return redirect()->route('inventory.antrean.index')->with('success', $pesan);
        }

        return back()->with('success', 'Draft pemeriksaan tersimpan.');
    }

    // ===================== AJAX =====================

    public function icdSearch(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(Icd10::where('aktif', true)
            ->where(fn ($w) => $w->where('kode', 'like', "{$q}%")->orWhere('nama', 'like', "%{$q}%")->orWhere('nama_en', 'like', "%{$q}%"))
            // Kode bernama Indonesia tampil lebih dulu; impor eClinic (nama Inggris) menyusul.
            ->orderByRaw("CASE WHEN nama = COALESCE(nama_en, '') THEN 1 ELSE 0 END")
            ->orderBy('kode')->limit(20)->get(['kode', 'nama']));
    }

    public function obatSearch(Request $request, Kunjungan $kunjungan)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $kunjungan->load(['poli', 'pasien']);
        $idDepo = (int) ($kunjungan->poli->id_lokasi_depo ?? 0);
        $penjamin = Penjamin::find($kunjungan->id_penjamin) ?? Penjamin::where('kd_penjamin', 'UMUM')->first();
        $alergi = $this->tokenAlergi($kunjungan->pasien->alergi);

        $rows = Product::query()
            ->leftJoin(DB::raw('(SELECT kd_barang, SUM(qty) AS saldo FROM stok_lokasi WHERE id_lokasi = ' . $idDepo . ' GROUP BY kd_barang) s'),
                's.kd_barang', '=', DB::raw('CAST(barang.kd_barang AS CHAR)'))
            ->where(fn ($w) => $w->where('barang.nm_barang', 'like', "%{$q}%")->orWhere('barang.zataktif', 'like', "%{$q}%")
                ->orWhere('barang.kd_barang', 'like', "{$q}%"))
            ->orderByRaw('COALESCE(s.saldo, 0) <= 0')
            ->orderBy('barang.nm_barang')
            ->limit(25)
            ->get(['barang.*', DB::raw('COALESCE(s.saldo, 0) AS saldo')]);

        return response()->json($rows->map(fn ($b) => [
            'kd_barang' => (string) $b->kd_barang,
            'nm_barang' => $b->nm_barang,
            'zataktif' => $this->teksBersih($b->zataktif),
            'dosis' => $b->dosis,
            'satuan' => $b->sat_barang,
            'jenisobat' => $b->jenisobat,
            'saldo' => (float) $b->saldo,
            'harga' => $penjamin ? $this->harga->harga($b, $penjamin)['harga'] : (float) $b->hrgjual_barang,
            'alergi' => $this->cocokAlergi($alergi, $b->nm_barang . ' ' . $this->teksBersih($b->zataktif)),
        ]));
    }

    public function cetakResep(Kunjungan $kunjungan)
    {
        $pem = Pemeriksaan::with(['resep.detail', 'resep.racikan', 'diagnosa', 'dokter'])->where('id_kunjungan', $kunjungan->id_kunjungan)->firstOrFail();
        abort_unless($pem->resep, 404, 'Belum ada resep.');
        $kunjungan->load(['pasien', 'poli', 'penjamin']);

        return view('inventory.klinik.pemeriksaan.cetak-resep', [
            'k' => $kunjungan, 'pem' => $pem, 'r' => $pem->resep, 'header' => DB::table('setheader')->first(),
        ]);
    }

    // ===================== INTERNAL =====================

    private function resepTerkunci(Pemeriksaan $pem): bool
    {
        return $pem->resep && in_array($pem->resep->status, ['ditelaah', 'disiapkan', 'diserahkan'], true);
    }

    /** Data awal form (untuk diisi ulang ke JS saat membuka draft). */
    private function dataAwal(Pemeriksaan $pem): array
    {
        $r = $pem->resep;

        return [
            'diagnosa' => $pem->diagnosa->map(fn ($d) => ['kode' => $d->kode_icd, 'nama' => $d->nm_diagnosa, 'jenis' => $d->jenis, 'kasus' => $d->kasus])->values(),
            'tindakan' => $pem->tindakan->map(fn ($t) => ['id_tindakan' => $t->id_tindakan, 'nm' => $t->nm_tindakan, 'qty' => $t->qty,
                'tarif' => $t->tarif, 'keterangan' => $t->keterangan])->values(),
            'obat' => $r ? $r->detail->whereNull('id_racikan')->map(fn ($d) => ['kd_barang' => $d->kd_barang, 'nm_barang' => $d->nm_barang,
                'satuan' => $d->satuan, 'qty' => $d->qty, 'signa' => $d->signa, 'aturan' => $d->aturan, 'harga' => $d->harga])->values() : [],
            'racikan' => $r ? $r->racikan->map(fn ($rc) => [
                'nm_racikan' => $rc->nm_racikan, 'bentuk' => $rc->bentuk, 'jumlah' => $rc->jumlah, 'signa' => $rc->signa, 'aturan' => $rc->aturan,
                'bahan' => $r->detail->where('id_racikan', $rc->id_racikan)->map(fn ($d) => ['kd_barang' => $d->kd_barang, 'nm_barang' => $d->nm_barang,
                    'satuan' => $d->satuan, 'qty' => $d->qty, 'harga' => $d->harga])->values(),
            ])->values() : [],
        ];
    }

    /** Data zat aktif di master barang kadang berisi HTML dari editor (mis. <p>&nbsp;). */
    private function teksBersih(?string $html): string
    {
        $t = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $t)));
    }

    /** "Amoksisilin, sulfa; seafood" -> ['amoksisilin', 'sulfa', 'seafood'] */
    private function tokenAlergi(?string $alergi): array
    {
        if (! $alergi) {
            return [];
        }

        return collect(preg_split('/[,;\/]|\bdan\b/i', mb_strtolower($alergi)))
            ->map(fn ($t) => trim($t))
            ->filter(fn ($t) => mb_strlen($t) >= 3 && ! in_array($t, ['obat', 'tidak ada', 'tidak', '-'], true))
            ->values()->all();
    }

    private function cocokAlergi(array $token, string $teks): ?string
    {
        $teks = mb_strtolower($teks);
        foreach ($token as $t) {
            if (str_contains($teks, $t)) {
                return $t;
            }
        }

        return null;
    }
}
