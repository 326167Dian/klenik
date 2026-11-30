<?php

namespace App\Http\Controllers;

use App\Models\HargaPenjamin;
use App\Models\MarginPenjamin;
use App\Models\Penjamin;
use App\Models\Product;
use App\Services\HargaPenjaminService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Data Master > Penjamin & Harga (module flag: mpenjamin).
 * Master penjamin, margin per jenis obat, harga khusus per barang, dan daftar harga per penjamin.
 */
class InventoryPenjaminController extends Controller
{
    public function __construct(private HargaPenjaminService $harga)
    {
    }

    public function index()
    {
        $penjamin = Penjamin::withCount(['margin', 'hargaKhusus'])
            ->orderByDesc('aktif')->orderBy('id_penjamin')->get();

        return view('inventory.penjamin.index', [
            'judul' => 'Inventory',
            'penjamin' => $penjamin,
        ]);
    }

    public function create()
    {
        return view('inventory.penjamin.form', [
            'judul' => 'Inventory',
            'p' => new Penjamin(['jenis' => 'asuransi', 'dasar_harga' => 'hpp', 'pembulatan' => 100, 'aktif' => true]),
        ]);
    }

    public function store(Request $request)
    {
        $p = Penjamin::create($this->validasi($request));

        return redirect()->route('inventory.penjamin.show', $p->id_penjamin)
            ->with('success', "Penjamin {$p->nm_penjamin} ditambahkan. Atur margin per jenis obat atau harga khusus di bawah.");
    }

    public function edit(Penjamin $penjamin)
    {
        return view('inventory.penjamin.form', ['judul' => 'Inventory', 'p' => $penjamin]);
    }

    public function update(Request $request, Penjamin $penjamin)
    {
        $penjamin->update($this->validasi($request, $penjamin));

        return redirect()->route('inventory.penjamin.show', $penjamin->id_penjamin)->with('success', 'Penjamin diperbarui.');
    }

    public function destroy(Penjamin $penjamin)
    {
        if ($penjamin->kd_penjamin === 'UMUM') {
            return back()->with('error', 'Penjamin UMUM adalah bawaan sistem dan tidak bisa dihapus.');
        }

        $penjamin->delete(); // margin & harga khusus ikut terhapus (cascade)

        return redirect()->route('inventory.penjamin.index')->with('success', 'Penjamin dihapus.');
    }

