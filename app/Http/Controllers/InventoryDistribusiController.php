<?php

namespace App\Http\Controllers;

use App\Models\Distribusi;
use App\Models\DistribusiBatch;
use App\Models\DistribusiDetail;
use App\Models\Lokasi;
use App\Models\Product;
use App\Services\StokLokasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Transaksi > Distribusi Stok (module flag: distribusi).
 *
 * Alur:
 *   1. Depo/ruangan membuat permintaan            -> status "diajukan"
 *   2. APOTEKER memproses kirim (qty bisa disesuaikan, batch FEFO otomatis)
 *      -> stok pindah dari lokasi asal ke tujuan  -> status "dikirim"
 *      atau APOTEKER menolak                       -> status "ditolak"
 *   3. Penerima mengonfirmasi barang sampai        -> status "diterima"
 *   Pembuat boleh membatalkan selama masih "diajukan".
 */
class InventoryDistribusiController extends Controller
{
    public function __construct(private StokLokasiService $stok)
    {
    }

    public function index(Request $request)
    {
        $status = $request->query('status');
        $dari = $request->query('dari', now()->startOfMonth()->format('Y-m-d'));
        $sampai = $request->query('sampai', now()->format('Y-m-d'));

        $data = Distribusi::with(['asal', 'tujuan', 'pembuat'])
            ->withCount('detail')
            ->whereBetween('tgl_distribusi', [$dari, $sampai])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id_distribusi')
            ->get();

        return view('inventory.distribusi.index', [
            'judul' => 'Inventory',
            'data' => $data,
            'status' => $status,
            'dari' => $dari,
            'sampai' => $sampai,
            'menunggu' => Distribusi::where('status', 'diajukan')->count(),
        ]);
    }

