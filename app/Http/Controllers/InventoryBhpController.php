<?php

namespace App\Http\Controllers;

use App\Models\Lokasi;
use App\Models\PaketBhp;
use App\Models\PemakaianBhp;
use App\Models\Product;
use App\Models\WaktuKerja;
use App\Services\StokLokasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Transaksi > Pemakaian BHP/Alkes (module flag: bhp).
 *
 * Pemakaian langsung tercatat (tanpa persetujuan) karena terjadi saat tindakan di ruangan.
 * Stok diambil FEFO dari lokasi/ruangan yang dipilih. Pembatalan khusus APOTEKER (atau pemilik)
 * dan mengembalikan stok ke batch yang sama.
 */
class InventoryBhpController extends Controller
{
    public function __construct(private StokLokasiService $stok)
    {
    }

    // ===================== PEMAKAIAN =====================

    public function index(Request $request)
    {
        $dari = $request->query('dari', now()->startOfMonth()->format('Y-m-d'));
        $sampai = $request->query('sampai', now()->format('Y-m-d'));
        $idLokasi = $request->query('lokasi');

        $data = PemakaianBhp::with(['lokasi', 'petugas', 'paket'])
            ->withCount('detail')
            ->whereBetween('tgl_pemakaian', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
            ->when($idLokasi, fn ($q) => $q->where('id_lokasi', $idLokasi))
            ->orderByDesc('id_pemakaian_bhp')
            ->get();

        return view('inventory.bhp.index', [
            'judul' => 'Inventory',
            'data' => $data,
            'dari' => $dari,
            'sampai' => $sampai,
            'idLokasi' => $idLokasi,
            'lokasi' => Lokasi::orderBy('kd_lokasi')->get(),
        ]);
    }

    public function create()
    {
        $lokasi = Lokasi::aktif()->orderByRaw("FIELD(jenis, 'ruangan', 'depo', 'gudang')")->orderBy('kd_lokasi')->get();

        return view('inventory.bhp.create', [
            'judul' => 'Inventory',
            'lokasi' => $lokasi,
            'lokasiDefault' => optional($lokasi->firstWhere('jenis', 'ruangan') ?? Lokasi::defaultKeluar())->id_lokasi,
            'paket' => PaketBhp::where('aktif', true)->orderBy('nm_paket')->get(),
        ]);
    }

    /** Cari barang + saldo di lokasi (AJAX). */
    public function barangSearch(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $idLokasi = (int) $request->query('lokasi');
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $rows = Product::query()
            ->leftJoin(DB::raw('(SELECT kd_barang, SUM(qty) AS saldo FROM stok_lokasi WHERE id_lokasi = ' . $idLokasi . ' GROUP BY kd_barang) s'),
                's.kd_barang', '=', DB::raw('CAST(barang.kd_barang AS CHAR)'))
            ->where(function ($w) use ($q) {
                $w->where('barang.nm_barang', 'like', "%{$q}%")->orWhere('barang.kd_barang', 'like', "{$q}%");
            })
            ->orderByRaw('COALESCE(s.saldo, 0) <= 0')
            ->orderBy('barang.nm_barang')
            ->limit(20)
            ->get([
                DB::raw('CAST(barang.kd_barang AS CHAR) AS kd_barang'),
                'barang.nm_barang', 'barang.sat_barang',
                DB::raw('barang.hrgsat_barang AS hpp'),
                DB::raw('COALESCE(s.saldo, 0) AS saldo'),
            ]);

        return response()->json($rows);
    }

    /** Isi paket + saldo di lokasi (AJAX). */
    public function paketItems(Request $request, PaketBhp $paket)
    {
        $idLokasi = (int) $request->query('lokasi');
        $paket->load('detail.barang');

        return response()->json($paket->detail->map(function ($d) use ($idLokasi) {
            return [
                'kd_barang' => $d->kd_barang,
                'nm_barang' => $d->barang->nm_barang ?? $d->kd_barang,
                'sat_barang' => $d->barang->sat_barang ?? '',
                'hpp' => (float) ($d->barang->hrgsat_barang ?? 0),
                'saldo' => $this->stok->saldo($idLokasi, $d->kd_barang),
                'qty' => $d->qty,
            ];
        })->values());
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'tgl_pemakaian' => 'required|date',
            'id_lokasi' => 'required|exists:lokasi,id_lokasi',
            'id_paket_bhp' => 'nullable|exists:paket_bhp,id_paket_bhp',
            'nm_tindakan' => 'nullable|string|max:150',
            'no_rm' => 'nullable|string|max:30',
            'nm_pasien' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.kd_barang' => 'required|string|max:50',
            'items.*.qty' => 'required|numeric|gt:0',
        ], ['items.required' => 'Tambahkan minimal satu barang.']);

