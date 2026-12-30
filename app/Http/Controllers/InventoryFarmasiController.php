<?php

namespace App\Http\Controllers;

use App\Models\Lokasi;
use App\Models\Product;
use App\Models\Resep;
use App\Services\PenyiapanResepService;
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
    public function __construct(private PenyiapanResepService $penyiapan)
    {
    }

    public function index(Request $request)
    {
        $tgl = $request->query('tgl', now()->toDateString());
        $status = $request->query('status', 'aktif');
        $idDepo = $request->query('depo');

        $data = Resep::with(['pasien', 'dokter', 'kunjungan.poli', 'depo', 'penjamin'])
            ->withCount('detail')
            // "Belum ditelaah" tidak dibatasi tanggal supaya tidak ada yang terlewat
            ->when($status === 'belum_telaah', fn ($q) => $q->belumDitelaah(), fn ($q) => $q->whereDate('tgl_resep', $tgl))
            ->where('status', '!=', 'draft')
            ->when($status === 'aktif', fn ($q) => $q->whereIn('status', ['dikirim', 'ditelaah', 'disiapkan']))
            ->when($status && ! in_array($status, ['aktif', 'semua', 'belum_telaah'], true), fn ($q) => $q->where('status', $status))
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
            'jmlBelumTelaah' => Resep::belumDitelaah()->count(),
        ]);
    }

    public function show(Resep $resep)
    {
        abort_if($resep->status === 'draft', 404, 'Resep masih draft di dokter.');
        $resep->load(['pasien', 'dokter', 'kunjungan.poli', 'depo', 'penjamin', 'detail.batch', 'racikan',
            'penelaah', 'penyiap', 'penyerah', 'penyalin', 'pencatatSerah']);

        $pem = DB::table('pemeriksaan')->where('id_pemeriksaan', $resep->id_pemeriksaan)->first();
        $diagnosa = DB::table('pemeriksaan_diagnosa')->where('id_pemeriksaan', $resep->id_pemeriksaan)->orderByRaw("FIELD(jenis, 'primer', 'sekunder')")->get();

        // Stok depo saat ini per barang (untuk penyiapan)
        $kd = $resep->detail->pluck('kd_barang')->unique()->all();
        if (in_array($resep->status, ['dikirim', 'ditelaah'], true)) {
            $this->penyiapan->sinkronDiam($kd);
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
        $susulan = $resep->perluTelaahSusulan();
        if ($resep->status !== 'dikirim' && ! $susulan) {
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
            // Telaah susulan (resep salinan yang sudah dilayani) tidak mengubah status pelayanan.
            'status' => $susulan ? $resep->status : ($v['hasil_telaah'] === 'layak' ? 'ditelaah' : 'dikirim'),
        ]);
        if ($susulan) {
            return back()->with($v['hasil_telaah'] === 'layak' ? 'success' : 'error', $v['hasil_telaah'] === 'layak'
                ? 'Telaah susulan tersimpan.'
                : 'Telaah susulan tersimpan: ada yang perlu dikonfirmasi ke dokter. Hubungi pasien bila obatnya sudah diserahkan.');
        }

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

        try {
            $this->penyiapan->siapkan($resep, $v['qty_siap'], $v['catatan'] ?? [], $admin);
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

        $this->penyiapan->batalSiap($resep);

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
}
