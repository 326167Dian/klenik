<?php

namespace App\Http\Controllers;

use App\Models\Dokter;
use App\Models\Fitur;
use App\Models\Kunjungan;
use App\Models\Pemeriksaan;
use App\Models\Penjamin;
use App\Models\Product;
use App\Models\Resep;
use App\Models\Tagihan;
use App\Models\Tindakan;
use App\Services\HargaPenjaminService;
use App\Services\PenyiapanResepService;
use App\Support\Alergi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Klinik > Kasir Klinik, MODE PENYALINAN (Fitur::NAMA_PENYALINAN, module flag: kasirklinik).
 *
 * Dokter menulis di buku status dan resep kertas. Kasir menyalinnya:
 *  - tindakan: tarif standar muncul otomatis tetapi boleh diubah sesuai buku status; selisihnya masuk jasa dokter
 *    (Tindakan::pecahTarif). Tarif standar, petugas dan jam input ikut disimpan -> laporan Selisih Tarif.
 *  - resep: stok langsung keluar & nota RSP- dibuat; telaah apoteker menyusul. KECUALI bila ada obat yang cocok dengan
 *    riwayat alergi pasien: resep berhenti di status "dikirim" sampai apoteker menelaah.
 * Setelah tersimpan, pembayaran memakai alur Kasir Klinik biasa. SOAP & diagnosa tidak disentuh di sini.
 */
class InventoryKasirSalinController extends Controller
{
    public function __construct(private HargaPenjaminService $harga, private PenyiapanResepService $penyiapan)
    {
    }

    public function form(Kunjungan $kunjungan)
    {
        $this->pastikanAktif();
        if ($tolak = $this->alasanTolak($kunjungan)) {
            return redirect()->route('inventory.kasir-klinik.show', $kunjungan->id_kunjungan)->with('error', $tolak);
        }

        $kunjungan->load(['pasien', 'poli.depo', 'dokter', 'penjamin']);
        $pem = Pemeriksaan::with(['tindakan', 'resep.detail', 'resep.racikan'])->where('id_kunjungan', $kunjungan->id_kunjungan)->first();

        return view('inventory.klinik.kasir.salin', [
            'judul' => 'Inventory',
            'k' => $kunjungan,
            'dokter' => Dokter::aktif()->orderBy('nm_dokter')->get(),
            'idDokter' => $pem?->id_dokter ?? $kunjungan->id_dokter,
            'tindakanList' => Tindakan::where('aktif', true)->orderBy('kategori')->orderBy('nm_tindakan')->get(),
            'resep' => $pem?->resep,
            'resepTerkunci' => $this->resepTerkunci($pem?->resep),
            'awal' => $this->dataAwal($kunjungan, $pem),
        ]);
    }

