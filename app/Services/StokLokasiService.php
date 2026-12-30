<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Lokasi;
use App\Models\StokLokasi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Satu-satunya pintu untuk mengubah saldo stok_lokasi.
 * Modul lain (penerimaan, distribusi, kasir, resep, retur) WAJIB lewat sini
 * supaya aturan FEFO & buku mutasi (mutasi_stok_lokasi) konsisten.
 *
 * $ctx (opsional) = ['jenis' => 'distribusi_keluar', 'ref' => 'DST-...', 'keterangan' => '...']
 *
 * Catatan: service ini TIDAK mengubah barang.stok_barang (total). Modul lama
 * masih mengurus kolom itu sendiri; selisihnya dirapikan lewat sinkronDefault().
 */
class StokLokasiService
{
    private const EPS = 0.0001;

    /** Tambah stok ke satu lokasi (per batch). */
    public function tambah(int $idLokasi, string $kdBarang, float $qty, ?string $noBatch = null, $expDate = null, array $ctx = []): void
    {
        if ($qty <= 0) {
            return;
        }

        $noBatch = $this->normalBatch($noBatch);

        DB::transaction(function () use ($idLokasi, $kdBarang, $qty, $noBatch, $expDate, $ctx) {
            $row = StokLokasi::where('id_lokasi', $idLokasi)
                ->where('kd_barang', $kdBarang)
                ->where('no_batch', $noBatch)
                ->lockForUpdate()
                ->first();

            if ($row) {
                $row->qty = round($row->qty + $qty, 4);
                if ($expDate && ! $row->exp_date) {
                    $row->exp_date = $expDate;
                }
                $row->save();
            } else {
                $row = StokLokasi::create([
                    'id_lokasi' => $idLokasi,
                    'kd_barang' => $kdBarang,
                    'no_batch' => $noBatch,
                    'exp_date' => $expDate ?: null,
                    'qty' => $qty,
                ]);
            }

            $this->catat($idLokasi, $kdBarang, $noBatch, $row->exp_date ?? $expDate, $qty, 0, $ctx + ['jenis' => 'penyesuaian']);
        });
    }