        $items = collect($v['items'])->groupBy('kd_barang')->map(fn ($g) => (float) $g->sum('qty'));
        $barang = Product::whereIn('kd_barang', $items->keys()->all())->get()->keyBy(fn ($b) => (string) $b->kd_barang);
        if ($barang->count() !== $items->count()) {
            return back()->withInput()->with('error', 'Ada barang yang tidak ditemukan.');
        }

        $this->sinkronDiam($items->keys()->all());
        $admin = Auth::guard('admin')->user();

        try {
            $pbh = DB::transaction(function () use ($v, $items, $barang, $admin) {
                $paket = ! empty($v['id_paket_bhp']) ? PaketBhp::find($v['id_paket_bhp']) : null;
                $pbh = PemakaianBhp::create([
                    'no_pemakaian' => PemakaianBhp::nomorBaru(),
                    'tgl_pemakaian' => $v['tgl_pemakaian'] . ' ' . now()->format('H:i:s'),
                    'id_lokasi' => $v['id_lokasi'],
                    'id_paket_bhp' => $paket?->id_paket_bhp,
                    'nm_tindakan' => $v['nm_tindakan'] ?: $paket?->nm_paket,
                    'no_rm' => $v['no_rm'] ?? null,
                    'nm_pasien' => $v['nm_pasien'] ?? null,
                    'keterangan' => $v['keterangan'] ?? null,
                    'status' => 'selesai',
                    'id_admin' => $admin->id_admin,
                ]);

                $ctx = ['jenis' => 'bhp', 'ref' => $pbh->no_pemakaian,
                    'keterangan' => trim(($pbh->nm_tindakan ?: 'Pemakaian BHP') . ' ' . ($pbh->nm_pasien ? '- ' . $pbh->nm_pasien : ''))];
                $total = 0;

                foreach ($items as $kd => $qty) {
                    $b = $barang[$kd];
                    // FEFO; gagal (rollback semua) kalau stok di ruangan tidak cukup
                    $rincian = $this->stok->kurang((int) $v['id_lokasi'], $kd, $qty, null, false, $ctx);
                    Product::where('id_barang', $b->id_barang)->decrement('stok_barang', $qty);

                    foreach ($rincian as $r) {
                        $sub = round($r['qty'] * (float) $b->hrgsat_barang, 2);
                        $total += $sub;
                        $pbh->detail()->create([
                            'kd_barang' => $kd,
                            'nm_barang' => $b->nm_barang,
                            'satuan' => $b->sat_barang,
                            'no_batch' => $r['no_batch'],
                            'exp_date' => $r['exp_date'],
                            'qty' => $r['qty'],
                            'hpp' => $b->hrgsat_barang,
                            'subtotal' => $sub,
                        ]);
                        $this->catatLegacyDetail($pbh->no_pemakaian, $b, $r, $admin);
                    }
                }

                $pbh->update(['total_hpp' => $total]);
                $this->catatLegacyHeader($pbh, $admin);

                return $pbh;
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('inventory.bhp.show', $pbh->id_pemakaian_bhp)
            ->with('success', "Pemakaian {$pbh->no_pemakaian} tersimpan. Stok {$pbh->lokasi->nm_lokasi} sudah dikurangi.");
    }

    public function show(PemakaianBhp $bhp)
    {
        $bhp->load(['lokasi', 'paket', 'petugas', 'pembatal', 'detail']);

        return view('inventory.bhp.show', [
            'judul' => 'Inventory',
            'p' => $bhp,
            'admin' => Auth::guard('admin')->user(),
        ]);
    }

    /** APOTEKER / pemilik: batalkan pemakaian -> stok kembali ke batch yang sama. */
    public function batal(Request $request, PemakaianBhp $bhp)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isApoteker() || $admin->isPemilik(), 403, 'Hanya apoteker atau pemilik yang dapat membatalkan pemakaian BHP.');
        $v = $request->validate(['alasan_batal' => 'required|string|max:255']);

        if ($bhp->status !== 'selesai') {
            return back()->with('error', 'Pemakaian ini sudah dibatalkan.');
        }

        $bhp->load('detail');

        DB::transaction(function () use ($bhp, $admin, $v) {
            $fresh = PemakaianBhp::whereKey($bhp->id_pemakaian_bhp)->lockForUpdate()->first();
            if ($fresh->status !== 'selesai') {
                throw new RuntimeException('Sudah dibatalkan.');
            }

            $ctx = ['jenis' => 'bhp_batal', 'ref' => $bhp->no_pemakaian, 'keterangan' => 'Batal: ' . $v['alasan_batal']];
            foreach ($bhp->detail as $d) {
                $this->stok->tambah($bhp->id_lokasi, $d->kd_barang, $d->qty, $d->no_batch,
                    optional($d->exp_date)->format('Y-m-d'), $ctx);
                Product::where('kd_barang', $d->kd_barang)->increment('stok_barang', $d->qty);
            }

            // Hapus nota Rp0 & catatan batch lama yang dibuat modul ini sendiri.
            DB::table('trkasir_detail')->where('kd_trkasir', $bhp->no_pemakaian)->delete();
            DB::table('trkasir')->where('kd_trkasir', $bhp->no_pemakaian)->delete();
            DB::table('batch')->where('kd_transaksi', $bhp->no_pemakaian)->delete();

            $fresh->update([
                'status' => 'batal',
                'id_admin_batal' => $admin->id_admin,
                'tgl_batal' => now(),
                'alasan_batal' => $v['alasan_batal'],
            ]);
        });

        return back()->with('success', "Pemakaian {$bhp->no_pemakaian} dibatalkan, stok dikembalikan.");
    }