    public function create()
    {
        $lokasi = Lokasi::aktif()->orderBy('kd_lokasi')->get();

        return view('inventory.distribusi.create', [
            'judul' => 'Inventory',
            'admin' => Auth::guard('admin')->user(),
            'lokasi' => $lokasi,
            'asalDefault' => optional(Lokasi::defaultMasuk())->id_lokasi,
            'tujuanDefault' => optional(Lokasi::defaultKeluar())->id_lokasi,
            // Daftar barang yang masih ada stoknya (total, semua lokasi), untuk dicentang massal --
            // saldo di lokasi asal yang sebenarnya tetap dicek/disesuaikan apoteker saat Proses Kirim (FEFO).
            'barangTersedia' => Product::where('stok_barang', '>', 0)
                ->orderBy('nm_barang')
                ->get(['kd_barang', 'nm_barang', 'sat_barang', 'stok_barang']),
        ]);
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'tgl_distribusi' => 'required|date',
            'id_lokasi_asal' => 'required|exists:lokasi,id_lokasi',
            'id_lokasi_tujuan' => 'required|different:id_lokasi_asal|exists:lokasi,id_lokasi',
            'catatan' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.kd_barang' => 'required|string|max:50',
            'items.*.qty' => 'required|numeric|gt:0',
            'items.*.keterangan' => 'nullable|string|max:255',
            'kirim_langsung' => 'nullable|boolean',
        ], [
            'id_lokasi_tujuan.different' => 'Lokasi tujuan harus berbeda dengan lokasi asal.',
            'items.required' => 'Tambahkan minimal satu barang.',
        ]);

        // Gabungkan baris barang yang sama.
        $items = collect($validated['items'])->groupBy('kd_barang')->map(fn ($g) => [
            'kd_barang' => (string) $g->first()['kd_barang'],
            'qty' => (float) $g->sum('qty'),
            'keterangan' => $g->pluck('keterangan')->filter()->implode('; '),
        ]);

        $barang = Product::whereIn('kd_barang', $items->keys()->all())->get()->keyBy(fn ($b) => (string) $b->kd_barang);
        $hilang = $items->keys()->diff($barang->keys());
        if ($hilang->isNotEmpty()) {
            return back()->withInput()->withErrors(['items' => 'Barang tidak ditemukan: ' . $hilang->implode(', ')]);
        }

        $distribusi = DB::transaction(function () use ($validated, $items, $barang) {
            $d = Distribusi::create([
                'no_distribusi' => Distribusi::nomorBaru(),
                'tgl_distribusi' => $validated['tgl_distribusi'],
                'id_lokasi_asal' => $validated['id_lokasi_asal'],
                'id_lokasi_tujuan' => $validated['id_lokasi_tujuan'],
                'catatan' => $validated['catatan'] ?? null,
                'status' => 'diajukan',
                'id_admin_buat' => Auth::guard('admin')->id(),
            ]);

            foreach ($items as $kd => $item) {
                $b = $barang[$kd];
                $d->detail()->create([
                    'kd_barang' => $kd,
                    'nm_barang' => $b->nm_barang,
                    'satuan' => $b->sat_barang,
                    'qty_minta' => $item['qty'],
                    'keterangan' => $item['keterangan'] ?: null,
                ]);
            }

            return $d;
        });

        $admin = Auth::guard('admin')->user();
        if ($request->boolean('kirim_langsung') && $admin->isApoteker()) {
            $distribusi->load('detail');
            $qtyMap = $distribusi->detail->mapWithKeys(fn ($d) => [$d->id_distribusi_detail => $d->qty_minta])->all();

            try {
                $this->prosesKirim($distribusi, $qtyMap, $admin);
            } catch (RuntimeException $e) {
                // Header tetap tersimpan sebagai "diajukan" supaya bisa dikoreksi qty-nya lalu diproses ulang.
                return redirect()->route('inventory.distribusi.show', $distribusi->id_distribusi)
                    ->with('error', 'Distribusi tersimpan tetapi belum terkirim: ' . $e->getMessage());
            }

            return redirect()->route('inventory.distribusi.show', $distribusi->id_distribusi)
                ->with('success', "Distribusi {$distribusi->no_distribusi} langsung dikirim. Stok sudah dipindahkan.");
        }

        return redirect()->route('inventory.distribusi.show', $distribusi->id_distribusi)
            ->with('success', "Permintaan {$distribusi->no_distribusi} berhasil diajukan, menunggu diproses apoteker.");
    }

    public function show(Distribusi $distribusi)
    {
        $distribusi->load(['asal', 'tujuan', 'pembuat', 'pengirim', 'penerima', 'penolak', 'detail.batch']);

        $saldoAsal = [];
        $batchAsal = collect();
        if ($distribusi->status === 'diajukan') {
            $kd = $distribusi->detail->pluck('kd_barang')->all();
            // Rapikan selisih dari modul pembelian/kasir dulu supaya saldo yang tampil akurat.
            $this->sinkronDiam($kd);
            $saldoAsal = DB::table('stok_lokasi')
                ->where('id_lokasi', $distribusi->id_lokasi_asal)
                ->whereIn('kd_barang', $kd)
                ->groupBy('kd_barang')
                ->selectRaw('kd_barang, SUM(qty) AS saldo')
                ->pluck('saldo', 'kd_barang')
                ->map(fn ($v) => (float) $v)
                ->all();

            // Rincian batch utk modal pilih batch manual (default tetap FEFO kalau tidak dipilih).
            // Sumbernya ledger `batch` (global, legacy -- sama dipakai kasir/trkasir), BUKAN
            // stok_lokasi: stok lama masuk lewat trbmasuk/trbmasukpbf yang tidak pernah menulis
            // no_batch ke stok_lokasi (cuma ditambal `sinkronDefault()` jadi baris tanpa batch
            // '-'), jadi stok_lokasi memang tidak granular per batch utk sebagian besar barang.
            // Dipilih sisa (masuk - keluar) > 0 per (kd_barang, no_batch, exp_date), sama seperti
            // InventoryLapbatchController. Lihat juga override no_batch/exp_date di
            // StokLokasiService::kurang() yang mencatat pilihan ini di DistribusiBatch meski
            // pengurangan fisik stok_lokasi-nya masih dari baris yang ada (biasanya '-').
            $batchAsal = DB::table('batch')
                ->whereIn('kd_barang', $kd)
                ->whereRaw('MONTH(exp_date) != 0 AND DAY(exp_date) != 0')
                ->selectRaw("
                    kd_barang, no_batch, exp_date,
                    SUM(CASE WHEN status = 'masuk' THEN qty ELSE 0 END)
                        - SUM(CASE WHEN status = 'keluar' THEN qty ELSE 0 END) AS qty
                ")
                ->groupBy('kd_barang', 'no_batch', 'exp_date')
                ->havingRaw("
                    SUM(CASE WHEN status = 'masuk' THEN qty ELSE 0 END)
                        - SUM(CASE WHEN status = 'keluar' THEN qty ELSE 0 END) > 0
                ")
                ->orderByRaw('exp_date IS NULL')
                ->orderBy('exp_date')
                ->get()
                ->groupBy('kd_barang');
        }

        return view('inventory.distribusi.show', [
            'judul' => 'Inventory',
            'd' => $distribusi,
            'saldoAsal' => $saldoAsal,
            'batchAsal' => $batchAsal,
            'admin' => Auth::guard('admin')->user(),
        ]);
    }

    /** APOTEKER: proses kirim -> stok pindah. */
    public function kirim(Request $request, Distribusi $distribusi)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isApoteker(), 403, 'Hanya apoteker yang dapat memproses distribusi.');

        if ($distribusi->status !== 'diajukan') {
            return back()->with('error', 'Distribusi ini sudah diproses.');
        }

        $validated = $request->validate([
            'qty_kirim' => 'required|array',
            'qty_kirim.*' => 'nullable|numeric|min:0',
            'batch_pilihan' => 'nullable|array',
            'batch_pilihan.*' => 'nullable|string|max:50',
        ]);

        $distribusi->load('detail');

        try {
            $this->prosesKirim($distribusi, $validated['qty_kirim'], $admin, $validated['batch_pilihan'] ?? []);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', "Distribusi {$distribusi->no_distribusi} dikirim. Stok sudah dipindahkan ke {$distribusi->tujuan->nm_lokasi}.");
    }

    /** APOTEKER: tolak permintaan. */
    public function tolak(Request $request, Distribusi $distribusi)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isApoteker(), 403, 'Hanya apoteker yang dapat menolak distribusi.');

        $validated = $request->validate(['alasan_tolak' => 'required|string|max:255']);

        if ($distribusi->status !== 'diajukan') {
            return back()->with('error', 'Distribusi ini sudah diproses.');
        }

        $distribusi->update([
            'status' => 'ditolak',
            'id_admin_tolak' => $admin->id_admin,
            'tgl_tolak' => now(),
            'alasan_tolak' => $validated['alasan_tolak'],
        ]);

        return back()->with('success', "Permintaan {$distribusi->no_distribusi} ditolak.");
    }

    /** Penerima mengonfirmasi barang sudah sampai (tidak mengubah stok). */
    public function terima(Request $request, Distribusi $distribusi)
    {
        if ($distribusi->status !== 'dikirim') {
            return back()->with('error', 'Hanya distribusi berstatus "Dikirim" yang bisa dikonfirmasi diterima.');
        }

        $v = $request->validate(['nm_penerima' => ['required', 'string', 'max:100']], [
            'nm_penerima.required' => 'Isi nama yang menerima barang.',
        ]);

        $distribusi->update([
            'status' => 'diterima',
            'id_admin_terima' => Auth::guard('admin')->id(),
            'tgl_terima' => now(),
            'nm_penerima' => $v['nm_penerima'],
        ]);

        return back()->with('success', "Distribusi {$distribusi->no_distribusi} dikonfirmasi diterima.");
    }

    /** Pembuat (atau pemilik) membatalkan selama masih diajukan. */
    public function batal(Distribusi $distribusi)
    {
        $admin = Auth::guard('admin')->user();

        if ($distribusi->status !== 'diajukan') {
            return back()->with('error', 'Hanya permintaan berstatus "Diajukan" yang bisa dibatalkan.');
        }
        abort_unless((int) $admin->id_admin === (int) $distribusi->id_admin_buat || $admin->isPemilik(), 403,
            'Hanya pembuat permintaan yang dapat membatalkan.');

        $distribusi->update(['status' => 'batal']);

        return back()->with('success', "Permintaan {$distribusi->no_distribusi} dibatalkan.");
    }

    public function cetak(Distribusi $distribusi)
    {
        $distribusi->load(['asal', 'tujuan', 'pembuat', 'pengirim', 'penerima', 'detail.batch']);

        return view('inventory.distribusi.cetak', [
            'd' => $distribusi,
            'header' => DB::table('setheader')->first(),
        ]);
    }

    /**
     * Pindahkan stok sesuai qty kirim per detail, simpan rincian batch, set status "dikirim".
     *
     * @param  array<int|string, mixed>  $qtyMap  id_distribusi_detail => qty kirim
     * @throws RuntimeException
     */
    private function prosesKirim(Distribusi $distribusi, array $qtyMap, $admin, array $batchMap = []): void
    {
        $this->sinkronDiam($distribusi->detail->pluck('kd_barang')->all());

        DB::transaction(function () use ($distribusi, $qtyMap, $admin, $batchMap) {
            // Kunci header supaya tidak diproses dua kali bersamaan.
            $fresh = Distribusi::whereKey($distribusi->id_distribusi)->lockForUpdate()->first();
            if ($fresh->status !== 'diajukan') {
                throw new RuntimeException('Distribusi ini sudah diproses oleh pengguna lain.');
            }

            $totalKirim = 0;
            foreach ($distribusi->detail as $det) {
                $qty = (float) ($qtyMap[$det->id_distribusi_detail] ?? 0);
                $det->qty_kirim = $qty;
                $det->save();

                if ($qty <= 0) {
                    continue;
                }

                $rincian = $this->stok->pindah(
                    $distribusi->id_lokasi_asal,
                    $distribusi->id_lokasi_tujuan,
                    $det->kd_barang,
                    $qty,
                    $distribusi->no_distribusi,
                    $det->nm_barang,
                    $batchMap[$det->id_distribusi_detail] ?? null
                );

                foreach ($rincian as $r) {
                    DistribusiBatch::create([
                        'id_distribusi_detail' => $det->id_distribusi_detail,
                        'no_batch' => $r['no_batch'],
                        'exp_date' => $r['exp_date'],
                        'qty' => $r['qty'],
                    ]);
                }
                $totalKirim += $qty;
            }

            if ($totalKirim <= 0) {
                throw new RuntimeException('Isi minimal satu qty kirim, atau gunakan tombol Tolak.');
            }

            $fresh->update([
                'status' => 'dikirim',
                'id_admin_kirim' => $admin->id_admin,
                'tgl_kirim' => now(),
            ]);
        });
    }

    private function sinkronDiam(array $kdBarang): void
    {
        try {
            $this->stok->sinkronDefault($kdBarang);
        } catch (RuntimeException $e) {
            // Belum ada lokasi default -- biarkan, saldo apa adanya.
        }
    }
}
