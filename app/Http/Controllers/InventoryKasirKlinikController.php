<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\CaraBayar;
use App\Models\Fitur;
use App\Models\JurnalKas;
use App\Models\Kunjungan;
use App\Models\Penjamin;
use App\Models\Resep;
use App\Models\Setheader;
use App\Models\Tagihan;
use App\Models\WaktuKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Klinik > Kasir Klinik (module flag: kasirklinik).
 *
 * Tagihan gabungan per kunjungan: tindakan (tarif dibekukan saat dokter mencatat) + obat (nota RSP- dari farmasi)
 * + biaya lain - diskon (khusus jasa). Porsi penjamin (ditanggung %) menjadi piutang penjamin.
 *
 * Pencatatan ke modul lama:
 *  - Obat  : nota trkasir RSP- yang dibuat farmasi dilunasi (tgl/shift/cara bayar diperbarui) -> ikut "tutup shift".
 *            Bila ada porsi penjamin: cara bayar = PIUTANG PENJAMIN (tidak ikut tutup shift), porsi pasien dicatat ke Jurnal Kas.
 *  - Jasa  : porsi pasien dicatat ke Jurnal Kas "Pendapatan Jasa Klinik" (kd_referensi = no tagihan).
 */
class InventoryKasirKlinikController extends Controller
{
    public function index(Request $request)
    {
        $tgl = $request->query('tgl', now()->toDateString());
        $modeSalin = Fitur::isPenyalinanAktif();

        $menunggu = Kunjungan::with(['pasien', 'poli', 'dokter', 'penjamin'])
            ->where('tgl_kunjungan', '<=', $tgl)
            ->where(function ($q) use ($modeSalin) {
                $q->where('status', 'kasir')
                    ->orWhere(fn ($f) => $f->where('status', 'farmasi')
                        ->whereExists(fn ($r) => $r->from('resep')->whereColumn('resep.id_kunjungan', 'kunjungan.id_kunjungan')
                            ->whereIn('resep.status', $modeSalin ? ['dikirim', 'ditelaah', 'disiapkan', 'diserahkan'] : ['disiapkan', 'diserahkan'])));
            })
            ->whereNotExists(fn ($t) => $t->from('tagihan')->whereColumn('tagihan.id_kunjungan', 'kunjungan.id_kunjungan')->where('tagihan.status', 'lunas'))
            ->when($modeSalin, fn ($q) => $q->whereNotIn('id_kunjungan', Kunjungan::belumDisalinKasir()->select('id_kunjungan')))
            ->orderBy('tgl_kunjungan')->orderBy('waktu_selesai_periksa')
            ->get();

        $lunas = Tagihan::with(['pasien', 'penjamin', 'carabayar', 'kasir'])
            ->whereDate('tgl_bayar', $tgl)->orderByDesc('id_tagihan')->get();

        return view('inventory.klinik.kasir.index', [
            'judul' => 'Inventory',
            'tgl' => $tgl,
            'menunggu' => $menunggu,
            'statusResep' => Resep::whereIn('id_kunjungan', $menunggu->pluck('id_kunjungan'))->pluck('status', 'id_kunjungan'),
            'modeSalin' => $modeSalin,
            'belumDisalin' => $modeSalin ? Kunjungan::with(['pasien', 'poli', 'dokter', 'penjamin'])
                ->where(fn ($q) => $q->where(fn ($w) => $w->whereDate('tgl_kunjungan', $tgl)->whereIn('status', ['menunggu', 'dipanggil', 'diperiksa']))
                    ->orWhere(fn ($w) => $w->where('tgl_kunjungan', '<=', $tgl)->belumDisalinKasir()))
                ->orderByRaw("status = 'kasir' DESC")->orderBy('waktu_selesai_periksa')->orderBy('waktu_daftar')->get() : collect(),
            'lunas' => $lunas,
            'shiftBuka' => $this->shiftBuka() !== null,
        ]);
    }

