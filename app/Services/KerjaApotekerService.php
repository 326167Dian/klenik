<?php

namespace App\Services;

use App\Models\Lokasi;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Data halaman Kerja Apoteker: usulan pengadaan, isi ulang depo, obat resep yang tidak terlayani, dan kedaluwarsa.
 * Hanya membaca. Dihitung langsung (tidak memakai/menimpa cache barang.t30/q30 milik Stok Kritis & Nilai Stok).
 *
 *  kebutuhan/hari = (terjual [termasuk resep klinik] + BHP + resep tak terlayani) / hari data
 *  stok layak     = stok - stok yang sudah kedaluwarsa
 *  saran pesan    = maks(kebutuhan x hari target, stok buffer) - stok layak - sedang dipesan - di draf
 */
class KerjaApotekerService
{
    public const HARI = 30;

    private ?Collection $dasar = null;

    /** Jumlah hari data pemakaian (7-30); klinik yang baru mulai tidak dibagi 30 hari penuh. */
    public function hariData(): int
    {
        $awal = DB::table('trkasir')->where('tgl_trkasir', '>=', now()->subDays(self::HARI - 1)->toDateString())->min('tgl_trkasir');

        return $awal ? (int) min(self::HARI, max(7, Carbon::parse($awal)->startOfDay()->diffInDays(now()->startOfDay()) + 1)) : self::HARI;
    }

    /** Semua barang yang punya kebutuhan, stok, atau stok buffer, beserta angka dasarnya. */
    public function dasar(): Collection
    {
        if ($this->dasar) {
            return $this->dasar;
        }

        $dari = now()->subDays(self::HARI - 1)->toDateString();
        $hari = $this->hariData();
        $peta = fn ($q) => $q->pluck('n', 'kd_barang')->map(fn ($n) => (float) $n);

        $terjual = $peta(DB::table('trkasir_detail as d')->join('trkasir as t', 't.kd_trkasir', '=', 'd.kd_trkasir')
            ->whereBetween('t.tgl_trkasir', [$dari, now()->toDateString()])->groupBy('d.kd_barang')->selectRaw('d.kd_barang, SUM(d.qty_dtrkasir) AS n'));
        $bhp = $peta(DB::table('pemakaian_bhp_detail as d')->join('pemakaian_bhp as p', 'p.id_pemakaian_bhp', '=', 'd.id_pemakaian_bhp')
            ->where('p.status', 'selesai')->where('p.tgl_pemakaian', '>=', $dari . ' 00:00:00')->groupBy('d.kd_barang')->selectRaw('d.kd_barang, SUM(d.qty) AS n'));
        $takTerlayani = $this->takTersedia()->pluck('kurang', 'kd_barang');

        // Pesanan yang belum diterima (ordersdetail.masuk = '1'); pesanan > 30 hari dianggap tidak akan datang.
        $dipesan = $peta(DB::table('ordersdetail as d')->join('orders as o', 'o.kd_trbmasuk', '=', 'd.kd_trbmasuk')
            ->where('d.masuk', '1')->where('o.tgl_trbmasuk', '>=', $dari)->groupBy('d.kd_barang')->selectRaw('d.kd_barang, SUM(d.qty_dtrbmasuk) AS n'));
        $draf = $peta(DB::table('ordersdetail')->whereIn('kd_trbmasuk', DB::table('kdbm')->where('id_resto', 'pesan')->where('stt_kdbm', 'ON')->pluck('kd_trbmasuk'))
            ->groupBy('kd_barang')->selectRaw('kd_barang, SUM(qty_dtrbmasuk) AS n'));

        $lokasi = Lokasi::pluck('jenis', 'id_lokasi');
        $perLokasi = DB::table('stok_lokasi')->groupBy('kd_barang', 'id_lokasi')->selectRaw('kd_barang, id_lokasi, SUM(qty) AS n')->get()->groupBy('kd_barang');
        $masukKeDepo = Lokasi::defaultMasuk()?->jenis === 'depo';
        $kedaluwarsa = $this->batch(null, now()->subDay()->toDateString())->groupBy('kd_barang')->map(fn ($g) => $g->sum('sisa'));

        return $this->dasar = Product::orderBy('nm_barang')
            ->get(['id_barang', 'kd_barang', 'nm_barang', 'jenisobat', 'sat_barang', 'sat_grosir', 'konversi', 'stok_barang', 'stok_buffer'])
            ->map(function ($b) use ($terjual, $bhp, $takTerlayani, $dipesan, $draf, $lokasi, $perLokasi, $masukKeDepo, $kedaluwarsa, $hari) {
                $kd = (string) $b->kd_barang;
                $stok = (float) $b->stok_barang;
                $jumlah = fn (string $jenis) => (float) ($perLokasi[$kd] ?? collect())->filter(fn ($r) => ($lokasi[$r->id_lokasi] ?? '') === $jenis)->sum('n');
                $depo = $jumlah('depo');
                // Selisih yang belum disinkronkan milik lokasi "default barang masuk" (lihat StokLokasiService::sinkronDefault)
                if ($masukKeDepo) {
                    $depo = $stok - $jumlah('gudang') - $jumlah('ruangan');
                }
                $butuh = ($terjual[$kd] ?? 0) + ($bhp[$kd] ?? 0) + ($takTerlayani[$kd] ?? 0);
                $ed = min(max($stok, 0), $kedaluwarsa[$kd] ?? 0);

                return (object) [
                    'id_barang' => $b->id_barang, 'kd_barang' => $kd, 'nm_barang' => $b->nm_barang, 'jenisobat' => $b->jenisobat,
                    'satuan' => $b->sat_barang, 'sat_grosir' => $b->sat_grosir, 'konversi' => max(0, (int) $b->konversi),
                    'stok' => $stok, 'buffer' => max(0, (float) $b->stok_buffer), 'kedaluwarsa' => $ed, 'layak' => max(0, $stok - $ed),
                    'depo' => $depo, 'gudang' => max(0, $stok - $depo - $jumlah('ruangan')),
                    'butuh' => $butuh, 'per_hari' => $butuh / $hari, 'tak_terlayani' => $takTerlayani[$kd] ?? 0,
                    'dipesan' => $dipesan[$kd] ?? 0, 'draf' => $draf[$kd] ?? 0,
                ];
            })
            ->filter(fn ($r) => $r->butuh > 0 || $r->stok > 0 || $r->buffer > 0)->values();
    }

