<?php

namespace App\Http\Controllers;

use App\Models\Lokasi;
use App\Models\Product;
use App\Models\Retur;
use App\Models\Supplier;
use App\Models\WaktuKerja;
use App\Services\StokLokasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Transaksi > Retur Barang (module flag: retur).
 *
 *  Retur ke PBF     : stok keluar dari lokasi (per batch) + nota negatif di trbmasuk (RTB-...)
 *                     -> potong_hutang = KREDIT (hutang supplier berkurang otomatis)
 *                     -> refund        = LUNAS  (uang dikembalikan PBF)
 *                     -> tukar_barang  = nilai 0 (barang pengganti diinput lewat penerimaan biasa)
 *  Retur dari Pasien: stok masuk kembali ke lokasi + nota negatif di trkasir (RTJ-...)
 *                     -> mengurangi omzet/laba & kas pada shift kasir yang sedang buka
 *
 * Pengajuan boleh oleh siapa saja yang punya akses modul; PROSES & TOLAK khusus APOTEKER.
 */
class InventoryReturController extends Controller
{
    public function __construct(private StokLokasiService $stok)
    {
    }

    public function index(Request $request)
    {
        $jenis = $request->query('jenis');
        $status = $request->query('status');
        $dari = $request->query('dari', now()->startOfMonth()->format('Y-m-d'));
        $sampai = $request->query('sampai', now()->format('Y-m-d'));

        $data = Retur::with(['lokasi', 'pembuat'])
            ->withCount('detail')
            ->whereBetween('tgl_retur', [$dari, $sampai])
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id_retur')
            ->get();

        return view('inventory.retur.index', [
            'judul' => 'Inventory',
            'data' => $data,
            'jenis' => $jenis,
            'status' => $status,
            'dari' => $dari,
            'sampai' => $sampai,
            'menunggu' => Retur::where('status', 'diajukan')->count(),
        ]);
    }

    public function create(Request $request)
    {
        $jenis = $request->query('jenis') === 'pasien' ? 'pasien' : 'pbf';

        return view('inventory.retur.create-' . $jenis, [
            'judul' => 'Inventory',
            'lokasi' => Lokasi::aktif()->orderBy('kd_lokasi')->get(),
            'lokasiDefault' => $jenis === 'pbf'
                ? optional(Lokasi::defaultMasuk())->id_lokasi
                : optional(Lokasi::defaultKeluar())->id_lokasi,
            'supplier' => $jenis === 'pbf' ? Supplier::orderBy('nm_supplier')->get(['id_supplier', 'nm_supplier']) : collect(),
        ]);
    }

    // ===================== AJAX =====================

    /** Retur PBF: cari stok per batch di satu lokasi. */
    public function stokSearch(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $idLokasi = (int) $request->query('lokasi');

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $rows = DB::table('stok_lokasi as s')
            ->join('barang as b', DB::raw('CAST(b.kd_barang AS CHAR)'), '=', 's.kd_barang')
            ->where('s.id_lokasi', $idLokasi)
            ->where('s.qty', '>', 0)
            ->where(function ($w) use ($q) {
                $w->where('b.nm_barang', 'like', "%{$q}%")
                    ->orWhere('s.kd_barang', 'like', "{$q}%")
                    ->orWhere('s.no_batch', 'like', "{$q}%");
            })
            ->orderBy('b.nm_barang')
            ->orderByRaw('s.exp_date IS NULL')
            ->orderBy('s.exp_date')
            ->limit(30)
            ->get([
                's.kd_barang', 'b.nm_barang', 'b.sat_barang', 's.no_batch', 's.exp_date', 's.qty',
                DB::raw('b.hrgsat_barang AS harga'),
            ]);

        return response()->json($rows);
    }

