<?php

namespace App\Http\Controllers;

use App\Models\Kdbm;
use App\Models\Product;
use App\Models\Resep;
use App\Models\SupplierOrderDetail;
use App\Services\KerjaApotekerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Klinik > Farmasi > Kerja Apoteker (module flag: farmasi).
 * Merangkum yang perlu ditindaklanjuti apoteker; pesanan diteruskan ke draf Pesan Barang (butuh flag orders).
 */
class InventoryKerjaApotekerController extends Controller
{
    private const TAB = ['pengadaan', 'depo', 'resep', 'kedaluwarsa'];

    public function index(Request $request, KerjaApotekerService $svc)
    {
        $tab = in_array($request->query('tab'), self::TAB, true) ? $request->query('tab') : 'pengadaan';
        $angka = fn (string $nama, int $bawaan, int $maks) => min($maks, max(1, (int) $request->query($nama, $bawaan)));
        $batas = $angka('batas', 7, 60);
        $target = max($batas, $angka('target', 30, 180));
        $bulan = $angka('bulan', 6, 24);

        $data = [
            'pengadaan' => $svc->pengadaan($batas, $target),
            'depo' => $svc->isiDepo($batas),
            'resep' => $svc->takTersedia(),
            'kedaluwarsa' => $svc->kedaluwarsa($bulan),
        ];
        // Barang tanpa pemakaian yang hanya di bawah stok buffer disembunyikan kecuali diminta: buffer bawaan master
        // membuat ratusan barang yang tidak pernah dipakai klinik ikut tampil.
        $tanpaPakai = $data['pengadaan']->filter(fn ($r) => $r->butuh <= 0)->count();
        $buffer = $request->boolean('buffer');
        if (! $buffer) {
            $data['pengadaan'] = $data['pengadaan']->filter(fn ($r) => $r->butuh > 0)->values();
        }
        $jumlah = array_map(fn ($d) => $d->count(), $data);

        // Satu surat pesanan = satu supplier, jadi daftar bisa disaring per supplier.
        $idSupplier = (int) $request->query('supplier');
        $pemasok = DB::table('barang_supplier as bs')->join('supplier as s', 's.id_supplier', '=', 'bs.id_supplier')
            ->whereIn('bs.id_barang', $data['pengadaan']->pluck('id_barang'))->orderBy('s.nm_supplier')->distinct()
            ->get(['bs.id_barang', 's.id_supplier', 's.nm_supplier']);
        if ($idSupplier) {
            $punya = $pemasok->where('id_supplier', $idSupplier)->pluck('id_barang')->flip();
            $data['pengadaan'] = $data['pengadaan']->filter(fn ($r) => isset($punya[$r->id_barang]))->values();
        }

        $admin = Auth::guard('admin')->user();

        return view('inventory.klinik.farmasi.kerja', [
            'judul' => 'Inventory',
            'tab' => $tab,
            'batas' => $batas,
            'target' => $target,
            'bulan' => $bulan,
            'buffer' => $buffer,
            'tanpaPakai' => $tanpaPakai,
            'data' => $data[$tab],
            'jumlah' => $jumlah,
            'stok' => $svc->dasar()->keyBy('kd_barang'),
            'hariData' => $svc->hariData(),
            'idSupplier' => $idSupplier,
            'supplier' => $pemasok->unique('id_supplier')->values(),
            'pemasok' => $pemasok->groupBy('id_barang'),
            'bolehPesan' => $admin->hasModuleAccess('orders'),
            'bolehDistribusi' => $admin->hasModuleAccess('distribusi'),
            'belumTelaah' => Resep::belumDitelaah()->count(),
            'menungguTelaah' => Resep::where('status', 'dikirim')->count(),
        ]);
    }

    /** Masukkan barang terpilih ke draf Pesan Barang milik akun ini. Belum memesan apa pun. */
    public function pesan(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->hasModuleAccess('orders'), 403, 'Akun Anda belum punya menu Pesan Barang.');