    /**
     * Kurangi stok dari satu lokasi. Bila $noBatch kosong dipakai FEFO
     * (expired paling dekat keluar duluan, baris tanpa ED paling akhir).
     *
     * Bila $noBatch diisi (dipilih manual oleh apoteker dari ledger `batch` legacy),
     * baris stok_lokasi yang cocok persis diutamakan; tapi banyak stok lama belum
     * granular per-batch di stok_lokasi (cuma numpuk di baris '-' -- lihat catatan di
     * InventoryDistribusiController::show()), jadi kalau baris persis itu tidak ada/tidak
     * cukup, sisanya tetap diambil dari baris lain (FEFO) dan DICATAT seolah dari batch
     * yang dipilih apoteker (no_batch + ED asli dicari dari ledger `batch` bila perlu) --
     * supaya surat jalan & riwayat tetap benar sesuai fisik barang yang apoteker lihat,
     * meski pembukuan stok_lokasi-nya sendiri belum sepenuhnya di-split per batch.
     *
     * @return array<int, array{no_batch:string, exp_date:?string, qty:float}> rincian batch yang terambil
     * @throws RuntimeException bila stok tidak cukup dan $bolehMinus = false
     */
    public function kurang(int $idLokasi, string $kdBarang, float $qty, ?string $noBatch = null, bool $bolehMinus = false, array $ctx = []): array
    {
        if ($qty <= 0) {
            return [];
        }

        return DB::transaction(function () use ($idLokasi, $kdBarang, $qty, $noBatch, $bolehMinus, $ctx) {
            $noBatchDiminta = ($noBatch !== null && $noBatch !== '') ? $this->normalBatch($noBatch) : null;

            $query = StokLokasi::where('id_lokasi', $idLokasi)
                ->where('kd_barang', $kdBarang)
                ->where('qty', '>', 0);

            if ($noBatchDiminta !== null) {
                $query->orderByRaw('no_batch <> ?', [$noBatchDiminta])
                    ->orderByRaw('exp_date IS NULL')->orderBy('exp_date')->orderBy('id_stok_lokasi');
            } else {
                $query->orderByRaw('exp_date IS NULL')->orderBy('exp_date')->orderBy('id_stok_lokasi');
            }

            $rows = $query->lockForUpdate()->get();
            $tersedia = (float) $rows->sum('qty');

            if (! $bolehMinus && $tersedia + self::EPS < $qty) {
                $lokasi = Lokasi::find($idLokasi);
                throw new RuntimeException(sprintf(
                    'Stok %s di %s tidak cukup (tersedia %s, diminta %s).',
                    $kdBarang,
                    $lokasi->nm_lokasi ?? 'lokasi',
                    $this->angka($tersedia),
                    $this->angka($qty)
                ));
            }

            // ED asli batch yang dipilih apoteker: dari baris stok_lokasi kalau sudah
            // pernah granular, kalau belum dicari dari ledger `batch` legacy.
            $expDiminta = null;
            if ($noBatchDiminta !== null) {
                $expDiminta = optional($rows->firstWhere('no_batch', $noBatchDiminta))->exp_date;
                if (! $expDiminta) {
                    $expDiminta = optional(
                        Batch::where('kd_barang', $kdBarang)
                            ->where('no_batch', $noBatchDiminta)
                            ->whereNotNull('exp_date')
                            ->orderByDesc('exp_date')
                            ->first()
                    )->exp_date;
                }
                $expDiminta = $expDiminta ? \Illuminate\Support\Carbon::parse($expDiminta)->format('Y-m-d') : null;
            }

            $ctx += ['jenis' => 'penyesuaian'];
            $sisa = $qty;
            $rincian = [];

            foreach ($rows as $row) {
                if ($sisa <= self::EPS) {
                    break;
                }
                $ambil = min($row->qty, $sisa);
                $row->qty = round($row->qty - $ambil, 4);
                $row->save();
                $sisa = round($sisa - $ambil, 4);

                $noBatchDicatat = $noBatchDiminta ?? $row->no_batch;
                $exp = $noBatchDiminta !== null ? $expDiminta : optional($row->exp_date)->format('Y-m-d');

                $rincian[] = ['no_batch' => $noBatchDicatat, 'exp_date' => $exp, 'qty' => $ambil];
                $this->catat($idLokasi, $kdBarang, $noBatchDicatat, $exp, 0, $ambil, $ctx);
            }

            // Stok minus (hanya bila diizinkan) dicatat di baris tanpa batch.
            if ($sisa > self::EPS) {
                $row = StokLokasi::firstOrCreate(
                    ['id_lokasi' => $idLokasi, 'kd_barang' => $kdBarang, 'no_batch' => '-'],
                    ['qty' => 0]
                );
                $row->qty = round($row->qty - $sisa, 4);
                $row->save();
                $rincian[] = ['no_batch' => '-', 'exp_date' => null, 'qty' => $sisa];
                $this->catat($idLokasi, $kdBarang, '-', null, 0, $sisa, $ctx);
            }

            return $rincian;
        });
    }

    /**
     * Pindahkan stok antar lokasi. Bila $noBatch kosong dipakai FEFO (ED paling dekat
     * di lokasi asal); bila diisi, diambil khusus dari batch tsb (dipilih manual apoteker).
     *
     * @return array<int, array{no_batch:string, exp_date:?string, qty:float}>
     */
    public function pindah(int $asal, int $tujuan, string $kdBarang, float $qty, string $ref, string $keterangan = '', ?string $noBatch = null): array
    {
        return DB::transaction(function () use ($asal, $tujuan, $kdBarang, $qty, $ref, $keterangan, $noBatch) {
            $rincian = $this->kurang($asal, $kdBarang, $qty, $noBatch, false, [
                'jenis' => 'distribusi_keluar', 'ref' => $ref, 'keterangan' => $keterangan,
            ]);

            foreach ($rincian as $r) {
                $this->tambah($tujuan, $kdBarang, $r['qty'], $r['no_batch'], $r['exp_date'], [
                    'jenis' => 'distribusi_masuk', 'ref' => $ref, 'keterangan' => $keterangan,
                ]);
            }

            return $rincian;
        });
    }

    public function saldo(int $idLokasi, string $kdBarang): float
    {
        return (float) StokLokasi::where('id_lokasi', $idLokasi)->where('kd_barang', $kdBarang)->sum('qty');
    }

    public function totalSemuaLokasi(string $kdBarang): float
    {
        return (float) StokLokasi::where('kd_barang', $kdBarang)->sum('qty');
    }