    /** Detail: margin per jenis obat + harga khusus + daftar harga. */
    public function show(Request $request, Penjamin $penjamin)
    {
        $jenisList = DB::table('barang')
            ->select('jenisobat', DB::raw('COUNT(*) AS jml'))
            ->groupBy('jenisobat')
            ->orderBy('jenisobat')
            ->get();
        // jenis yang terdaftar di master tetapi belum dipakai barang mana pun
        $terdaftar = DB::table('jenis_obat')->pluck('jenisobat');
        foreach ($terdaftar as $j) {
            if (! $jenisList->contains('jenisobat', $j)) {
                $jenisList->push((object) ['jenisobat' => $j, 'jml' => 0]);
            }
        }

        $margin = $penjamin->margin()->pluck('margin_persen', 'jenisobat');

        $khusus = HargaPenjamin::with('barang')
            ->where('id_penjamin', $penjamin->id_penjamin)
            ->orderByDesc('updated_at')
            ->get();

        // Daftar harga (simulasi) dengan pencarian & paginasi
        $cari = trim((string) $request->query('q', ''));
        $barang = Product::query()
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('nm_barang', 'like', "%{$cari}%")->orWhere('kd_barang', 'like', "{$cari}%");
            }))
            ->when($request->query('stok') === '1', fn ($q) => $q->where('stok_barang', '>', 0))
            ->orderBy('nm_barang')
            ->paginate(25)
            ->withQueryString();

        $daftar = $barang->getCollection()->map(fn ($b) => [
            'b' => $b,
            'h' => $this->harga->harga($b, $penjamin),
        ]);

        return view('inventory.penjamin.show', [
            'judul' => 'Inventory',
            'p' => $penjamin,
            'jenisList' => $jenisList->sortBy('jenisobat')->values(),
            'margin' => $margin,
            'khusus' => $khusus,
            'barang' => $barang,
            'daftar' => $daftar,
            'cari' => $cari,
        ]);
    }

    /** Simpan margin per jenis obat (kosong = ikut margin default). */
    public function simpanMargin(Request $request, Penjamin $penjamin)
    {
        $v = $request->validate([
            'margin' => 'array',
            'margin.*' => 'nullable|numeric|min:-100|max:1000',
        ]);

        DB::transaction(function () use ($v, $penjamin) {
            foreach ($v['margin'] ?? [] as $jenis => $nilai) {
                $jenis = (string) $jenis;
                if ($nilai === null || $nilai === '') {
                    MarginPenjamin::where('id_penjamin', $penjamin->id_penjamin)->where('jenisobat', $jenis)->delete();
                    continue;
                }
                MarginPenjamin::updateOrCreate(
                    ['id_penjamin' => $penjamin->id_penjamin, 'jenisobat' => $jenis],
                    ['margin_persen' => (float) $nilai]
                );
            }
        });

        return redirect()->to(route('inventory.penjamin.show', $penjamin->id_penjamin) . '#margin')
            ->with('success', 'Margin per jenis obat disimpan.');
    }

    /** Tambah / ubah harga khusus satu barang. */
    public function simpanHargaKhusus(Request $request, Penjamin $penjamin)
    {
        $v = $request->validate([
            'kd_barang' => 'required|string|max:50|exists:barang,kd_barang',
            'harga' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string|max:255',
        ]);

        HargaPenjamin::updateOrCreate(
            ['id_penjamin' => $penjamin->id_penjamin, 'kd_barang' => (string) $v['kd_barang']],
            ['harga' => $v['harga'], 'keterangan' => $v['keterangan'] ?? null, 'id_admin' => Auth::guard('admin')->id()]
        );

        return redirect()->to(route('inventory.penjamin.show', $penjamin->id_penjamin) . '#khusus')
            ->with('success', 'Harga khusus disimpan.');
    }

    public function hapusHargaKhusus(Penjamin $penjamin, HargaPenjamin $harga)
    {
        abort_unless((int) $harga->id_penjamin === (int) $penjamin->id_penjamin, 404);
        $harga->delete();

        return redirect()->to(route('inventory.penjamin.show', $penjamin->id_penjamin) . '#khusus')
            ->with('success', 'Harga khusus dihapus, barang kembali memakai rumus margin.');
    }

    /** Cari barang untuk form harga khusus (AJAX). */
    public function barangSearch(Request $request, Penjamin $penjamin)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $rows = Product::where('nm_barang', 'like', "%{$q}%")
            ->orWhere('kd_barang', 'like', "{$q}%")
            ->orderBy('nm_barang')->limit(20)->get();

        return response()->json($rows->map(fn ($b) => [
            'kd_barang' => (string) $b->kd_barang,
            'nm_barang' => $b->nm_barang,
            'sat_barang' => $b->sat_barang,
            'hpp' => (float) $b->hrgsat_barang,
            'harga_umum' => (float) $b->hrgjual_barang,
            'harga_rumus' => $this->harga->harga($b, $penjamin)['harga'],
        ]));
    }

    /**
     * Cek harga satu barang untuk satu/semua penjamin aktif (JSON).
     * Disiapkan untuk dipakai kasir / resep klinik: /inventory/penjamin-cek-harga?kd_barang=..&id_penjamin=..
     */
    public function cekHarga(Request $request)
    {
        $v = $request->validate([
            'kd_barang' => 'required|string',
            'id_penjamin' => 'nullable|integer',
        ]);

        $barang = Product::where('kd_barang', $v['kd_barang'])->firstOrFail();
        $penjamin = Penjamin::aktif()
            ->when($v['id_penjamin'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->orderBy('id_penjamin')->get();

        return response()->json([
            'kd_barang' => (string) $barang->kd_barang,
            'nm_barang' => $barang->nm_barang,
            'harga' => $penjamin->map(fn ($p) => ['id_penjamin' => $p->id_penjamin, 'kd_penjamin' => $p->kd_penjamin,
                'nm_penjamin' => $p->nm_penjamin] + $this->harga->harga($barang, $p))->values(),
        ]);
    }

    /** Cetak daftar harga obat untuk satu penjamin (barang yang ada stok). */
    public function cetak(Request $request, Penjamin $penjamin)
    {
        $semua = $request->query('semua') === '1';
        $barang = Product::query()
            ->when(! $semua, fn ($q) => $q->where('stok_barang', '>', 0))
            ->orderBy('nm_barang')
            ->get();

        return view('inventory.penjamin.cetak', [
            'p' => $penjamin,
            'daftar' => $barang->map(fn ($b) => ['b' => $b, 'h' => $this->harga->harga($b, $penjamin)]),
            'header' => DB::table('setheader')->first(),
            'semua' => $semua,
        ]);
    }

    private function validasi(Request $request, ?Penjamin $p = null): array
    {
        $data = $request->validate([
            'kd_penjamin' => ['required', 'string', 'max:15', 'alpha_dash',
                Rule::unique('penjamin', 'kd_penjamin')->ignore($p?->id_penjamin, 'id_penjamin')],
            'nm_penjamin' => 'required|string|max:100',
            'jenis' => ['required', Rule::in(array_keys(Penjamin::JENIS))],
            'dasar_harga' => ['required', Rule::in(array_keys(Penjamin::DASAR))],
            'margin_persen' => 'required|numeric|min:-100|max:1000',
            'pembulatan' => 'required|integer|min:1|max:100000',
            'ditanggung_persen' => 'required|numeric|min:0|max:100',
            'no_kontrak' => 'nullable|string|max:100',
            'kontrak_sampai' => 'nullable|date',
            'kontak' => 'nullable|string|max:150',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $data['kd_penjamin'] = strtoupper($data['kd_penjamin']);
        $data['aktif'] = $request->boolean('aktif');

        if ($p && $p->kd_penjamin === 'UMUM') {
            $data['kd_penjamin'] = 'UMUM';
            $data['aktif'] = true;
        }

        return $data;
    }
}