    /** Dipantau halaman Kasir Klinik: pasien yang baru ditandai selesai diperiksa dan menunggu diinput. */
    public function selesaiPeriksa()
    {
        abort_unless(Fitur::isPenyalinanAktif(), 404);

        return response()->json(Kunjungan::with(['pasien', 'poli'])->belumDisalinKasir()->where('tgl_kunjungan', now()->toDateString())
            ->orderBy('waktu_selesai_periksa')->get()->map(fn ($k) => ['id' => $k->id_kunjungan, 'waktu' => $k->waktu_selesai_periksa?->timestamp,
                'kode' => $k->kodeAntrian(), 'nama' => $k->pasien->nm_pasien, 'url' => route('inventory.kasir-klinik.salin', $k->id_kunjungan)]));
    }

    public function show(Kunjungan $kunjungan)
    {
        $kunjungan->load(['pasien', 'poli', 'dokter', 'penjamin']);
        $tagihan = Tagihan::with(['detail', 'carabayar', 'kasir'])->where('id_kunjungan', $kunjungan->id_kunjungan)
            ->where('status', 'lunas')->first();

        return view('inventory.klinik.kasir.show', [
            'judul' => 'Inventory',
            'k' => $kunjungan,
            'tagihan' => $tagihan,
            'rincian' => $tagihan ? null : $this->rincian($kunjungan),
            'carabayar' => CaraBayar::whereNotIn('nm_carabayar', ['PIUTANG PENJAMIN', 'BELUM DIBAYAR'])->orderBy('urutan')->get(),
            'shiftBuka' => $this->shiftBuka() !== null,
            'riwayatBatal' => Tagihan::where('id_kunjungan', $kunjungan->id_kunjungan)->where('status', 'batal')->get(),
            'admin' => Auth::guard('admin')->user(),
            'modeSalin' => $modeSalin = Fitur::isPenyalinanAktif(),
            'resepSerah' => $modeSalin && $tagihan ? Resep::where('id_kunjungan', $kunjungan->id_kunjungan)->where('status', 'disiapkan')->first() : null,
            'staf' => $modeSalin ? Admin::bukanAkunMysifa()->where('blokir', 'N')->orderBy('nama_lengkap')->get() : collect(),
        ]);
    }