    public function cetak(PemakaianBhp $bhp)
    {
        $bhp->load(['lokasi', 'paket', 'petugas', 'detail']);

        return view('inventory.bhp.cetak', ['p' => $bhp, 'header' => DB::table('setheader')->first()]);
    }

    /** Rekap pemakaian per barang & per ruangan. */
    public function rekap(Request $request)
    {
        $dari = $request->query('dari', now()->startOfMonth()->format('Y-m-d'));
        $sampai = $request->query('sampai', now()->format('Y-m-d'));
        $idLokasi = $request->query('lokasi');

        $base = DB::table('pemakaian_bhp_detail as d')
            ->join('pemakaian_bhp as p', 'p.id_pemakaian_bhp', '=', 'd.id_pemakaian_bhp')
            ->join('lokasi as l', 'l.id_lokasi', '=', 'p.id_lokasi')
            ->where('p.status', 'selesai')
            ->whereBetween('p.tgl_pemakaian', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
            ->when($idLokasi, fn ($q) => $q->where('p.id_lokasi', $idLokasi));

        $perBarang = (clone $base)
            ->groupBy('d.kd_barang', 'd.nm_barang', 'd.satuan')
            ->orderByDesc(DB::raw('SUM(d.subtotal)'))
            ->get(['d.kd_barang', 'd.nm_barang', 'd.satuan',
                DB::raw('SUM(d.qty) AS qty'), DB::raw('SUM(d.subtotal) AS nilai'),
                DB::raw('COUNT(DISTINCT p.id_pemakaian_bhp) AS kali')]);

        $perLokasi = (clone $base)
            ->groupBy('l.id_lokasi', 'l.kd_lokasi', 'l.nm_lokasi')
            ->orderByDesc(DB::raw('SUM(d.subtotal)'))
            ->get(['l.kd_lokasi', 'l.nm_lokasi',
                DB::raw('COUNT(DISTINCT p.id_pemakaian_bhp) AS kali'), DB::raw('SUM(d.subtotal) AS nilai')]);

        $perTindakan = (clone $base)
            ->groupBy('p.nm_tindakan')
            ->orderByDesc(DB::raw('SUM(d.subtotal)'))
            ->get(['p.nm_tindakan', DB::raw('COUNT(DISTINCT p.id_pemakaian_bhp) AS kali'), DB::raw('SUM(d.subtotal) AS nilai')])
            ->map(function ($r) {
                $r->tindakan = ($r->nm_tindakan ?? '') !== '' ? $r->nm_tindakan : '(tanpa nama tindakan)';

                return $r;
            });

        return view($request->query('cetak') === '1' ? 'inventory.bhp.rekap-cetak' : 'inventory.bhp.rekap', [
            'judul' => 'Inventory',
            'dari' => $dari,
            'sampai' => $sampai,
            'idLokasi' => $idLokasi,
            'lokasi' => Lokasi::orderBy('kd_lokasi')->get(),
            'perBarang' => $perBarang,
            'perLokasi' => $perLokasi,
            'perTindakan' => $perTindakan,
            'header' => DB::table('setheader')->first(),
        ]);
    }

    // ===================== PAKET BHP =====================

    public function paketIndex()
    {
        return view('inventory.bhp.paket-index', [
            'judul' => 'Inventory',
            'paket' => PaketBhp::with('detail.barang')->orderByDesc('aktif')->orderBy('nm_paket')->get(),
        ]);
    }

    public function paketCreate()
    {
        return view('inventory.bhp.paket-form', ['judul' => 'Inventory', 'paket' => new PaketBhp(['aktif' => true])]);
    }

    public function paketEdit(PaketBhp $paket)
    {
        return view('inventory.bhp.paket-form', ['judul' => 'Inventory', 'paket' => $paket->load('detail.barang')]);
    }

    public function paketStore(Request $request)
    {
        $this->simpanPaket($request, new PaketBhp());

        return redirect()->route('inventory.bhp.paket.index')->with('success', 'Paket BHP disimpan.');
    }

    public function paketUpdate(Request $request, PaketBhp $paket)
    {
        $this->simpanPaket($request, $paket);

        return redirect()->route('inventory.bhp.paket.index')->with('success', 'Paket BHP diperbarui.');
    }

    public function paketDestroy(PaketBhp $paket)
    {
        // Riwayat pemakaian tetap aman: id_paket_bhp di pemakaian hanya referensi (tanpa FK).
        $paket->delete();

        return redirect()->route('inventory.bhp.paket.index')->with('success', 'Paket BHP dihapus.');
    }

    private function simpanPaket(Request $request, PaketBhp $paket): void
    {
        $v = $request->validate([
            'nm_paket' => 'required|string|max:100',
            'keterangan' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.kd_barang' => 'required|string|max:50|exists:barang,kd_barang',
            'items.*.qty' => 'required|numeric|gt:0',
        ], ['items.required' => 'Tambahkan minimal satu barang ke paket.']);

        DB::transaction(function () use ($v, $request, $paket) {
            $paket->fill([
                'nm_paket' => $v['nm_paket'],
                'keterangan' => $v['keterangan'] ?? null,
                'aktif' => $request->boolean('aktif'),
            ])->save();

            $paket->detail()->delete();
            foreach (collect($v['items'])->groupBy('kd_barang') as $kd => $g) {
                $paket->detail()->create(['kd_barang' => (string) $kd, 'qty' => (float) $g->sum('qty')]);
            }
        });
    }

    // ===================== INTERNAL =====================

    /** Nota Rp0 di trkasir_detail supaya hitung-ulang stok lama (beli - jual) tetap benar. */
    private function catatLegacyDetail(string $kode, Product $b, array $r, $admin): void
    {
        DB::table('trkasir_detail')->insert([
            'kd_trkasir' => $kode,
            'id_barang' => $b->id_barang,
            'kd_barang' => (string) $b->kd_barang,
            'nmbrg_dtrkasir' => $b->nm_barang,
            'qty_dtrkasir' => $r['qty'],
            'sat_dtrkasir' => $b->sat_barang ?? '',
            'hrgjual_dtrkasir' => 0,
            'disc' => 0,
            'modal' => $b->hrgsat_barang,
            'profit' => -round($r['qty'] * (float) $b->hrgsat_barang, 2),
            'hrgttl_dtrkasir' => 0,
            'no_batch' => $r['no_batch'] === '-' ? null : mb_substr($r['no_batch'], 0, 20),
            'exp_date' => $r['exp_date'],
            'tipe' => 1,
            'komisi' => 0,
            'idadmin' => $admin->id_admin,
            'tipetx' => 1,
            'resep' => 'TIDAK',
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

    private function catatLegacyHeader(PemakaianBhp $pbh, $admin): void
    {
        $shift = WaktuKerja::where('tanggal', now()->toDateString())->where('status', 'ON')->value('shift');

        DB::table('trkasir')->insert([
            'kd_trkasir' => $pbh->no_pemakaian,
            'id_user' => $admin->id_admin,
            'petugas' => $admin->nama_lengkap,
            'shift' => (int) ($shift ?? 0),
            'tgl_trkasir' => $pbh->tgl_pemakaian->toDateString(),
            'id_pelanggan' => 0,
            'nm_pelanggan' => mb_substr($pbh->nm_pasien ?? '', 0, 100),
            'tlp_pelanggan' => '',
            'alamat_pelanggan' => '',
            'kodetx' => '',
            'ttl_trkasir' => 0,
            'dp_bayar' => 0,
            'diskon1' => 0,
            'diskon2' => 0,
            'sisa_bayar' => 0,
            'ket_trkasir' => 'PEMAKAIAN BHP ' . $pbh->lokasi->nm_lokasi . ($pbh->nm_tindakan ? ' | ' . $pbh->nm_tindakan : ''),
            'id_carabayar' => 1,
            'jenistx' => 1,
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