    /** Retur pasien: cari transaksi penjualan (90 hari terakhir). */
    public function penjualanCari(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $rows = DB::table('trkasir')
            ->where('kd_trkasir', 'not like', 'RTJ-%')
            ->where('tgl_trkasir', '>=', now()->subDays(90)->toDateString())
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('kd_trkasir', 'like', "%{$q}%")->orWhere('nm_pelanggan', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id_trkasir')
            ->limit(20)
            ->get(['kd_trkasir', 'tgl_trkasir', 'nm_pelanggan', 'ttl_trkasir', 'petugas']);

        return response()->json($rows);
    }

    /** Retur pasien: item penjualan + sisa qty yang masih bisa diretur. */
    public function penjualanDetail(Request $request)
    {
        $kd = (string) $request->query('kd', '');
        $header = DB::table('trkasir')->where('kd_trkasir', $kd)->first();
        abort_unless($header, 404, 'Transaksi tidak ditemukan.');

        $items = DB::table('trkasir_detail')
            ->where('kd_trkasir', $kd)
            ->where('qty_dtrkasir', '>', 0)
            ->orderBy('id_dtrkasir')
            ->get()
            ->map(function ($d) {
                $sudah = $this->qtySudahRetur((int) $d->id_dtrkasir);
                $hargaNet = $d->qty_dtrkasir > 0 ? $d->hrgttl_dtrkasir / $d->qty_dtrkasir : 0;

                return [
                    'id_dtrkasir' => $d->id_dtrkasir,
                    'kd_barang' => $d->kd_barang,
                    'nm_barang' => $d->nmbrg_dtrkasir,
                    'satuan' => $d->sat_dtrkasir,
                    'no_batch' => $d->no_batch,
                    'exp_date' => $d->exp_date,
                    'qty_jual' => (float) $d->qty_dtrkasir,
                    'sisa' => max(0, (float) $d->qty_dtrkasir - $sudah),
                    'harga' => round($hargaNet, 2),
                ];
            });

        return response()->json(['header' => $header, 'items' => $items]);
    }

    // ===================== SIMPAN PENGAJUAN =====================

    public function storePbf(Request $request)
    {
        $v = $request->validate([
            'tgl_retur' => 'required|date',
            'id_lokasi' => 'required|exists:lokasi,id_lokasi',
            'id_supplier' => 'required|exists:supplier,id_supplier',
            'no_faktur_ref' => 'nullable|string|max:100',
            'penyelesaian' => ['required', Rule::in(array_keys(Retur::PENYELESAIAN))],
            'alasan' => 'required|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.kd_barang' => 'required|string|max:50',
            'items.*.no_batch' => 'required|string|max:30',
            'items.*.qty' => 'required|numeric|gt:0',
            'items.*.harga' => 'required|numeric|min:0',
        ], ['items.required' => 'Tambahkan minimal satu barang.']);

        $barang = Product::whereIn('kd_barang', collect($v['items'])->pluck('kd_barang')->unique()->all())
            ->get()->keyBy(fn ($b) => (string) $b->kd_barang);

        try {
            $retur = DB::transaction(function () use ($v, $barang) {
                $supplier = Supplier::find($v['id_supplier']);
                $r = Retur::create([
                    'no_retur' => Retur::nomorBaru('pbf'),
                    'jenis' => 'pbf',
                    'tgl_retur' => $v['tgl_retur'],
                    'id_lokasi' => $v['id_lokasi'],
                    'id_supplier' => $supplier->id_supplier,
                    'nm_supplier' => $supplier->nm_supplier,
                    'no_faktur_ref' => $v['no_faktur_ref'] ?? null,
                    'penyelesaian' => $v['penyelesaian'],
                    'alasan' => $v['alasan'],
                    'status' => 'diajukan',
                    'id_admin_buat' => Auth::guard('admin')->id(),
                ]);

                $total = 0;
                foreach ($v['items'] as $it) {
                    $b = $barang[(string) $it['kd_barang']] ?? null;
                    if (! $b) {
                        throw new RuntimeException("Barang {$it['kd_barang']} tidak ditemukan.");
                    }
                    $exp = DB::table('stok_lokasi')->where('id_lokasi', $v['id_lokasi'])
                        ->where('kd_barang', $it['kd_barang'])->where('no_batch', $it['no_batch'])->value('exp_date');
                    $sub = round($it['qty'] * $it['harga'], 2);
                    $total += $sub;
                    $r->detail()->create([
                        'kd_barang' => (string) $it['kd_barang'],
                        'nm_barang' => $b->nm_barang,
                        'satuan' => $b->sat_barang,
                        'no_batch' => $it['no_batch'],
                        'exp_date' => $exp,
                        'qty' => $it['qty'],
                        'harga' => $it['harga'],
                        'subtotal' => $sub,
                        'modal' => $b->hrgsat_barang,
                    ]);
                }
                $r->update(['total' => $total]);

                return $r;
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('inventory.retur.show', $retur->id_retur)
            ->with('success', "Retur {$retur->no_retur} diajukan, menunggu diproses apoteker.");
    }

    public function storePasien(Request $request)
    {
        $v = $request->validate([
            'tgl_retur' => 'required|date',
            'id_lokasi' => 'required|exists:lokasi,id_lokasi',
            'kd_trkasir_asal' => 'required|string|exists:trkasir,kd_trkasir',
            'alasan' => 'required|string|max:255',
            'qty' => 'required|array',
            'qty.*' => 'nullable|numeric|min:0',
        ]);

        $header = DB::table('trkasir')->where('kd_trkasir', $v['kd_trkasir_asal'])->first();
        $detailAsal = DB::table('trkasir_detail')->where('kd_trkasir', $v['kd_trkasir_asal'])
            ->whereIn('id_dtrkasir', array_keys($v['qty']))->get()->keyBy('id_dtrkasir');

        $items = [];
        foreach ($v['qty'] as $id => $qty) {
            $qty = (float) $qty;
            if ($qty <= 0) {
                continue;
            }
            $d = $detailAsal[$id] ?? null;
            if (! $d) {
                return back()->withInput()->with('error', 'Item penjualan tidak valid.');
            }
            $sisa = (float) $d->qty_dtrkasir - $this->qtySudahRetur((int) $d->id_dtrkasir);
            if ($qty > $sisa + 0.0001) {
                return back()->withInput()->with('error', "Qty retur {$d->nmbrg_dtrkasir} melebihi sisa yang bisa diretur ({$sisa}).");
            }
            $items[] = [$d, $qty];
        }

        if (! $items) {
            return back()->withInput()->with('error', 'Isi qty retur minimal pada satu barang.');
        }

        $retur = DB::transaction(function () use ($v, $header, $items) {
            $r = Retur::create([
                'no_retur' => Retur::nomorBaru('pasien'),
                'jenis' => 'pasien',
                'tgl_retur' => $v['tgl_retur'],
                'id_lokasi' => $v['id_lokasi'],
                'kd_trkasir_asal' => $header->kd_trkasir,
                'nm_pelanggan' => $header->nm_pelanggan,
                'alasan' => $v['alasan'],
                'status' => 'diajukan',
                'id_admin_buat' => Auth::guard('admin')->id(),
            ]);

            $total = 0;
            foreach ($items as [$d, $qty]) {
                $harga = $d->qty_dtrkasir > 0 ? $d->hrgttl_dtrkasir / $d->qty_dtrkasir : 0;
                $sub = round($qty * $harga, 2);
                $total += $sub;
                $r->detail()->create([
                    'kd_barang' => $d->kd_barang,
                    'nm_barang' => $d->nmbrg_dtrkasir,
                    'satuan' => $d->sat_dtrkasir,
                    'no_batch' => $d->no_batch ?: '-',
                    'exp_date' => $d->exp_date,
                    'qty' => $qty,
                    'harga' => round($harga, 2),
                    'subtotal' => $sub,
                    'id_dtrkasir_asal' => $d->id_dtrkasir,
                    'modal' => $d->modal,
                ]);
            }
            $r->update(['total' => $total]);

            return $r;
        });

        return redirect()->route('inventory.retur.show', $retur->id_retur)
            ->with('success', "Retur {$retur->no_retur} diajukan, menunggu diproses apoteker.");
    }

    // ===================== DETAIL & AKSI =====================

    public function show(Retur $retur)
    {
        $retur->load(['lokasi', 'pembuat', 'pemroses', 'detail']);

        $saldoBatch = [];
        if ($retur->status === 'diajukan' && $retur->jenis === 'pbf') {
            foreach ($retur->detail as $d) {
                $saldoBatch[$d->id_retur_detail] = (float) DB::table('stok_lokasi')
                    ->where('id_lokasi', $retur->id_lokasi)->where('kd_barang', $d->kd_barang)
                    ->where('no_batch', $d->no_batch)->value('qty');
            }
        }

        return view('inventory.retur.show', [
            'judul' => 'Inventory',
            'r' => $retur,
            'admin' => Auth::guard('admin')->user(),
            'saldoBatch' => $saldoBatch,
            'shiftBuka' => WaktuKerja::where('tanggal', now()->toDateString())->where('status', 'ON')->exists(),
        ]);
    }

    /** APOTEKER: proses retur -> stok berubah & nota negatif dibuat. */
    public function proses(Retur $retur)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isApoteker(), 403, 'Hanya apoteker yang dapat memproses retur.');

        if ($retur->status !== 'diajukan') {
            return back()->with('error', 'Retur ini sudah diproses.');
        }

        $retur->load('detail');
        $this->sinkronDiam($retur->detail->pluck('kd_barang')->all());

        try {
            DB::transaction(function () use ($retur, $admin) {
                $fresh = Retur::whereKey($retur->id_retur)->lockForUpdate()->first();
                if ($fresh->status !== 'diajukan') {
                    throw new RuntimeException('Retur ini sudah diproses oleh pengguna lain.');
                }

                $retur->jenis === 'pbf'
                    ? $this->prosesPbf($retur, $admin)
                    : $this->prosesPasien($retur, $admin);

                $fresh->update([
                    'status' => 'selesai',
                    'kd_nota' => $retur->no_retur,
                    'id_admin_proses' => $admin->id_admin,
                    'tgl_proses' => now(),
                ]);
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Retur {$retur->no_retur} selesai diproses.");
    }

    public function tolak(Request $request, Retur $retur)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isApoteker(), 403, 'Hanya apoteker yang dapat menolak retur.');
        $v = $request->validate(['alasan_tolak' => 'required|string|max:255']);

        if ($retur->status !== 'diajukan') {
            return back()->with('error', 'Retur ini sudah diproses.');
        }

        $retur->update([
            'status' => 'ditolak',
            'alasan_tolak' => $v['alasan_tolak'],
            'id_admin_proses' => $admin->id_admin,
            'tgl_proses' => now(),
        ]);

        return back()->with('success', "Retur {$retur->no_retur} ditolak.");
    }

    public function batal(Retur $retur)
    {
        $admin = Auth::guard('admin')->user();

        if ($retur->status !== 'diajukan') {
            return back()->with('error', 'Hanya retur berstatus "Diajukan" yang bisa dibatalkan.');
        }
        abort_unless((int) $admin->id_admin === (int) $retur->id_admin_buat || $admin->isPemilik(), 403,
            'Hanya pembuat pengajuan yang dapat membatalkan.');

        $retur->update(['status' => 'batal']);

        return back()->with('success', "Retur {$retur->no_retur} dibatalkan.");
    }

    public function cetak(Retur $retur)
    {
        $retur->load(['lokasi', 'pembuat', 'pemroses', 'detail']);

        return view('inventory.retur.cetak', [
            'r' => $retur,
            'header' => DB::table('setheader')->first(),
            'supplier' => $retur->id_supplier ? Supplier::find($retur->id_supplier) : null,
        ]);
    }

    // ===================== INTERNAL =====================

    private function prosesPbf(Retur $retur, $admin): void
    {
        $supplier = Supplier::find($retur->id_supplier);
        $tukar = $retur->penyelesaian === 'tukar_barang';
        $nilai = $tukar ? 0 : (float) $retur->total;
        $ctx = ['jenis' => 'retur_pbf', 'ref' => $retur->no_retur, 'keterangan' => 'Retur ke ' . $retur->nm_supplier];

        foreach ($retur->detail as $d) {
            // Stok lokasi per batch -- gagal (rollback semua) kalau stok batch tsb tidak cukup.
            $this->stok->kurang($retur->id_lokasi, $d->kd_barang, $d->qty, $d->no_batch, false, $ctx);

            $barang = Product::where('kd_barang', $d->kd_barang)->first();
            Product::where('id_barang', $barang->id_barang)->decrement('stok_barang', $d->qty);

            $this->catatBatchLama($d, $retur->no_retur, 'keluar');

            DB::table('trbmasuk_detail')->insert([
                'kd_trbmasuk' => $retur->no_retur,
                'kd_orders' => '',
                'id_barang' => $barang->id_barang,
                'kd_barang' => $d->kd_barang,
                'nmbrg_dtrbmasuk' => $d->nm_barang,
                'qty_dtrbmasuk' => -$d->qty,
                'sat_dtrbmasuk' => $d->satuan ?? '',
                'qty_grosir' => 0,
                'satgrosir_dtrbmasuk' => '',
                'hnasat_dtrbmasuk' => $d->harga,
                'diskon' => 0,
                'konversi' => 1,
                'hrgsat_dtrbmasuk' => $d->harga,
                'hrgjual_dtrbmasuk' => $barang->hrgjual_barang,
                'hrgttl_dtrbmasuk' => $tukar ? 0 : -$d->subtotal,
                'no_batch' => $d->no_batch,
                'exp_date' => optional($d->exp_date)->format('Y-m-d') ?? '2028-01-01',
                'tipe' => 1,
                'tipe_barang' => 'reguler',
            ]);
        }

        $kredit = $retur->penyelesaian === 'potong_hutang';
        DB::table('trbmasuk')->insert([
            'id_resto' => 'pusat',
            'petugas' => mb_substr($admin->nama_lengkap, 0, 30),
            'kd_trbmasuk' => $retur->no_retur,
            'kd_orders' => '',
            'tgl_trbmasuk' => now()->toDateString(),
            'id_supplier' => $retur->id_supplier,
            'nm_supplier' => mb_substr($retur->nm_supplier ?? '', 0, 50),
            'tlp_supplier' => mb_substr($supplier->tlp_supplier ?? '', 0, 50),
            'alamat_trbmasuk' => $supplier->alamat_supplier ?? '',
            'ttl_trbmasuk' => -$nilai,
            'dp_bayar' => 0,
            'sisa_bayar' => $kredit ? -$nilai : 0,
            'ket_trbmasuk' => 'RETUR ' . (Retur::PENYELESAIAN[$retur->penyelesaian] ?? '') .
                ($retur->no_faktur_ref ? ' | faktur ' . $retur->no_faktur_ref : '') . ' | ' . $retur->alasan,
            'jatuhtempo' => now()->toDateString(),
            'carabayar' => $kredit ? 'KREDIT' : 'LUNAS',
            'jenis' => 'pbf',
            'tgl_lunas' => $kredit ? '1970-01-01' : now()->toDateString(),
            'petugas_lunas' => $kredit ? '' : $admin->nama_lengkap,
        ]);
    }

    private function prosesPasien(Retur $retur, $admin): void
    {
        $shift = WaktuKerja::where('tanggal', now()->toDateString())->where('status', 'ON')->first();
        if (! $shift) {
            throw new RuntimeException('Shift kasir belum dibuka. Buka shift dulu karena uang retur dikembalikan dari kas.');
        }

        $asal = DB::table('trkasir')->where('kd_trkasir', $retur->kd_trkasir_asal)->first();
        $ctx = ['jenis' => 'retur_pasien', 'ref' => $retur->no_retur, 'keterangan' => 'Retur dari ' . ($retur->nm_pelanggan ?: 'pasien')];

        foreach ($retur->detail as $d) {
            $orig = DB::table('trkasir_detail')->where('id_dtrkasir', $d->id_dtrkasir_asal)->first();

            // Cek ulang sisa (bisa saja ada retur lain atas penjualan yang sama yang lebih dulu selesai).
            $sudahSelesai = (float) DB::table('retur_detail as rd')
                ->join('retur as r', 'r.id_retur', '=', 'rd.id_retur')
                ->where('rd.id_dtrkasir_asal', $d->id_dtrkasir_asal)
                ->where('r.status', 'selesai')
                ->sum('rd.qty');
            if ($orig && $d->qty > (float) $orig->qty_dtrkasir - $sudahSelesai + 0.0001) {
                throw new RuntimeException("Qty retur {$d->nm_barang} melebihi sisa penjualan.");
            }

            $exp = optional($d->exp_date)->format('Y-m-d');
            $this->stok->tambah($retur->id_lokasi, $d->kd_barang, $d->qty, $d->no_batch, $exp, $ctx);

            $barang = Product::where('kd_barang', $d->kd_barang)->first();
            Product::where('id_barang', $barang->id_barang)->increment('stok_barang', $d->qty);

            $this->catatBatchLama($d, $retur->no_retur, 'masuk');

            DB::table('trkasir_detail')->insert([
                'kd_trkasir' => $retur->no_retur,
                'id_barang' => $barang->id_barang,
                'kd_barang' => $d->kd_barang,
                'nmbrg_dtrkasir' => $d->nm_barang,
                'qty_dtrkasir' => -$d->qty,
                'sat_dtrkasir' => $d->satuan ?? '',
                'hrgjual_dtrkasir' => $d->harga,
                'disc' => 0,
                'modal' => $d->modal,
                'profit' => -($d->subtotal - $d->modal * $d->qty),
                'hrgttl_dtrkasir' => -$d->subtotal,
                'no_batch' => $d->no_batch === '-' ? null : mb_substr($d->no_batch, 0, 20),
                'exp_date' => $exp,
                'tipe' => $orig->tipe ?? 1,
                'komisi' => 0,
                'idadmin' => $admin->id_admin,
                'tipetx' => 1,
                'resep' => $orig->resep ?? 'TIDAK',
                'kd_bundle' => '',
                'nm_bundle' => '',
            ]);
        }

        DB::table('trkasir')->insert([
            'kd_trkasir' => $retur->no_retur,
            'id_user' => $admin->id_admin,
            'petugas' => $admin->nama_lengkap,
            'shift' => (int) $shift->shift,
            'tgl_trkasir' => now()->toDateString(),
            'id_pelanggan' => $asal->id_pelanggan ?? 0,
            'nm_pelanggan' => $asal->nm_pelanggan ?? '',
            'tlp_pelanggan' => $asal->tlp_pelanggan ?? '',
            'alamat_pelanggan' => $asal->alamat_pelanggan ?? '',
            'kodetx' => '',
            'ttl_trkasir' => -$retur->total,
            'dp_bayar' => -$retur->total,
            'diskon1' => 0,
            'diskon2' => 0,
            'sisa_bayar' => 0,
            'ket_trkasir' => 'RETUR dari ' . $retur->kd_trkasir_asal . ' | ' . $retur->alasan,
            'id_carabayar' => $asal->id_carabayar ?? 1,
            'jenistx' => $asal->jenistx ?? 1,
            'tipetx' => 1,
            'waktu_trx' => now(),
            'poin_awal' => 0,
            'tambahan_poin' => 0,
            'redeem_poin' => 0,
        ]);
    }

    /** Tabel batch lama (dipakai Laporan Dekat Expired). */
    private function catatBatchLama($d, string $kode, string $status): void
    {
        DB::table('batch')->insert([
            'tgl_transaksi' => now(),
            'no_batch' => mb_substr($d->no_batch ?: '-', 0, 10),
            'exp_date' => optional($d->exp_date)->format('Y-m-d') ?? '9999-12-31',
            'qty' => $d->qty,
            'satuan' => mb_substr($d->satuan ?? '', 0, 20),
            'kd_transaksi' => $kode,
            'kd_barang' => $d->kd_barang,
            'status' => $status,
        ]);
    }

    /** Qty yang sudah/sedang diretur untuk satu baris penjualan. */
    private function qtySudahRetur(int $idDtrkasir): float
    {
        return (float) DB::table('retur_detail as rd')
            ->join('retur as r', 'r.id_retur', '=', 'rd.id_retur')
            ->where('rd.id_dtrkasir_asal', $idDtrkasir)
            ->whereIn('r.status', ['diajukan', 'selesai'])
            ->sum('rd.qty');
    }

    private function sinkronDiam(?array $kdBarang): void
    {
        try {
            $this->stok->sinkronDefault($kdBarang);
        } catch (RuntimeException $e) {
            // Belum ada lokasi default -- abaikan.
        }
    }
}