    /** Barang yang kosong atau diperkirakan habis dalam $batas hari, dengan saran jumlah pesan untuk $target hari. */
    public function pengadaan(int $batas, int $target): Collection
    {
        return $this->dasar()
            ->filter(fn ($r) => ($r->butuh > 0 || $r->buffer > 0) && $r->layak <= max($r->buffer, $r->per_hari * $batas))
            ->map(function ($r) use ($target) {
                $r = clone $r;
                $r->kosong = $r->layak <= 0;
                $r->sisa_hari = $r->per_hari > 0 ? floor($r->layak / $r->per_hari) : null;
                $saran = max($r->per_hari * $target, $r->buffer) - $r->layak - $r->dipesan - $r->draf;
                $isi = max(1, $r->konversi);
                $r->saran = $saran > 0.0001 ? ceil(round($saran / $isi, 4)) * $isi : 0;

                return $r;
            })
            ->sortBy([['kosong', 'desc'], ['tak_terlayani', 'desc'], ['sisa_hari', 'asc'], ['nm_barang', 'asc']])->values();
    }

    /** Stok depo menipis padahal gudang masih punya: cukup distribusi, tidak perlu membeli. */
    public function isiDepo(int $batas): Collection
    {
        return $this->dasar()->filter(fn ($r) => $r->butuh > 0 && $r->gudang > 0 && $r->depo <= $r->per_hari * $batas)
            ->sortBy([['depo', 'asc'], ['butuh', 'desc']])->values();
    }

    /** Obat di resep 30 hari terakhir yang tidak / kurang diberikan. */
    public function takTersedia(): Collection
    {
        return DB::table('resep_detail as d')->join('resep as r', 'r.id_resep', '=', 'd.id_resep')
            ->whereIn('r.status', ['disiapkan', 'diserahkan'])->where('r.tgl_resep', '>=', now()->subDays(self::HARI - 1)->startOfDay())
            ->whereNotNull('d.qty_siap')->whereRaw('d.qty_siap < d.qty - 0.0001')
            ->groupBy('d.kd_barang')
            ->selectRaw('d.kd_barang, MAX(d.nm_barang) AS nm_barang, MAX(d.satuan) AS satuan, COUNT(DISTINCT d.id_resep) AS resep,
                SUM(d.qty - d.qty_siap) AS kurang, MAX(r.tgl_resep) AS terakhir')
            ->orderByDesc('resep')->orderByDesc('kurang')->get()
            ->each(fn ($r) => $r->kurang = (float) $r->kurang);
    }

    /**
     * Sisa per batch dari buku `batch` (sumber yang sama dengan Laporan Dekat Expired); tanggal rusak (bulan/hari 0) dilewati.
     */
    public function batch(?string $dari, string $sampai): Collection
    {
        $sisa = "SUM(CASE WHEN b.status = 'masuk' THEN b.qty ELSE -b.qty END)";

        return DB::table('batch as b')
            ->whereRaw("b.kd_barang REGEXP '^[0-9]+$'")->whereRaw('MONTH(b.exp_date) != 0 AND DAY(b.exp_date) != 0')
            ->when($dari, fn ($q) => $q->where('b.exp_date', '>=', $dari))->where('b.exp_date', '<=', $sampai)
            ->groupBy('b.kd_barang', 'b.no_batch', 'b.exp_date')->havingRaw("$sisa > 0")
            ->selectRaw("b.kd_barang, b.no_batch, b.exp_date, $sisa AS sisa")->orderBy('b.exp_date')->get()
            ->each(fn ($r) => $r->sisa = (float) $r->sisa);
    }

    /** Batch yang sudah / akan kedaluwarsa dalam $bulan bulan dan barangnya masih ada stok. */
    public function kedaluwarsa(int $bulan): Collection
    {
        $barang = $this->dasar()->keyBy('kd_barang');

        return $this->batch(null, now()->addMonths($bulan)->toDateString())
            ->filter(fn ($r) => ($barang[$r->kd_barang]->stok ?? 0) > 0)
            ->map(function ($r) use ($barang) {
                $b = $barang[$r->kd_barang];
                $r->nm_barang = $b->nm_barang;
                $r->satuan = $b->satuan;
                $r->stok = $b->stok;
                $r->sisa = min($r->sisa, $b->stok);
                $r->hari = (int) now()->startOfDay()->diffInDays(Carbon::parse($r->exp_date), false);
                // Perkiraan sisa saat kedaluwarsa bila pemakaian tetap
                $r->tak_terpakai = $r->hari < 0 ? $r->sisa : max(0, floor($r->sisa - $b->per_hari * $r->hari));

                return $r;
            })->values();
    }
}
