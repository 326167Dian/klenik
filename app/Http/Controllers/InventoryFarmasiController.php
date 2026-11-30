<?php

namespace App\Http\Controllers;

use App\Models\Lokasi;
use App\Models\Product;
use App\Models\Resep;
use App\Models\ResepDetailBatch;
use App\Models\WaktuKerja;
use App\Services\StokLokasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Klinik > Farmasi / Antrean Resep (module flag: farmasi).
 *
 *  dikirim (dari dokter)
 *    -> TELAAH (khusus apoteker)                               -> ditelaah
 *    -> PENYIAPAN (apoteker / TTK): stok keluar FEFO dari depo,
 *       nota penjualan RSP-... berstatus belum dibayar           -> disiapkan
 *    -> PENYERAHAN + PIO (khusus apoteker)                      -> diserahkan, kunjungan -> kasir
 *  Batal: sebelum disiapkan (apoteker); setelah disiapkan bisa "batalkan penyiapan" (stok kembali).
 */
class InventoryFarmasiController extends Controller
{
    public function __construct(private StokLokasiService $stok)
    {
    }

    public function index(Request $request)
    {
        $tgl = $request->query('tgl', now()->toDateString());
        $status = $request->query('status', 'aktif');
        $idDepo = $request->query('depo');

        $data = Resep::with(['pasien', 'dokter', 'kunjungan.poli', 'depo', 'penjamin'])
            ->withCount('detail')
            ->whereDate('tgl_resep', $tgl)
            ->where('status', '!=', 'draft')
            ->when($status === 'aktif', fn ($q) => $q->whereIn('status', ['dikirim', 'ditelaah', 'disiapkan']))
            ->when($status && $status !== 'aktif' && $status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($idDepo, fn ($q) => $q->where('id_lokasi_depo', $idDepo))
            ->orderByRaw("FIELD(status, 'dikirim', 'ditelaah', 'disiapkan', 'diserahkan', 'batal')")
            ->orderBy('tgl_resep')
            ->get();

        $rekap = Resep::whereDate('tgl_resep', $tgl)->where('status', '!=', 'draft')
            ->groupBy('status')->selectRaw('status, COUNT(*) AS jml')->pluck('jml', 'status');
        $rataTunggu = Resep::whereDate('tgl_resep', $tgl)->where('status', 'diserahkan')->get()->avg(fn ($r) => $r->waktuTunggu());

        return view('inventory.klinik.farmasi.index', [
            'judul' => 'Inventory',
            'data' => $data,
            'tgl' => $tgl,
            'status' => $status,
            'idDepo' => $idDepo,
            'depo' => Lokasi::aktif()->where('jenis', '!=', 'ruangan')->orderBy('kd_lokasi')->get(),
            'rekap' => $rekap,
            'rataTunggu' => $rataTunggu,
        ]);
    }

    public function show(Resep $resep)
    {
        abort_if($resep->status === 'draft', 404, 'Resep masih draft di dokter.');
        $resep->load(['pasien', 'dokter', 'kunjungan.poli', 'depo', 'penjamin', 'detail.batch', 'racikan',
            'penelaah', 'penyiap', 'penyerah']);

        $pem = DB::table('pemeriksaan')->where('id_pemeriksaan', $resep->id_pemeriksaan)->first();
        $diagnosa = DB::table('pemeriksaan_diagnosa')->where('id_pemeriksaan', $resep->id_pemeriksaan)->orderByRaw("FIELD(jenis, 'primer', 'sekunder')")->get();

        // Stok depo saat ini per barang (untuk penyiapan)
        $kd = $resep->detail->pluck('kd_barang')->unique()->all();
        if (in_array($resep->status, ['dikirim', 'ditelaah'], true)) {
            $this->sinkronDiam($kd);
        }
        $stokDepo = DB::table('stok_lokasi')->where('id_lokasi', $resep->id_lokasi_depo)->whereIn('kd_barang', $kd)
            ->groupBy('kd_barang')->selectRaw('kd_barang, SUM(qty) AS saldo')->pluck('saldo', 'kd_barang');
        $barang = Product::whereIn('kd_barang', $kd)->get(['kd_barang', 'zataktif', 'dosis', 'jenisobat'])->keyBy(fn ($b) => (string) $b->kd_barang);

        // Riwayat obat 30 hari terakhir pasien (cek duplikasi)
        $riwayatObat = DB::table('resep_detail as d')->join('resep as r', 'r.id_resep', '=', 'd.id_resep')
            ->where('r.id_pasien', $resep->id_pasien)->where('r.id_resep', '!=', $resep->id_resep)
            ->where('r.status', 'diserahkan')->where('r.tgl_resep', '>=', now()->subDays(30))
            ->orderByDesc('r.tgl_resep')->limit(20)
            ->get(['r.tgl_resep', 'r.no_resep', 'd.nm_barang', 'd.qty_siap', 'd.qty', 'd.signa']);

        return view('inventory.klinik.farmasi.show', [
            'judul' => 'Inventory',
            'r' => $resep,
            'pem' => $pem,
            'diagnosa' => $diagnosa,
            'stokDepo' => $stokDepo,
            'barang' => $barang,
            'riwayatObat' => $riwayatObat,
            'admin' => Auth::guard('admin')->user(),
        ]);
    }

    /** KHUSUS APOTEKER: telaah resep. */
    public function telaah(Request $request, Resep $resep)
    {
        $admin = $this->wajibApoteker('menelaah resep');
        if ($resep->status !== 'dikirim') {
            return back()->with('error', 'Resep ini sudah ditelaah.');
        }

        $kunci = collect(Resep::TELAAH)->flatMap(fn ($g) => array_keys($g))->all();
        $v = $request->validate([
            'cek' => 'nullable|array',
            'cek.*' => 'in:' . implode(',', $kunci),
            'hasil_telaah' => 'required|in:layak,perlu_konfirmasi',
            'catatan_telaah' => 'nullable|required_if:hasil_telaah,perlu_konfirmasi|string|max:255',
        ], ['catatan_telaah.required_if' => 'Tulis hal yang perlu dikonfirmasi ke dokter.']);

        $cek = array_fill_keys($kunci, false);
        foreach ($v['cek'] ?? [] as $k) {
            $cek[$k] = true;
        }
        if ($v['hasil_telaah'] === 'layak' && in_array(false, $cek, true)) {
            return back()->withInput()->with('error', 'Resep dinyatakan layak, tetapi masih ada butir telaah yang belum dicentang. Centang semua atau pilih "Perlu konfirmasi dokter".');
        }

        $resep->update([
            'telaah' => $cek,
            'hasil_telaah' => $v['hasil_telaah'],
            'catatan_telaah' => $v['catatan_telaah'] ?? null,
            'id_admin_telaah' => $admin->id_admin,
            'waktu_telaah' => now(),
            'status' => $v['hasil_telaah'] === 'layak' ? 'ditelaah' : 'dikirim',
        ]);

        return back()->with($v['hasil_telaah'] === 'layak' ? 'success' : 'error',
            $v['hasil_telaah'] === 'layak' ? 'Telaah selesai, resep layak dilayani. Lanjutkan penyiapan.'
                : 'Telaah dicatat: resep perlu konfirmasi dokter. Setelah dikonfirmasi, telaah ulang.');
    }

    /** Apoteker / TTK: siapkan obat -> stok keluar FEFO + nota penjualan belum dibayar. */
    public function siapkan(Request $request, Resep $resep)
    {
        $admin = Auth::guard('admin')->user();
        if ($resep->status !== 'ditelaah') {
            return back()->with('error', 'Resep harus ditelaah apoteker (dan dinyatakan layak) sebelum disiapkan.');
        }
        if (! $resep->id_lokasi_depo) {
            return back()->with('error', 'Poli belum punya depo farmasi. Atur di menu Poli & Dokter.');
        }

        $v = $request->validate([
            'qty_siap' => 'required|array',
            'qty_siap.*' => 'required|numeric|min:0',
            'catatan' => 'nullable|array',
            'catatan.*' => 'nullable|string|max:255',
        ]);

        $resep->load(['detail', 'kunjungan', 'pasien']);
        $this->sinkronDiam($resep->detail->pluck('kd_barang')->unique()->all());

        try {
            DB::transaction(function () use ($resep, $v, $admin) {
                $fresh = Resep::whereKey($resep->id_resep)->lockForUpdate()->first();
                if ($fresh->status !== 'ditelaah') {
                    throw new RuntimeException('Resep sudah diproses pengguna lain.');
                }

                $ctx = ['jenis' => 'resep', 'ref' => $resep->no_resep, 'keterangan' => 'Resep ' . $resep->pasien->nm_pasien];
                $total = 0;
                $barang = Product::whereIn('kd_barang', $resep->detail->pluck('kd_barang'))->get()->keyBy(fn ($b) => (string) $b->kd_barang);

                foreach ($resep->detail as $d) {
                    $qty = (float) ($v['qty_siap'][$d->id_resep_detail] ?? $d->qty);
                    $d->update(['qty_siap' => $qty, 'catatan' => $v['catatan'][$d->id_resep_detail] ?? null,
                        'subtotal' => round($qty * $d->harga, 2)]);
                    if ($qty <= 0) {
                        continue;
                    }
                    $b = $barang[$d->kd_barang] ?? null;
                    if (! $b) {
                        throw new RuntimeException("Barang {$d->nm_barang} tidak ditemukan di master.");
                    }

                    $rincian = $this->stok->kurang($resep->id_lokasi_depo, $d->kd_barang, $qty, null, false, $ctx);
                    Product::where('id_barang', $b->id_barang)->decrement('stok_barang', $qty);

                    foreach ($rincian as $r) {
                        ResepDetailBatch::create(['id_resep_detail' => $d->id_resep_detail, 'no_batch' => $r['no_batch'],
                            'exp_date' => $r['exp_date'], 'qty' => $r['qty']]);
                        $sub = round($r['qty'] * $d->harga, 2);
                        $total += $sub;
                        $this->catatLegacyDetail($resep->no_resep, $b, $d, $r, $sub, $admin);
                    }
                }

                $this->catatLegacyHeader($resep, $total, $admin);
                $fresh->update(['status' => 'disiapkan', 'id_admin_siap' => $admin->id_admin, 'waktu_siap' => now(), 'total' => $total]);
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', "Obat untuk {$resep->no_resep} sudah disiapkan. Cetak etiket, lalu serahkan ke pasien.");
    }

    /** KHUSUS APOTEKER: penyerahan + PIO. */
    public function serahkan(Request $request, Resep $resep)
    {
        $admin = $this->wajibApoteker('menyerahkan obat');
        if ($resep->status !== 'disiapkan') {
            return back()->with('error', 'Obat belum disiapkan.');
        }

        $v = $request->validate([
            'nm_penerima' => 'required|string|max:100',
            'hubungan_penerima' => 'required|string|max:50',
            'pio' => 'nullable|array',
            'pio.*' => 'in:' . implode(',', array_keys(Resep::PIO)),
        ]);
        $pio = array_fill_keys(array_keys(Resep::PIO), false);
        foreach ($v['pio'] ?? [] as $k) {
            $pio[$k] = true;
        }

        DB::transaction(function () use ($resep, $v, $pio, $admin) {
            $resep->update([
                'status' => 'diserahkan',
                'id_admin_serah' => $admin->id_admin,
                'waktu_serah' => now(),
                'nm_penerima' => $v['nm_penerima'],
                'hubungan_penerima' => $v['hubungan_penerima'],
                'pio' => $pio,
            ]);
            $sudahBayar = DB::table('tagihan')->where('id_kunjungan', $resep->id_kunjungan)->where('status', 'lunas')->exists();
            $resep->kunjungan()->where('status', 'farmasi')->update($sudahBayar ? ['status' => 'selesai', 'waktu_selesai' => now()] : ['status' => 'kasir']);
        });

        return redirect()->route('inventory.farmasi.index')->with('success', "Obat {$resep->no_resep} diserahkan. Pasien diarahkan ke kasir.");
    }

    /** Apoteker: batalkan resep sebelum disiapkan. */
    public function batal(Request $request, Resep $resep)
    {
        $this->wajibApoteker('membatalkan resep');
        $v = $request->validate(['alasan_batal' => 'required|string|max:255']);
        if (! in_array($resep->status, ['dikirim', 'ditelaah'], true)) {
            return back()->with('error', 'Resep yang sudah disiapkan harus dibatalkan penyiapannya dulu.');
        }

        DB::transaction(function () use ($resep, $v) {
            $resep->update(['status' => 'batal', 'alasan_batal' => $v['alasan_batal']]);
            $resep->kunjungan()->where('status', 'farmasi')->update(['status' => 'kasir']);
        });

        return redirect()->route('inventory.farmasi.index')->with('success', "Resep {$resep->no_resep} dibatalkan.");
    }

    /** Apoteker: batalkan penyiapan -> stok kembali ke batch yang sama, nota penjualan dihapus. */
    public function batalSiap(Request $request, Resep $resep)
    {
        if (DB::table('tagihan')->where('id_kunjungan', $resep->id_kunjungan)->where('status', 'lunas')->exists()) {
            return back()->with('error', 'Tagihan kunjungan ini sudah dibayar di kasir. Minta pemilik membatalkan pembayaran terlebih dahulu.');
        }
        $this->wajibApoteker('membatalkan penyiapan');
        if ($resep->status !== 'disiapkan') {
            return back()->with('error', 'Hanya resep berstatus disiapkan yang bisa dibatalkan penyiapannya.');
        }
        if (DB::table('trkasir')->where('kd_trkasir', $resep->no_resep)->where('sisa_bayar', '<=', 0)->where('ttl_trkasir', '>', 0)->exists()) {
            return back()->with('error', 'Tagihan resep ini sudah dibayar di kasir. Gunakan retur pasien.');
        }

        $resep->load('detail.batch');
        DB::transaction(function () use ($resep) {
            $ctx = ['jenis' => 'resep_batal', 'ref' => $resep->no_resep, 'keterangan' => 'Batal penyiapan resep'];
            foreach ($resep->detail as $d) {
                foreach ($d->batch as $bt) {
                    $this->stok->tambah($resep->id_lokasi_depo, $d->kd_barang, $bt->qty, $bt->no_batch, optional($bt->exp_date)->format('Y-m-d'), $ctx);
                    Product::where('kd_barang', $d->kd_barang)->increment('stok_barang', $bt->qty);
                }
                $d->batch()->delete();
                $d->update(['qty_siap' => null]);
            }
            DB::table('trkasir_detail')->where('kd_trkasir', $resep->no_resep)->delete();
            DB::table('trkasir')->where('kd_trkasir', $resep->no_resep)->delete();
            DB::table('batch')->where('kd_transaksi', $resep->no_resep)->delete();
            $resep->update(['status' => 'ditelaah', 'id_admin_siap' => null, 'waktu_siap' => null, 'total' => 0]);
        });

        return back()->with('success', 'Penyiapan dibatalkan, stok dikembalikan ke depo.');
    }

    public function etiket(Resep $resep)
    {
        $resep->load(['pasien', 'detail', 'racikan', 'dokter']);

        return view('inventory.klinik.farmasi.etiket', ['r' => $resep, 'header' => DB::table('setheader')->first()]);
    }

    // ===================== INTERNAL =====================

    private function wajibApoteker(string $aksi)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isApoteker(), 403, "Hanya apoteker yang dapat {$aksi}.");

        return $admin;
    }

    private function catatLegacyDetail(string $kode, Product $b, $d, array $r, float $sub, $admin): void
    {
        DB::table('trkasir_detail')->insert([
            'kd_trkasir' => $kode,
            'id_barang' => $b->id_barang,
            'kd_barang' => (string) $b->kd_barang,
            'nmbrg_dtrkasir' => $b->nm_barang,
            'qty_dtrkasir' => $r['qty'],
            'sat_dtrkasir' => $b->sat_barang ?? '',
            'hrgjual_dtrkasir' => $d->harga,
            'disc' => 0,
            'modal' => $b->hrgsat_barang,
            'profit' => round($sub - $r['qty'] * (float) $b->hrgsat_barang, 2),
            'hrgttl_dtrkasir' => $sub,
            'no_batch' => $r['no_batch'] === '-' ? null : mb_substr($r['no_batch'], 0, 20),
            'exp_date' => $r['exp_date'],
            'tipe' => 1,
            'komisi' => 0,
            'idadmin' => $admin->id_admin,
            'tipetx' => 1,
            'resep' => 'YA',
            'kd_bundle' => '',
            'nm_bundle' => '',
        ]);
        DB::table('batch')->insert([
            'tgl_transaksi' => now(),
            'no_batch' => mb_substr($r['no_batch'] ?: '-', 0, 10),
            'exp_date' => $r['exp_date'] ?? '9999-12-31',
            'qty' => $r['qty'],
            'satuan' => mb_substr($b->sat_barang ?? '', 0, 20),
            'kd_transaksi' => $kode,
            'kd_barang' => (string) $b->kd_barang,
            'status' => 'keluar',
        ]);
    }

    /** Nota penjualan resep "belum dibayar" (sisa_bayar = total); dilunasi kasir klinik (tahap 4). */
    private function catatLegacyHeader(Resep $resep, float $total, $admin): void
    {
        $shift = WaktuKerja::where('tanggal', now()->toDateString())->where('status', 'ON')->value('shift');
        $p = $resep->pasien;

        DB::table('trkasir')->insert([
            'kd_trkasir' => $resep->no_resep,
            'id_user' => $admin->id_admin,
            'petugas' => $admin->nama_lengkap,
            'shift' => (int) ($shift ?? 0),
            'tgl_trkasir' => now()->toDateString(),
            'id_pelanggan' => (int) ($p->id_pelanggan ?? 0),
            'nm_pelanggan' => mb_substr($p->nm_pasien, 0, 100),
            'tlp_pelanggan' => mb_substr($p->tlp ?? '', 0, 50),
            'alamat_pelanggan' => $p->alamat ?? '',
            'kodetx' => '',
            'ttl_trkasir' => $total,
            'dp_bayar' => 0,
            'diskon1' => 0,
            'diskon2' => 0,
            'sisa_bayar' => $total,
            'ket_trkasir' => 'RESEP KLINIK ' . $resep->no_resep . ' - BELUM DIBAYAR',
            'id_carabayar' => (int) (DB::table('carabayar')->where('nm_carabayar', 'BELUM DIBAYAR')->value('id_carabayar') ?: 1),
            'jenistx' => 2, // harga "resep"
            'tipetx' => 1,
            'waktu_trx' => now(),
            'poin_awal' => 0,
            'tambahan_poin' => 0,
            'redeem_poin' => 0,
        ]);
    }

    private function sinkronDiam(array $kdBarang): void
    {
        try {
            $this->stok->sinkronDefault($kdBarang);
        } catch (RuntimeException $e) {
            // abaikan
        }
    }
}