    public function simpan(Request $request, Kunjungan $kunjungan)
    {
        $this->pastikanAktif();
        $admin = Auth::guard('admin')->user();

        $v = $request->validate([
            'id_dokter' => 'required|exists:dokter,id_dokter',
            'tindakan' => 'nullable|array',
            'tindakan.*.id_tindakan' => 'nullable|exists:tindakan,id_tindakan',
            'tindakan.*.nm_tindakan' => 'nullable|required_without:tindakan.*.id_tindakan|string|max:150',
            'tindakan.*.qty' => 'required|numeric|gt:0',
            'tindakan.*.tarif' => 'required|numeric|min:0',
            'tindakan.*.alasan_tarif' => 'nullable|string|max:255',
            'obat' => 'nullable|array',
            'obat.*.kd_barang' => 'required|string|max:50',
            'obat.*.qty' => 'required|numeric|gt:0',
            'obat.*.qty_siap' => 'required|numeric|min:0|lte:obat.*.qty',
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
            'racikan.*.bahan.*.qty_siap' => 'required|numeric|min:0|lte:racikan.*.bahan.*.qty',
        ], [
            'id_dokter.required' => 'Pilih dokter yang memeriksa.',
            'tindakan.*.nm_tindakan.required_without' => 'Tulis nama tindakan.',
            'tindakan.*.tarif.required' => 'Isi tarif tindakan.',
            'obat.*.signa.required' => 'Isi signa (aturan pakai) obat.',
            'obat.*.qty_siap.lte' => 'Jumlah obat yang diberikan tidak boleh melebihi jumlah di resep.',
            'racikan.*.bahan.required' => 'Setiap racikan harus punya minimal satu bahan.',
            'racikan.*.bahan.*.qty_siap.lte' => 'Jumlah bahan yang diberikan tidak boleh melebihi jumlah di resep.',
        ]);

        $semuaObat = collect($v['obat'] ?? [])->concat(collect($v['racikan'] ?? [])->flatMap(fn ($r) => $r['bahan']));
        $barang = Product::whereIn('kd_barang', $semuaObat->pluck('kd_barang')->unique()->all())->get()->keyBy(fn ($b) => (string) $b->kd_barang);
        if ($barang->count() !== $semuaObat->pluck('kd_barang')->unique()->count()) {
            throw ValidationException::withMessages(['obat' => 'Ada obat yang tidak ditemukan di master barang.']);
        }

        try {
            $ditahan = DB::transaction(function () use ($v, $kunjungan, $admin, $barang, $semuaObat) {
                $k = Kunjungan::with(['pasien', 'poli'])->whereKey($kunjungan->id_kunjungan)->lockForUpdate()->firstOrFail();
                if ($tolak = $this->alasanTolak($k)) {
                    throw new RuntimeException($tolak);
                }

                $pem = Pemeriksaan::firstOrCreate(['id_kunjungan' => $k->id_kunjungan], ['id_pasien' => $k->id_pasien, 'subjektif' => $k->keluhan]);
                $resep = $pem->resep()->first();
                $terkunci = $this->resepTerkunci($resep);
                if (empty($v['tindakan']) && $semuaObat->isEmpty() && ! $terkunci) {
                    throw new RuntimeException('Isi minimal satu tindakan atau satu obat.');
                }

                // Dokter pemeriksa berubah -> persetujuan dokter sebelumnya tidak berlaku lagi
                $pem->update(['id_dokter' => $v['id_dokter']] + ($pem->id_dokter != $v['id_dokter'] ? ['id_admin_verif' => null, 'waktu_verif' => null] : []));
                $this->simpanTindakan($pem, $v['tindakan'] ?? [], $admin);

                $ditahan = [];
                if (! $terkunci) {
                    $ditahan = $this->simpanResep($k, $pem, $resep, $v, $barang, $semuaObat, $admin);
                } elseif ($resep->id_dokter != $v['id_dokter']) {
                    $resep->update(['id_dokter' => $v['id_dokter']]);
                }

                $resep = $pem->resep()->first();
                $diFarmasi = $resep && in_array($resep->status, ['dikirim', 'ditelaah', 'disiapkan'], true);
                $k->update([
                    'id_dokter' => $v['id_dokter'],
                    'status' => $diFarmasi ? 'farmasi' : 'kasir',
                    'waktu_mulai_periksa' => $k->waktu_mulai_periksa ?? now(),
                    'waktu_selesai_periksa' => $k->waktu_selesai_periksa ?? now(),
                ]);

                return $ditahan;
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $ke = redirect()->route('inventory.kasir-klinik.show', $kunjungan->id_kunjungan);

        return $ditahan
            ? $ke->with('error', 'Tersimpan, tetapi resep DITAHAN karena cocok dengan riwayat alergi pasien: ' . implode(', ', $ditahan) . '. Panggil apoteker untuk menelaah di menu Farmasi.')
            : $ke->with('success', 'Tersimpan. Periksa rinciannya, lalu proses pembayaran.');
    }

    /** Catat penyerahan obat: petugas yang benar-benar menyerahkan + akun yang mencatat. */
    public function serahkan(Request $request, Kunjungan $kunjungan)
    {
        $this->pastikanAktif();
        $v = $request->validate([
            'id_admin_serah' => 'required|exists:admin,id_admin',
            'nm_penerima' => 'required|string|max:100',
            'hubungan_penerima' => 'required|string|max:50',
        ], ['id_admin_serah.required' => 'Pilih petugas yang menyerahkan obat.']);

        if (! Tagihan::where('id_kunjungan', $kunjungan->id_kunjungan)->where('status', 'lunas')->exists()) {
            return back()->with('error', 'Tagihan belum dibayar.');
        }

        $berhasil = DB::transaction(function () use ($kunjungan, $v) {
            $resep = Resep::where('id_kunjungan', $kunjungan->id_kunjungan)->where('status', 'disiapkan')->lockForUpdate()->first();
            if (! $resep) {
                return false;
            }
            $resep->update($v + [
                'status' => 'diserahkan',
                'waktu_serah' => now(),
                'id_admin_catat_serah' => Auth::guard('admin')->id(),
            ]);
            $kunjungan->update(['status' => 'selesai', 'waktu_selesai' => now()]);

            return true;
        });

        return back()->with($berhasil ? 'success' : 'error', $berhasil ? 'Penyerahan obat tercatat.' : 'Obat belum disiapkan atau sudah diserahkan.');
    }

    // ===================== INTERNAL =====================

    private function pastikanAktif(): void
    {
        abort_unless(Fitur::isPenyalinanAktif(), 404);
    }

    private function alasanTolak(Kunjungan $k): ?string
    {
        return match (true) {
            $k->status === 'batal' => 'Kunjungan ini dibatalkan.',
            Tagihan::where('id_kunjungan', $k->id_kunjungan)->where('status', 'lunas')->exists() => 'Kunjungan ini sudah dibayar. Untuk koreksi, minta pemilik membatalkan pembayarannya dulu.',
            default => null,
        };
    }

    /** Resep hanya boleh ditulis ulang bila hasil salinan kasir sendiri dan belum disentuh apoteker / diserahkan. */
    private function resepTerkunci(?Resep $r): bool
    {
        if (! $r || in_array($r->status, ['draft', 'batal'], true)) {
            return false;
        }

        return $r->status === 'diserahkan' || ! $r->id_admin_input || $r->id_admin_telaah;
    }

    private function simpanTindakan(Pemeriksaan $pem, array $baris, $admin): void
    {
        $lama = $pem->tindakan()->get();
        $master = Tindakan::whereIn('id_tindakan', collect($baris)->pluck('id_tindakan')->filter())->get()->keyBy('id_tindakan');

        $pem->tindakan()->delete();
        foreach ($baris as $t) {
            $m = ! empty($t['id_tindakan']) ? $master[$t['id_tindakan']] : null;
            $nama = $m->nm_tindakan ?? $t['nm_tindakan'];
            $qty = (float) $t['qty'];
            $tarif = (float) $t['tarif'];
            // Baris yang tidak berubah mempertahankan petugas & jam input semula.
            $sama = $lama->first(fn ($l) => $l->id_admin_input && $l->id_tindakan == ($m->id_tindakan ?? 0) && $l->nm_tindakan === $nama
                && abs($l->qty - $qty) < 0.001 && abs($l->tarif - $tarif) < 0.001);

            $pem->tindakan()->create([
                'id_tindakan' => $m->id_tindakan ?? 0,
                'nm_tindakan' => $nama,
                'qty' => $qty,
                'tarif' => $tarif,
                'tarif_standar' => $m?->tarif,
                'subtotal' => round($qty * $tarif, 2),
                'alasan_tarif' => $t['alasan_tarif'] ?? null,
                'id_admin_input' => $sama->id_admin_input ?? $admin->id_admin,
                'waktu_input' => $sama->waktu_input ?? now(),
            ] + Tindakan::pecahTarif($m, $tarif, $qty));
        }
    }

    /** @return array<int, string> nama obat yang membuat resep ditahan (cocok alergi) */
    private function simpanResep(Kunjungan $k, Pemeriksaan $pem, ?Resep $resep, array $v, $barang, $semuaObat, $admin): array
    {
        if ($resep && $resep->status === 'disiapkan') {
            $this->penyiapan->batalSiap($resep); // stok kembali dulu, lalu ditulis ulang
        }
        if ($semuaObat->isEmpty()) {
            $resep?->update(['status' => 'batal', 'alasan_batal' => 'Dihapus kasir saat mengubah salinan']);

            return [];
        }
        if (! $k->poli->id_lokasi_depo) {
            throw new RuntimeException('Poli belum punya depo farmasi. Atur di menu Poli & Dokter.');
        }

        $penjamin = Penjamin::find($k->id_penjamin) ?? Penjamin::where('kd_penjamin', 'UMUM')->first();
        $data = [
            'id_dokter' => $v['id_dokter'],
            'id_lokasi_depo' => $k->poli->id_lokasi_depo,
            'id_penjamin' => $penjamin?->id_penjamin,
            'status' => 'dikirim',
            'id_admin_input' => $admin->id_admin,
            // resep yang pernah dibatalkan dipakai ulang -> bersihkan jejak lamanya
            'hasil_telaah' => null, 'telaah' => null, 'catatan_telaah' => null, 'id_admin_telaah' => null, 'waktu_telaah' => null, 'alasan_batal' => null,
        ];
        if ($resep) {
            $resep->detail()->delete();
            $resep->racikan()->delete();
            $resep->update($data);
        } else {
            $resep = Resep::create($data + [
                'no_resep' => Resep::nomorBaru(), 'id_kunjungan' => $k->id_kunjungan, 'id_pemeriksaan' => $pem->id_pemeriksaan,
                'id_pasien' => $k->id_pasien, 'tgl_resep' => now(),
            ]);
        }

        $qtySiap = [];
        $tulis = function (array $o, array $lain) use ($resep, $barang, $penjamin, &$qtySiap) {
            $b = $barang[(string) $o['kd_barang']];
            $h = $penjamin ? $this->harga->harga($b, $penjamin)['harga'] : (float) $b->hrgjual_barang;
            $d = $resep->detail()->create($lain + ['kd_barang' => (string) $b->kd_barang, 'nm_barang' => $b->nm_barang, 'satuan' => $b->sat_barang,
                'qty' => $o['qty'], 'harga' => $h, 'subtotal' => round($h * $o['qty'], 2)]);
            $qtySiap[$d->id_resep_detail] = (float) $o['qty_siap'];
        };
        foreach ($v['obat'] ?? [] as $o) {
            $tulis($o, ['signa' => $o['signa'], 'aturan' => $o['aturan'] ?? null]);
        }
        foreach ($v['racikan'] ?? [] as $r) {
            $rac = $resep->racikan()->create(['nm_racikan' => $r['nm_racikan'], 'bentuk' => $r['bentuk'], 'jumlah' => $r['jumlah'],
                'signa' => $r['signa'], 'aturan' => $r['aturan'] ?? null]);
            foreach ($r['bahan'] as $bh) {
                $tulis($bh, ['id_racikan' => $rac->id_racikan]);
            }
        }

        $token = Alergi::token($k->pasien->alergi);
        $ditahan = $barang->filter(fn ($b) => Alergi::cocok($token, $b->nm_barang . ' ' . strip_tags((string) $b->zataktif)))->pluck('nm_barang')->values()->all();
        if ($ditahan) {
            return $ditahan;
        }

        $this->cekStok($resep, $barang, $qtySiap);
        $this->penyiapan->siapkan($resep, $qtySiap, [], $admin, 'dikirim');

        return [];
    }

    /** Pesan stok kurang yang menyebut nama obat (bukan kode) dan semua obat sekaligus. */
    private function cekStok(Resep $resep, $barang, array $qtySiap): void
    {
        $this->penyiapan->sinkronDiam($barang->keys()->map(fn ($kd) => (string) $kd)->all());
        $kurang = [];
        foreach ($resep->detail()->get()->groupBy('kd_barang') as $kd => $baris) {
            $minta = $baris->sum(fn ($d) => $qtySiap[$d->id_resep_detail]);
            $ada = $this->saldo($resep->id_lokasi_depo, (string) $kd);
            if ($minta > $ada + 0.0001) {
                $kurang[] = "{$baris[0]->nm_barang} (stok " . (float) $ada . ', diberikan ' . (float) $minta . ')';
            }
        }
        if ($kurang) {
            throw new RuntimeException('Stok depo tidak cukup: ' . implode('; ', $kurang) . '. Ubah kolom "Diberikan" (boleh 0) atau tambah stok depo lewat Distribusi.');
        }
    }

    private function saldo(int $idLokasi, string $kd): float
    {
        return (float) DB::table('stok_lokasi')->where('id_lokasi', $idLokasi)->where('kd_barang', $kd)->sum('qty');
    }

    /** Isi awal form: dari input yang gagal validasi, atau dari salinan yang sudah tersimpan. */
    private function dataAwal(Kunjungan $k, ?Pemeriksaan $pem): array
    {
        if (session()->hasOldInput('id_dokter')) {
            $lama = ['tindakan' => array_values(old('tindakan', [])), 'obat' => array_values(old('obat', [])),
                'racikan' => array_map(fn ($r) => ['bahan' => array_values($r['bahan'] ?? [])] + $r, array_values(old('racikan', [])))];
        } else {
            $r = $pem?->resep && ! in_array($pem->resep->status, ['batal', 'draft'], true) ? $pem->resep : null;
            $obat = fn ($d) => ['kd_barang' => $d->kd_barang, 'qty' => $d->qty, 'qty_siap' => $d->qty_siap ?? $d->qty, 'signa' => $d->signa, 'aturan' => $d->aturan];
            $lama = [
                'tindakan' => $pem ? $pem->tindakan->map(fn ($t) => ['id_tindakan' => $t->id_tindakan ?: null, 'nm_tindakan' => $t->nm_tindakan,
                    'qty' => $t->qty, 'tarif' => $t->tarif, 'alasan_tarif' => $t->alasan_tarif])->all() : [],
                'obat' => $r ? $r->detail->whereNull('id_racikan')->map($obat)->values()->all() : [],
                'racikan' => $r ? $r->racikan->map(fn ($rc) => ['nm_racikan' => $rc->nm_racikan, 'bentuk' => $rc->bentuk, 'jumlah' => $rc->jumlah,
                    'signa' => $rc->signa, 'aturan' => $rc->aturan, 'bahan' => $r->detail->where('id_racikan', $rc->id_racikan)->map($obat)->values()->all()])->all() : [],
            ];
        }

        $master = Tindakan::whereIn('id_tindakan', array_filter(array_column($lama['tindakan'], 'id_tindakan')))->get()->keyBy('id_tindakan');
        $lama['tindakan'] = array_map(function ($t) use ($master) {
            $m = $master[$t['id_tindakan'] ?? 0] ?? null;

            return ['nm_tindakan' => $m->nm_tindakan ?? ($t['nm_tindakan'] ?? ''), 'standar' => $m?->tarif] + $t;
        }, $lama['tindakan']);

        $kd = array_merge(array_column($lama['obat'], 'kd_barang'), ...array_map(fn ($r) => array_column($r['bahan'], 'kd_barang'), $lama['racikan']));
        $barang = Product::whereIn('kd_barang', $kd)->get()->keyBy(fn ($b) => (string) $b->kd_barang);
        $penjamin = Penjamin::find($k->id_penjamin) ?? Penjamin::where('kd_penjamin', 'UMUM')->first();
        $token = Alergi::token($k->pasien->alergi);
        $lengkapi = function (array $o) use ($barang, $penjamin, $token, $k) {
            $b = $barang[(string) ($o['kd_barang'] ?? '')] ?? null;

            return $b ? $o + ['nm_barang' => $b->nm_barang, 'satuan' => $b->sat_barang, 'saldo' => $this->saldo((int) $k->poli->id_lokasi_depo, (string) $b->kd_barang),
                'harga' => $penjamin ? $this->harga->harga($b, $penjamin)['harga'] : (float) $b->hrgjual_barang,
                'alergi' => Alergi::cocok($token, $b->nm_barang . ' ' . strip_tags((string) $b->zataktif))] : null;
        };
        $lama['obat'] = array_values(array_filter(array_map($lengkapi, $lama['obat'])));
        $lama['racikan'] = array_map(fn ($r) => ['bahan' => array_values(array_filter(array_map($lengkapi, $r['bahan'])))] + $r, $lama['racikan']);

        return $lama;
    }
}