    public function bayar(Request $request, Kunjungan $kunjungan)
    {
        $admin = Auth::guard('admin')->user();
        $shift = $this->shiftBuka();
        if (! $shift) {
            return back()->with('error', 'Shift kasir belum dibuka. Buka shift di menu Buka/Tutup Kasir terlebih dahulu.');
        }

        $v = $request->validate([
            'id_carabayar' => 'required|exists:carabayar,id_carabayar',
            'diskon' => 'nullable|numeric|min:0',
            'alasan_diskon' => 'nullable|string|max:255',
            'bayar' => 'nullable|numeric|min:0',
            'lain' => 'nullable|array',
            'lain.*.uraian' => 'required|string|max:150',
            'lain.*.qty' => 'required|numeric|gt:0',
            'lain.*.harga' => 'required|numeric|min:0',
        ]);
        if (($v['diskon'] ?? 0) > 0 && blank($v['alasan_diskon'] ?? null)) {
            throw ValidationException::withMessages(['alasan_diskon' => 'Tulis alasan diskon.']);
        }

        $r = $this->rincian($kunjungan);
        if ($r['penghalang']) {
            return back()->withInput()->with('error', $r['penghalang']);
        }

        $lain = collect($v['lain'] ?? [])->map(fn ($l) => $l + ['subtotal' => round($l['qty'] * $l['harga'], 2)]);
        $jasa = $r['subtotal_tindakan'] + $lain->sum('subtotal');
        $diskon = (float) ($v['diskon'] ?? 0);
        if ($diskon > $jasa + 0.001) {
            throw ValidationException::withMessages(['diskon' => 'Diskon hanya berlaku untuk jasa/tindakan dan biaya lain (maks. Rp ' . number_format($jasa, 0, ',', '.') . ').']);
        }

        $persen = $r['ditanggung_persen'];
        $jasaNet = $jasa - $diskon;
        $obat = $r['subtotal_obat'];
        $total = $jasaNet + $obat;
        $ditanggung = round($total * $persen / 100, 2);
        $pasien = round($total - $ditanggung, 2);
        $cb = CaraBayar::find($v['id_carabayar']);
        $tunai = stripos($cb->nm_carabayar, 'tunai') !== false || stripos($cb->nm_carabayar, 'cash') !== false;
        $bayar = (float) ($v['bayar'] ?? $pasien);
        if ($tunai && $bayar + 0.001 < $pasien) {
            throw ValidationException::withMessages(['bayar' => 'Uang yang diterima kurang dari yang harus dibayar pasien.']);
        }

        try {
            $tagihan = DB::transaction(function () use ($kunjungan, $r, $lain, $diskon, $v, $total, $ditanggung, $pasien, $persen, $bayar, $tunai, $cb, $admin, $shift, $obat, $jasaNet) {
                if (Tagihan::where('id_kunjungan', $kunjungan->id_kunjungan)->where('status', 'lunas')->lockForUpdate()->exists()) {
                    throw new RuntimeException('Kunjungan ini sudah dibayar.');
                }

                $t = Tagihan::create([
                    'no_tagihan' => Tagihan::nomorBaru(),
                    'id_kunjungan' => $kunjungan->id_kunjungan,
                    'id_pasien' => $kunjungan->id_pasien,
                    'id_penjamin' => $r['penjamin']?->id_penjamin,
                    'subtotal_tindakan' => $r['subtotal_tindakan'],
                    'subtotal_obat' => $obat,
                    'subtotal_lain' => $lain->sum('subtotal'),
                    'diskon' => $diskon,
                    'alasan_diskon' => $diskon > 0 ? ($v['alasan_diskon'] ?? null) : null,
                    'total' => $total,
                    'ditanggung_persen' => $persen,
                    'ditanggung' => $ditanggung,
                    'dibayar_pasien' => $pasien,
                    'id_carabayar' => $cb->id_carabayar,
                    'bayar' => $tunai ? $bayar : $pasien,
                    'kembalian' => $tunai ? round($bayar - $pasien, 2) : 0,
                    'status' => 'lunas',
                    'status_klaim' => $ditanggung > 0 ? 'belum' : 'tidak_ada',
                    'tgl_bayar' => now(),
                    'shift' => (int) $shift->shift,
                    'id_admin' => $admin->id_admin,
                ]);

                foreach ($r['tindakan'] as $i) {
                    $t->detail()->create(['jenis' => 'tindakan', 'ref' => $i['ref'], 'uraian' => $i['uraian'], 'qty' => $i['qty'], 'harga' => $i['harga'], 'subtotal' => $i['subtotal']]);
                }
                foreach ($r['obat'] as $i) {
                    $t->detail()->create(['jenis' => 'obat', 'ref' => $i['ref'], 'uraian' => $i['uraian'], 'qty' => $i['qty'], 'harga' => $i['harga'], 'subtotal' => $i['subtotal']]);
                }
                foreach ($lain as $l) {
                    $t->detail()->create(['jenis' => 'lain', 'uraian' => $l['uraian'], 'qty' => $l['qty'], 'harga' => $l['harga'], 'subtotal' => $l['subtotal']]);
                }

                // ---- modul lama ----
                $porsiPasienObat = round($obat * (1 - $persen / 100), 2);
                if ($r['resep'] && $obat > 0) {
                    $piutang = $persen > 0;
                    DB::table('trkasir')->where('kd_trkasir', $r['resep']->no_resep)->update([
                        'tgl_trkasir' => now()->toDateString(),
                        'shift' => (int) $shift->shift,
                        'waktu_trx' => now(),
                        'id_carabayar' => $piutang ? $this->idCarabayarPiutang() : $cb->id_carabayar,
                        'dp_bayar' => $piutang ? $porsiPasienObat : $obat,
                        'sisa_bayar' => $piutang ? round($obat - $porsiPasienObat, 2) : 0,
                        'ket_trkasir' => 'RESEP KLINIK ' . $r['resep']->no_resep . ' - LUNAS ' . $t->no_tagihan . ($piutang ? ' (sebagian ditanggung ' . ($r['penjamin']->nm_penjamin ?? 'penjamin') . ')' : ''),
                    ]);
                }

                $porsiPasienJasa = round($jasaNet * (1 - $persen / 100), 2);
                $keJurnal = $porsiPasienJasa + ($persen > 0 ? $porsiPasienObat : 0);
                if ($keJurnal > 0) {
                    JurnalKas::create([
                        'tanggal' => now()->toDateString(),
                        'ket' => "Kasir klinik {$t->no_tagihan} - {$kunjungan->pasien->nm_pasien}" . ($persen > 0 && $porsiPasienObat > 0 ? ' (jasa + porsi obat)' : ' (jasa/tindakan)'),
                        'petugas' => mb_substr($admin->nama_lengkap, 0, 30),
                        'idjenis' => $this->idJenisJurnal('Pendapatan Jasa Klinik'),
                        'kd_referensi' => $t->no_tagihan,
                        'debit' => 0,
                        'kredit' => (int) round($keJurnal),
                        'carabayar' => $tunai ? 'TUNAI' : 'TRANSFER',
                        'current' => now(),
                    ]);
                    app(InventoryJurnalkasController::class)->recomputeSaldo();
                }

                // Status kunjungan: selesai bila obat sudah diserahkan / tidak ada resep
                $resepBelumSerah = $r['resep'] && $r['resep']->status === 'disiapkan';
                $kunjungan->update($resepBelumSerah ? [] : ['status' => 'selesai', 'waktu_selesai' => now()]);

                return $t;
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('inventory.kasir-klinik.show', $kunjungan->id_kunjungan)
            ->with('success', "Pembayaran {$tagihan->no_tagihan} berhasil." . ($tagihan->kembalian > 0 ? ' Kembalian Rp ' . number_format($tagihan->kembalian, 0, ',', '.') . '.' : ''))
            ->with('cetak_kuitansi', $tagihan->id_tagihan);
    }

    /** Kuitansi untuk pasien: global, tanpa rincian. */
    public function kuitansi(Tagihan $tagihan)
    {
        $tagihan->load(['detail', 'pasien', 'penjamin', 'kasir']);

        return view('inventory.klinik.kasir.kuitansi', ['t' => $tagihan, 'header' => Setheader::first()]);
    }

    /** Rincian tindakan, obat, dan biaya lain (bila diminta). */
    public function detailPembayaran(Tagihan $tagihan)
    {
        $tagihan->load(['detail', 'pasien', 'penjamin', 'carabayar', 'kasir', 'kunjungan.poli', 'kunjungan.dokter']);

        return view('inventory.klinik.kasir.detail-pembayaran', ['t' => $tagihan, 'header' => Setheader::first()]);
    }

    /** KHUSUS PEMILIK: batalkan pembayaran (koreksi). */
    public function batal(Request $request, Tagihan $tagihan)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isPemilik(), 403, 'Hanya pemilik yang dapat membatalkan pembayaran.');
        $v = $request->validate(['alasan_batal' => 'required|string|max:255']);
        if ($tagihan->status !== 'lunas') {
            return back()->with('error', 'Tagihan ini sudah dibatalkan.');
        }
        if (DB::table('bayar_jasa_medis_detail')->where('id_tagihan', $tagihan->id_tagihan)->exists()) {
            return back()->with('error', 'Jasa medis tagihan ini sudah dibayarkan ke dokter. Batalkan pembayaran jasa medisnya terlebih dahulu.');
        }
        if ($tagihan->status_klaim === 'lunas') {
            return back()->with('error', 'Klaim penjamin untuk tagihan ini sudah dilunasi. Batalkan pelunasan klaim terlebih dahulu.');
        }

        DB::transaction(function () use ($tagihan, $v) {
            DB::table('jurnal')->where('kd_referensi', $tagihan->no_tagihan)->delete();
            app(InventoryJurnalkasController::class)->recomputeSaldo();

            $resep = Resep::where('id_kunjungan', $tagihan->id_kunjungan)->whereIn('status', ['disiapkan', 'diserahkan'])->first();
            if ($resep) {
                DB::table('trkasir')->where('kd_trkasir', $resep->no_resep)->update([
                    'id_carabayar' => (int) DB::table('carabayar')->where('nm_carabayar', 'BELUM DIBAYAR')->value('id_carabayar'), 'dp_bayar' => 0, 'sisa_bayar' => DB::raw('ttl_trkasir'),
                    'ket_trkasir' => 'RESEP KLINIK ' . $resep->no_resep . ' - BELUM DIBAYAR (pembayaran ' . $tagihan->no_tagihan . ' dibatalkan)',
                ]);
            }

            $tagihan->update(['status' => 'batal', 'alasan_batal' => $v['alasan_batal'], 'status_klaim' => 'tidak_ada']);
            Kunjungan::whereKey($tagihan->id_kunjungan)->update([
                'status' => $resep && $resep->status === 'disiapkan' ? 'farmasi' : 'kasir',
                'waktu_selesai' => null,
            ]);
        });

        return redirect()->route('inventory.kasir-klinik.show', $tagihan->id_kunjungan)->with('success', "Pembayaran {$tagihan->no_tagihan} dibatalkan. Kunjungan kembali ke antrean kasir.");
    }

    // ===================== PIUTANG PENJAMIN =====================

    public function piutang(Request $request)
    {
        $idPenjamin = $request->query('penjamin');
        $status = $request->query('status', 'belum');

        $data = Tagihan::with(['pasien', 'penjamin', 'kunjungan'])
            ->where('status', 'lunas')
            ->where('status_klaim', $status === 'lunas' ? 'lunas' : 'belum')
            ->when($idPenjamin, fn ($q) => $q->where('id_penjamin', $idPenjamin))
            ->orderBy('tgl_bayar')
            ->get();

        return view('inventory.klinik.kasir.piutang', [
            'judul' => 'Inventory',
            'data' => $data,
            'status' => $status,
            'idPenjamin' => $idPenjamin,
            'penjamin' => Penjamin::where('ditanggung_persen', '>', 0)->orderBy('nm_penjamin')->get(),
            'rekap' => Tagihan::where('status', 'lunas')->where('status_klaim', 'belum')->groupBy('id_penjamin')
                ->selectRaw('id_penjamin, COUNT(*) AS jml, SUM(ditanggung) AS nilai')->get()->keyBy('id_penjamin'),
        ]);
    }

    /** Tandai klaim penjamin sudah dibayar (dana masuk). */
    public function klaimLunas(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isPemilik() || $admin->isApoteker(), 403);
        $v = $request->validate([
            'id' => 'required|array|min:1',
            'id.*' => 'integer|exists:tagihan,id_tagihan',
            'ket_klaim' => 'nullable|string|max:255',
        ]);

        $jumlah = 0;
        DB::transaction(function () use ($v, $admin, &$jumlah) {
            $list = Tagihan::whereIn('id_tagihan', $v['id'])->where('status', 'lunas')->where('status_klaim', 'belum')->lockForUpdate()->get();
            foreach ($list as $t) {
                JurnalKas::create([
                    'tanggal' => now()->toDateString(),
                    'ket' => "Klaim {$t->penjamin?->nm_penjamin} {$t->no_tagihan} - {$t->pasien->nm_pasien}" . (($v['ket_klaim'] ?? '') ? ' | ' . $v['ket_klaim'] : ''),
                    'petugas' => mb_substr($admin->nama_lengkap, 0, 30),
                    'idjenis' => $this->idJenisJurnal('Pelunasan Klaim Penjamin'),
                    'kd_referensi' => $t->no_tagihan . '-KLAIM',
                    'debit' => 0,
                    'kredit' => (int) round($t->ditanggung),
                    'carabayar' => 'TRANSFER',
                    'current' => now(),
                ]);
                $resep = Resep::where('id_kunjungan', $t->id_kunjungan)->whereIn('status', ['disiapkan', 'diserahkan'])->first();
                if ($resep) {
                    DB::table('trkasir')->where('kd_trkasir', $resep->no_resep)->update(['dp_bayar' => DB::raw('ttl_trkasir'), 'sisa_bayar' => 0]);
                }
                $t->update(['status_klaim' => 'lunas', 'tgl_klaim_lunas' => now(), 'ket_klaim' => $v['ket_klaim'] ?? null]);
                $jumlah++;
            }
            app(InventoryJurnalkasController::class)->recomputeSaldo();
        });

        return back()->with('success', "{$jumlah} klaim ditandai lunas dan dicatat ke Jurnal Kas.");
    }

