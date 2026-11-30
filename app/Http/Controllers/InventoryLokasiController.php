<?php

namespace App\Http\Controllers;

use App\Models\Lokasi;
use App\Models\StokLokasi;
use App\Services\StokLokasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Data Master > Lokasi Stok (module flag: mlokasi).
 * Mengelola gudang/depo/ruangan dan menampilkan saldo stok per lokasi.
 */
class InventoryLokasiController extends Controller
{
    public function index()
    {
        $rekap = StokLokasi::query()
            ->join('barang', DB::raw('CAST(barang.kd_barang AS CHAR)'), '=', 'stok_lokasi.kd_barang')
            ->where('stok_lokasi.qty', '<>', 0)
            ->groupBy('stok_lokasi.id_lokasi')
            ->selectRaw('stok_lokasi.id_lokasi,
                COUNT(DISTINCT stok_lokasi.kd_barang) AS jml_item,
                SUM(stok_lokasi.qty * barang.hrgsat_barang) AS nilai')
            ->get()
            ->keyBy('id_lokasi');

        $selisih = DB::selectOne("
            SELECT COUNT(*) AS jml FROM barang b
            LEFT JOIN (SELECT kd_barang, SUM(qty) total FROM stok_lokasi GROUP BY kd_barang) s
              ON s.kd_barang = CAST(b.kd_barang AS CHAR)
            WHERE ABS(b.stok_barang - COALESCE(s.total, 0)) > 0.0001
        ")->jml ?? 0;

        return view('inventory.lokasi.index', [
            'judul' => 'Inventory',
            'lokasi' => Lokasi::orderByDesc('aktif')->orderBy('kd_lokasi')->get(),
            'rekap' => $rekap,
            'jmlSelisih' => (int) $selisih,
        ]);
    }

    public function create()
    {
        return view('inventory.lokasi.form', [
            'judul' => 'Inventory',
            'lokasi' => new Lokasi(['jenis' => 'depo', 'aktif' => true]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        DB::transaction(function () use ($data) {
            $this->resetDefault($data);
            Lokasi::create($data);
        });

        return redirect()->route('inventory.lokasi.index')->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function edit(Lokasi $lokasi)
    {
        return view('inventory.lokasi.form', [
            'judul' => 'Inventory',
            'lokasi' => $lokasi,
        ]);
    }

    public function update(Request $request, Lokasi $lokasi)
    {
        $data = $this->validasi($request, $lokasi);

        if (! $data['aktif'] && $this->adaStok($lokasi)) {
            return back()->withInput()->withErrors(['aktif' => 'Lokasi masih memiliki stok, kosongkan/pindahkan dulu sebelum dinonaktifkan.']);
        }

        DB::transaction(function () use ($data, $lokasi) {
            $this->resetDefault($data, $lokasi->id_lokasi);
            $lokasi->update($data);
        });

        return redirect()->route('inventory.lokasi.index')->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function destroy(Lokasi $lokasi)
    {
        if ($this->adaStok($lokasi)) {
            return back()->with('error', "Lokasi {$lokasi->nm_lokasi} masih memiliki stok, tidak bisa dihapus.");
        }
        if ($lokasi->default_masuk || $lokasi->default_keluar) {
            return back()->with('error', 'Lokasi default tidak bisa dihapus. Pindahkan status default ke lokasi lain dulu.');
        }

        $lokasi->stok()->delete(); // baris ber-qty 0
        $lokasi->delete();

        return redirect()->route('inventory.lokasi.index')->with('success', 'Lokasi berhasil dihapus.');
    }

    /** Saldo stok per batch pada satu lokasi. */
    public function stok(Request $request, Lokasi $lokasi)
    {
        $cari = trim((string) $request->query('q', ''));
        $hanyaAda = $request->query('kosong') !== '1';

        $rows = StokLokasi::query()
            ->join('barang', DB::raw('CAST(barang.kd_barang AS CHAR)'), '=', 'stok_lokasi.kd_barang')
            ->where('stok_lokasi.id_lokasi', $lokasi->id_lokasi)
            ->when($hanyaAda, fn ($q) => $q->where('stok_lokasi.qty', '<>', 0))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($w) use ($cari) {
                    $w->where('barang.nm_barang', 'like', "%{$cari}%")
                        ->orWhere('stok_lokasi.kd_barang', 'like', "%{$cari}%")
                        ->orWhere('stok_lokasi.no_batch', 'like', "%{$cari}%");
                });
            })
            ->orderBy('barang.nm_barang')
            ->orderByRaw('stok_lokasi.exp_date IS NULL')
            ->orderBy('stok_lokasi.exp_date')
            ->select([
                'stok_lokasi.*',
                'barang.nm_barang',
                'barang.sat_barang',
                'barang.hrgsat_barang',
            ])
            ->paginate(50)
            ->withQueryString();

        return view('inventory.lokasi.stok', [
            'judul' => 'Inventory',
            'lokasi' => $lokasi,
            'semuaLokasi' => Lokasi::aktif()->orderBy('kd_lokasi')->get(),
            'rows' => $rows,
            'cari' => $cari,
            'hanyaAda' => $hanyaAda,
        ]);
    }

    /** Rapikan selisih barang.stok_barang vs total stok_lokasi. */
    public function sinkron(StokLokasiService $service)
    {
        try {
            $hasil = $service->sinkronDefault();
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', sprintf(
            'Sinkron selesai: %d item diperiksa, %d ditambah ke lokasi default masuk, %d dikurangi dari lokasi default keluar.',
            $hasil['diperiksa'],
            $hasil['ditambah'],
            $hasil['dikurangi']
        ));
    }

    private function validasi(Request $request, ?Lokasi $lokasi = null): array
    {
        $data = $request->validate([
            'kd_lokasi' => [
                'required', 'string', 'max:10', 'alpha_dash',
                Rule::unique('lokasi', 'kd_lokasi')->ignore($lokasi?->id_lokasi, 'id_lokasi'),
            ],
            'nm_lokasi' => 'required|string|max:100',
            'jenis' => ['required', Rule::in(array_keys(Lokasi::JENIS))],
            'keterangan' => 'nullable|string|max:255',
        ]);

        $data['kd_lokasi'] = strtoupper($data['kd_lokasi']);
        $data['default_masuk'] = $request->boolean('default_masuk');
        $data['default_keluar'] = $request->boolean('default_keluar');
        $data['aktif'] = $request->boolean('aktif');

        if (! $data['aktif']) {
            $data['default_masuk'] = false;
            $data['default_keluar'] = false;
        }

        return $data;
    }

    /** Hanya boleh ada satu lokasi default_masuk dan satu default_keluar. */
    private function resetDefault(array $data, ?int $kecuali = null): void
    {
        foreach (['default_masuk', 'default_keluar'] as $kolom) {
            if (! empty($data[$kolom])) {
                Lokasi::where($kolom, true)
                    ->when($kecuali, fn ($q) => $q->where('id_lokasi', '<>', $kecuali))
                    ->update([$kolom => false]);
            }
        }
    }

    private function adaStok(Lokasi $lokasi): bool
    {
        return $lokasi->stok()->where('qty', '<>', 0)->exists();
    }
}