    /**
     * Samakan total stok_lokasi dengan barang.stok_barang.
     *  - selisih plus  (stok_barang lebih besar) -> ditambahkan ke lokasi default_masuk
     *    (asal: penerimaan PBF / barang masuk di modul lama)
     *  - selisih minus (stok_lokasi lebih besar) -> dikurangi FEFO dari default_keluar,
     *    sisanya dari default_masuk (asal: penjualan kasir di modul lama)
     *
     * @param  array<int, string>|null  $kdBarang  batasi ke barang tertentu (null = semua)
     * @return array{diperiksa:int, ditambah:int, dikurangi:int}
     */
    public function sinkronDefault(?array $kdBarang = null): array
    {
        $masuk = Lokasi::defaultMasuk();
        $keluar = Lokasi::defaultKeluar() ?? $masuk;

        if (! $masuk) {
            throw new RuntimeException('Belum ada lokasi yang ditandai "default barang masuk".');
        }

        $filter = '';
        $bindings = [];
        if ($kdBarang !== null) {
            $kdBarang = array_values(array_unique(array_map('strval', $kdBarang)));
            if (! $kdBarang) {
                return ['diperiksa' => 0, 'ditambah' => 0, 'dikurangi' => 0];
            }
            $filter = ' AND CAST(b.kd_barang AS CHAR) IN (' . implode(',', array_fill(0, count($kdBarang), '?')) . ')';
            $bindings = $kdBarang;
        }

        $selisih = DB::select("
            SELECT CAST(b.kd_barang AS CHAR) AS kd_barang,
                   b.stok_barang - COALESCE(s.total, 0) AS selisih
            FROM barang b
            LEFT JOIN (
                SELECT kd_barang, SUM(qty) AS total FROM stok_lokasi GROUP BY kd_barang
            ) s ON s.kd_barang = CAST(b.kd_barang AS CHAR)
            WHERE ABS(b.stok_barang - COALESCE(s.total, 0)) > 0.0001{$filter}
        ", $bindings);

        $hasil = ['diperiksa' => count($selisih), 'ditambah' => 0, 'dikurangi' => 0];

        foreach ($selisih as $row) {
            $diff = (float) $row->selisih;

            if ($diff > 0) {
                $this->tambah($masuk->id_lokasi, $row->kd_barang, $diff, null, null, [
                    'jenis' => 'sinkron', 'keterangan' => 'Barang masuk dari modul pembelian',
                ]);
                $hasil['ditambah']++;
                continue;
            }

            $ctx = ['jenis' => 'sinkron', 'keterangan' => 'Barang keluar dari modul penjualan/koreksi'];
            $perlu = abs($diff);
            foreach (array_unique([$keluar->id_lokasi, $masuk->id_lokasi]) as $idLokasi) {
                $ada = $this->saldo($idLokasi, $row->kd_barang);
                $ambil = min(max($ada, 0), $perlu);
                if ($ambil > self::EPS) {
                    $this->kurang($idLokasi, $row->kd_barang, $ambil, null, false, $ctx);
                    $perlu = round($perlu - $ambil, 4);
                }
                if ($perlu <= self::EPS) {
                    break;
                }
            }
            if ($perlu > self::EPS) {
                $this->kurang($keluar->id_lokasi, $row->kd_barang, $perlu, null, true, $ctx);
            }
            $hasil['dikurangi']++;
        }

        return $hasil;
    }

    private function catat(int $idLokasi, string $kdBarang, string $noBatch, $expDate, float $masuk, float $keluar, array $ctx): void
    {
        DB::table('mutasi_stok_lokasi')->insert([
            'tgl' => now(),
            'id_lokasi' => $idLokasi,
            'kd_barang' => $kdBarang,
            'no_batch' => $noBatch,
            'exp_date' => $expDate instanceof \DateTimeInterface ? $expDate->format('Y-m-d') : ($expDate ?: null),
            'qty_masuk' => $masuk,
            'qty_keluar' => $keluar,
            'jenis' => $ctx['jenis'] ?? 'penyesuaian',
            'ref' => $ctx['ref'] ?? null,
            'id_admin' => $ctx['id_admin'] ?? Auth::guard('admin')->id(),
            'keterangan' => isset($ctx['keterangan']) ? mb_substr($ctx['keterangan'], 0, 255) : null,
        ]);
    }

    private function normalBatch(?string $noBatch): string
    {
        $noBatch = trim((string) $noBatch);

        return $noBatch === '' ? '-' : $noBatch;
    }

    private function angka(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
    }
}