        $v = $request->validate([
            'pilih' => 'required|array|min:1',
            'pilih.*' => 'required|distinct|exists:barang,kd_barang',
            'qty' => 'required|array',
            'id_supplier' => 'nullable|integer|exists:supplier,id_supplier',
        ], ['pilih.required' => 'Centang minimal satu barang.']);
        $qty = [];
        foreach ($v['pilih'] as $kd) {
            $n = $v['qty'][$kd] ?? null;
            if (! is_numeric($n) || $n <= 0 || $n > 1000000) {
                throw ValidationException::withMessages(['qty' => 'Isi jumlah pesan (lebih dari 0) untuk setiap barang yang dicentang.']);
            }
            $qty[$kd] = (float) $n;
        }

        $barang = Product::whereIn('kd_barang', $v['pilih'])->get();
        if ($salah = $barang->first(fn ($b) => (float) $b->konversi <= 0)) {
            throw ValidationException::withMessages(['pilih' => "Isi satuan {$salah->nm_barang} (konversi) belum diatur di Item Barang."]);
        }

        DB::transaction(function () use ($barang, $qty, $admin) {
            $kode = $this->kodeDraf($admin->id_admin);
            $terjual = DB::table('trkasir_detail as d')->join('trkasir as t', 't.kd_trkasir', '=', 'd.kd_trkasir')
                ->whereBetween('t.tgl_trkasir', [now()->subDays(30)->toDateString(), now()->toDateString()])
                ->whereIn('d.id_barang', $barang->pluck('id_barang'))->groupBy('d.id_barang')->selectRaw('d.id_barang, SUM(d.qty_dtrkasir) AS n')->pluck('n', 'id_barang');

            foreach ($barang as $b) {
                $lama = SupplierOrderDetail::where('kd_trbmasuk', $kode)->where('kd_barang', (string) $b->kd_barang)->lockForUpdate()->first();
                // Sudah ada di draf -> ditambahkan (saran di halaman ini sudah dikurangi isi draf)
                $total = $qty[(string) $b->kd_barang] + (float) ($lama->qty_dtrbmasuk ?? 0);
                $q30 = (float) ($terjual[$b->id_barang] ?? 0);
                $isi = [
                    'qty_dtrbmasuk' => $total,
                    'qtygrosir_dtrbmasuk' => $total / $b->konversi,
                    'hrgttl_dtrbmasuk' => $total * (float) $b->hrgsat_barang,
                    'hrgsat_dtrbmasuk' => $b->hrgsat_barang,
                    'rasio' => $q30 > 0 ? min(99999999, round(($total + $b->stok_barang) / $q30 * 100, 2)) : null,
                    'masuk' => '1',
                ];
                $lama ? $lama->update($isi) : SupplierOrderDetail::create($isi + [
                    'kd_trbmasuk' => $kode, 'id_barang' => $b->id_barang, 'kd_barang' => (string) $b->kd_barang, 'nmbrg_dtrbmasuk' => $b->nm_barang,
                    'sat_dtrbmasuk' => $b->sat_barang, 'satgrosir_dtrbmasuk' => $b->sat_grosir, 'konversi' => $b->konversi,
                    'hrgjual_dtrbmasuk' => $b->hrgjual_barang, 'hnasat_dtrbmasuk' => $b->hna, 'diskon' => 0, 'no_batch' => '',
                ]);
            }
        });

        return redirect()->route('inventory.orders.create', array_filter(['id_supplier' => $v['id_supplier'] ?? null]))
            ->with('success', $barang->count() . ' barang masuk ke draf Pesan Barang. Periksa jumlah dan supplier, lalu simpan pesanannya.');
    }

    /** Kode draf terbuka akun ini; logikanya sama dengan InventoryOrdersController::resolveOpenKode(). */
    private function kodeDraf(int $idAdmin): string
    {
        $ada = Kdbm::where('id_admin', $idAdmin)->where('id_resto', 'pesan')->where('stt_kdbm', 'ON')->first();
        if ($ada) {
            return $ada->kd_trbmasuk;
        }

        $kode = 'ORD-' . now()->format('dmyhis');
        if (Kdbm::where('kd_trbmasuk', $kode)->exists()) {
            $kode = 'ORD-' . now()->addSecond()->format('dmyhis');
        }
        Kdbm::create(['kd_trbmasuk' => $kode, 'id_resto' => 'pesan', 'id_admin' => $idAdmin]);

        return $kode;
    }
}
