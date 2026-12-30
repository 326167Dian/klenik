<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Product;
use App\Models\Resep;
use App\Models\ResepDetailBatch;
use App\Models\WaktuKerja;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Penyiapan obat resep klinik: stok keluar FEFO dari depo + nota penjualan RSP- "belum dibayar", dan pembatalannya.
 * Dipakai Farmasi (alur biasa) dan Kasir Klinik (mode penyalinan).
 */
class PenyiapanResepService
{
    public function __construct(private StokLokasiService $stok)
    {
    }

    /**
     * @param  array<int, mixed>  $qtySiap  per id_resep_detail
     * @param  array<int, string|null>  $catatan  per id_resep_detail
     * @throws RuntimeException bila stok kurang / resep sudah diproses
     */
    public function siapkan(Resep $resep, array $qtySiap, array $catatan, Admin $admin, string $statusAwal = 'ditelaah'): void
    {
        $resep->load(['detail', 'kunjungan', 'pasien']);
        $this->sinkronDiam($resep->detail->pluck('kd_barang')->unique()->all());

        DB::transaction(function () use ($resep, $qtySiap, $catatan, $admin, $statusAwal) {
            $fresh = Resep::whereKey($resep->id_resep)->lockForUpdate()->first();
            if ($fresh->status !== $statusAwal) {
                throw new RuntimeException('Resep sudah diproses pengguna lain.');
            }

            $ctx = ['jenis' => 'resep', 'ref' => $resep->no_resep, 'keterangan' => 'Resep ' . $resep->pasien->nm_pasien];
            $total = 0;
            $barang = Product::whereIn('kd_barang', $resep->detail->pluck('kd_barang'))->get()->keyBy(fn ($b) => (string) $b->kd_barang);

            foreach ($resep->detail as $d) {
                $qty = (float) ($qtySiap[$d->id_resep_detail] ?? $d->qty);
                $d->update(['qty_siap' => $qty, 'catatan' => $catatan[$d->id_resep_detail] ?? null,
                    'subtotal' => round($qty * $d->harga, 2)]);
                if ($qty <= 0) {
                    continue;
                }
                $b = $barang[$d->kd_barang] ?? null;
                if (! $b) {
                    throw new RuntimeException("Barang {$d->nm_barang} tidak ditemukan di master.");
                }

                $rincian = $this->stok->kurang($resep->id_lokasi_depo, $d->kd_barang, $qty, null, false, $ctx);
                Product::where('id_barang', $b->id_barang)->decrement('stok_barang', $qty);

                foreach ($rincian as $r) {
                    ResepDetailBatch::create(['id_resep_detail' => $d->id_resep_detail, 'no_batch' => $r['no_batch'],
                        'exp_date' => $r['exp_date'], 'qty' => $r['qty']]);
                    $sub = round($r['qty'] * $d->harga, 2);
                    $total += $sub;
                    $this->catatLegacyDetail($resep->no_resep, $b, $d, $r, $sub, $admin);
                }
            }

            $this->catatLegacyHeader($resep, $total, $admin);
            $fresh->update(['status' => 'disiapkan', 'id_admin_siap' => $admin->id_admin, 'waktu_siap' => now(), 'total' => $total]);
        });
    }

    /** Stok kembali ke batch yang sama, nota penjualan dihapus, resep kembali berstatus "ditelaah". */
    public function batalSiap(Resep $resep): void
    {
        $resep->load('detail.batch');
        DB::transaction(function () use ($resep) {
            $ctx = ['jenis' => 'resep_batal', 'ref' => $resep->no_resep, 'keterangan' => 'Batal penyiapan resep'];
            foreach ($resep->detail as $d) {
                foreach ($d->batch as $bt) {
                    $this->stok->tambah($resep->id_lokasi_depo, $d->kd_barang, $bt->qty, $bt->no_batch, optional($bt->exp_date)->format('Y-m-d'), $ctx);
                    Product::where('kd_barang', $d->kd_barang)->increment('stok_barang', $bt->qty);
                }
                $d->batch()->delete();
                $d->update(['qty_siap' => null]);
            }
            DB::table('trkasir_detail')->where('kd_trkasir', $resep->no_resep)->delete();
            DB::table('trkasir')->where('kd_trkasir', $resep->no_resep)->delete();
            DB::table('batch')->where('kd_transaksi', $resep->no_resep)->delete();
            $resep->update(['status' => $resep->perluTelaahSusulan() ? 'dikirim' : 'ditelaah',
                'id_admin_siap' => null, 'waktu_siap' => null, 'total' => 0]);
        });
    }

    private function catatLegacyDetail(string $kode, Product $b, $d, array $r, float $sub, $admin): void
    {
        DB::table('trkasir_detail')->insert([
            'kd_trkasir' => $kode,
            'id_barang' => $b->id_barang,
            'kd_barang' => (string) $b->kd_barang,
            'nmbrg_dtrkasir' => $b->nm_barang,
            'qty_dtrkasir' => $r['qty'],
            'sat_dtrkasir' => $b->sat_barang ?? '',
            'hrgjual_dtrkasir' => $d->harga,
            'disc' => 0,
            'modal' => $b->hrgsat_barang,
            'profit' => round($sub - $r['qty'] * (float) $b->hrgsat_barang, 2),
            'hrgttl_dtrkasir' => $sub,
            'no_batch' => $r['no_batch'] === '-' ? null : mb_substr($r['no_batch'], 0, 20),
            'exp_date' => $r['exp_date'],
            'tipe' => 1,
            'komisi' => 0,
            'idadmin' => $admin->id_admin,
            'tipetx' => 1,
            'resep' => 'YA',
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

    /** Nota penjualan resep "belum dibayar" (sisa_bayar = total); dilunasi kasir klinik (tahap 4). */
    private function catatLegacyHeader(Resep $resep, float $total, $admin): void
    {
        $shift = WaktuKerja::where('tanggal', now()->toDateString())->where('status', 'ON')->value('shift');
        $p = $resep->pasien;

        DB::table('trkasir')->insert([
            'kd_trkasir' => $resep->no_resep,
            'id_user' => $admin->id_admin,
            'petugas' => $admin->nama_lengkap,
            'shift' => (int) ($shift ?? 0),
            'tgl_trkasir' => now()->toDateString(),
            'id_pelanggan' => (int) ($p->id_pelanggan ?? 0),
            'nm_pelanggan' => mb_substr($p->nm_pasien, 0, 100),
            'tlp_pelanggan' => mb_substr($p->tlp ?? '', 0, 50),
            'alamat_pelanggan' => $p->alamat ?? '',
            'kodetx' => '',
            'ttl_trkasir' => $total,
            'dp_bayar' => 0,
            'diskon1' => 0,
            'diskon2' => 0,
            'sisa_bayar' => $total,
            'ket_trkasir' => 'RESEP KLINIK ' . $resep->no_resep . ' - BELUM DIBAYAR',
            'id_carabayar' => (int) (DB::table('carabayar')->where('nm_carabayar', 'BELUM DIBAYAR')->value('id_carabayar') ?: 1),
            'jenistx' => 2, // harga "resep"
            'tipetx' => 1,
            'waktu_trx' => now(),
            'poin_awal' => 0,
            'tambahan_poin' => 0,
            'redeem_poin' => 0,
        ]);
    }

    public function sinkronDiam(array $kdBarang): void
    {
        try {
            $this->stok->sinkronDefault($kdBarang);
        } catch (RuntimeException $e) {
            // abaikan
        }
    }
}
