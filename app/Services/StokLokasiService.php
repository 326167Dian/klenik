<?php

namespace App\Services;

use App\Models\Lokasi;
use App\Models\StokLokasi;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Satu-satunya pintu untuk mengubah saldo stok_lokasi.
 * Modul lain (penerimaan, distribusi, kasir, resep, retur) WAJIB lewat sini
 * supaya aturan FEFO & pembulatan konsisten.
 *
 * Catatan: service ini TIDAK mengubah barang.stok_barang (total). Modul lama
 * masih mengurus kolom itu sendiri; selisihnya dirapikan lewat sinkronDefault().
 */
class StokLokasiService
{
    private const EPS = 0.0001;

    /** Tambah stok ke satu lokasi (per batch). */
    public function tambah(int $idLokasi, string $kdBarang, float $qty, ?string $noBatch = null, $expDate = null): void
    {
        if ($qty <= 0) {
            return;
        }

        $noBatch = $this->normalBatch($noBatch);

        DB::transaction(function () use ($idLokasi, $kdBarang, $qty, $noBatch, $expDate) {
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
                StokLokasi::create([
                    'id_lokasi' => $idLokasi,
                    'kd_barang' => $kdBarang,
                    'no_batch' => $noBatch,
                    'exp_date' => $expDate ?: null,
                    'qty' => $qty,
                ]);
            }
        });
    }

    /**
     * Kurangi stok dari satu lokasi. Bila $noBatch kosong dipakai FEFO
     * (expired paling dekat keluar duluan, baris tanpa ED paling akhir).
     *
     * @return array<int, array{no_batch:string, exp_date:?string, qty:float}> rincian batch yang terambil
     * @throws RuntimeException bila stok tidak cukup dan $bolehMinus = false
     */
    public function kurang(int $idLokasi, string $kdBarang, float $qty, ?string $noBatch = null, bool $bolehMinus = false): array
    {
        if ($qty <= 0) {
            return [];
        }

        return DB::transaction(function () use ($idLokasi, $kdBarang, $qty, $noBatch, $bolehMinus) {
            $query = StokLokasi::where('id_lokasi', $idLokasi)
                ->where('kd_barang', $kdBarang)
                ->where('qty', '>', 0);

            if ($noBatch !== null && $noBatch !== '') {
                $query->where('no_batch', $this->normalBatch($noBatch));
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
                $rincian[] = [
                    'no_batch' => $row->no_batch,
                    'exp_date' => optional($row->exp_date)->format('Y-m-d'),
                    'qty' => $ambil,
                ];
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
     *  - selisih minus (stok_lokasi lebih besar) -> dikurangi FEFO dari default_keluar,
     *    sisanya dari default_masuk
     * Dipakai selama modul lama (penerimaan & kasir) belum menulis langsung ke stok_lokasi.
     *
     * @return array{diperiksa:int, ditambah:int, dikurangi:int}
     */
    public function sinkronDefault(): array
    {
        $masuk = Lokasi::defaultMasuk();
        $keluar = Lokasi::defaultKeluar() ?? $masuk;

        if (! $masuk) {
            throw new RuntimeException('Belum ada lokasi yang ditandai "default barang masuk".');
        }

        $selisih = DB::select("
            SELECT CAST(b.kd_barang AS CHAR) AS kd_barang,
                   b.stok_barang - COALESCE(s.total, 0) AS selisih
            FROM barang b
            LEFT JOIN (
                SELECT kd_barang, SUM(qty) AS total FROM stok_lokasi GROUP BY kd_barang
            ) s ON s.kd_barang = CAST(b.kd_barang AS CHAR)
            WHERE ABS(b.stok_barang - COALESCE(s.total, 0)) > 0.0001
        ");

        $hasil = ['diperiksa' => count($selisih), 'ditambah' => 0, 'dikurangi' => 0];

        foreach ($selisih as $row) {
            $diff = (float) $row->selisih;

            if ($diff > 0) {
                $this->tambah($masuk->id_lokasi, $row->kd_barang, $diff);
                $hasil['ditambah']++;
                continue;
            }

            $perlu = abs($diff);
            foreach (array_unique([$keluar->id_lokasi, $masuk->id_lokasi]) as $idLokasi) {
                $ada = $this->saldo($idLokasi, $row->kd_barang);
                $ambil = min(max($ada, 0), $perlu);
                if ($ambil > 0) {
                    $this->kurang($idLokasi, $row->kd_barang, $ambil);
                    $perlu -= $ambil;
                }
                if ($perlu <= self::EPS) {
                    break;
                }
            }
            if ($perlu > self::EPS) {
                $this->kurang($keluar->id_lokasi, $row->kd_barang, $perlu, null, true);
            }
            $hasil['dikurangi']++;
        }

        return $hasil;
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