    // ===================== INTERNAL =====================

    /**
     * Rincian tagihan berjalan untuk satu kunjungan.
     *
     * @return array{tindakan: array, obat: array, subtotal_tindakan: float, subtotal_obat: float, resep: ?Resep,
     *               penjamin: ?Penjamin, ditanggung_persen: float, penghalang: ?string}
     */
    private function rincian(Kunjungan $kunjungan): array
    {
        $pem = DB::table('pemeriksaan')->where('id_kunjungan', $kunjungan->id_kunjungan)->first();
        $tindakan = $pem ? DB::table('pemeriksaan_tindakan')->where('id_pemeriksaan', $pem->id_pemeriksaan)->get()
            ->map(fn ($t) => ['ref' => 'T' . $t->id_tindakan, 'uraian' => $t->nm_tindakan, 'qty' => (float) $t->qty,
                'harga' => (float) $t->tarif, 'subtotal' => (float) $t->subtotal,
                'standar' => $t->id_admin_input ? $t->tarif_standar : (float) $t->tarif])->all() : [];

        $resep = Resep::with('detail', 'racikan')->where('id_kunjungan', $kunjungan->id_kunjungan)->whereNotIn('status', ['draft', 'batal'])->first();
        $obat = [];
        if ($resep && in_array($resep->status, ['disiapkan', 'diserahkan'], true)) {
            foreach ($resep->detail as $d) {
                if (($d->qty_siap ?? 0) <= 0) {
                    continue;
                }
                $rac = $d->id_racikan ? $resep->racikan->firstWhere('id_racikan', $d->id_racikan) : null;
                $obat[] = ['ref' => $resep->no_resep, 'uraian' => $d->nm_barang . ($rac ? ' (racikan ' . $rac->nm_racikan . ')' : ''),
                    'qty' => (float) $d->qty_siap, 'harga' => (float) $d->harga, 'subtotal' => (float) $d->subtotal];
            }
        }

        $penghalang = null;
        if ($kunjungan->status === 'batal') {
            $penghalang = 'Kunjungan ini dibatalkan.';
        } elseif (in_array($kunjungan->status, ['menunggu', 'dipanggil', 'diperiksa'], true)
            || (Fitur::isPenyalinanAktif() && $kunjungan->menungguInputKasir())) {
            $penghalang = Fitur::isPenyalinanAktif() ? 'Tindakan dan resep belum disalin dari buku status.' : 'Pasien belum selesai diperiksa dokter.';
        } elseif ($resep && in_array($resep->status, ['dikirim', 'ditelaah'], true)) {
            $penghalang = "Resep {$resep->no_resep} belum disiapkan farmasi (status: {$resep->statusLabel()}).";
        }

        $penjamin = $kunjungan->id_penjamin ? Penjamin::find($kunjungan->id_penjamin) : null;

        return [
            'tindakan' => $tindakan,
            'obat' => $obat,
            'subtotal_tindakan' => round(array_sum(array_column($tindakan, 'subtotal')), 2),
            // pakai total nota farmasi supaya sama persis dengan trkasir RSP-
            'subtotal_obat' => $resep && in_array($resep->status, ['disiapkan', 'diserahkan'], true) ? (float) $resep->total : 0.0,
            'resep' => $resep,
            'penjamin' => $penjamin,
            'ditanggung_persen' => (float) ($penjamin->ditanggung_persen ?? 0),
            'penghalang' => $penghalang,
        ];
    }

    private function shiftBuka(): ?WaktuKerja
    {
        return WaktuKerja::where('tanggal', now()->toDateString())->where('status', 'ON')->first();
    }

    private function idJenisJurnal(string $nama): int
    {
        return (int) DB::table('jenis_jurnal')->where('nm_jurnal', $nama)->value('idjenis');
    }

    private function idCarabayarPiutang(): int
    {
        return (int) DB::table('carabayar')->where('nm_carabayar', 'PIUTANG PENJAMIN')->value('id_carabayar');
    }
}
