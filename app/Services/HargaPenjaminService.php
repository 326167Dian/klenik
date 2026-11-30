<?php

namespace App\Services;

use App\Models\Penjamin;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung harga jual obat per penjamin.
 *
 *   1. Harga khusus per barang (harga_penjamin)           -> sumber "khusus"
 *   2. dasar x (1 + margin%) lalu dibulatkan ke atas       -> sumber "margin jenis" / "margin default"
 *      dasar: harga_jual (hrgjual_barang) | hpp (hrgsat_barang) | hna
 *
 * Hasil juga memecah tagihan: bagian penjamin (ditanggung_persen) dan bagian pasien.
 */
class HargaPenjaminService
{
    /** @var array<int, array<string, float>> cache margin per penjamin */
    private array $marginCache = [];

    /** @var array<int, array<string, float>> cache harga khusus per penjamin */
    private array $khususCache = [];

    /**
     * @return array{harga: float, sumber: string, dasar: float, margin: float|null, ditanggung: float, dibayar_pasien: float}
     */
    public function harga(Product $barang, Penjamin $penjamin): array
    {
        $kd = (string) $barang->kd_barang;
        $khusus = $this->hargaKhusus($penjamin)[$kd] ?? null;
        $dasar = $this->nilaiDasar($barang, $penjamin->dasar_harga);

        if ($khusus !== null) {
            return $this->hasil($penjamin, $khusus, 'khusus', $dasar, null);
        }

        $marginJenis = $this->marginJenis($penjamin)[(string) $barang->jenisobat] ?? null;
        $margin = $marginJenis ?? (float) $penjamin->margin_persen;
        $harga = $this->bulatkan($dasar * (1 + $margin / 100), (int) $penjamin->pembulatan);

        return $this->hasil($penjamin, $harga, $marginJenis !== null ? 'margin jenis' : 'margin default', $dasar, $margin);
    }

    public function nilaiDasar(Product $barang, string $dasar): float
    {
        return (float) match ($dasar) {
            'hpp' => $barang->hrgsat_barang,
            'hna' => $barang->hna,
            default => $barang->hrgjual_barang,
        };
    }

    public function bulatkan(float $nilai, int $kelipatan): float
    {
        if ($kelipatan <= 1) {
            return round($nilai, 2);
        }

        return (float) (ceil(round($nilai, 4) / $kelipatan) * $kelipatan);
    }

    private function hasil(Penjamin $p, float $harga, string $sumber, float $dasar, ?float $margin): array
    {
        $ditanggung = round($harga * ((float) $p->ditanggung_persen) / 100, 2);

        return [
            'harga' => $harga,
            'sumber' => $sumber,
            'dasar' => $dasar,
            'margin' => $margin,
            'ditanggung' => $ditanggung,
            'dibayar_pasien' => round($harga - $ditanggung, 2),
        ];
    }

    private function marginJenis(Penjamin $p): array
    {
        return $this->marginCache[$p->id_penjamin] ??= DB::table('margin_penjamin')
            ->where('id_penjamin', $p->id_penjamin)
            ->pluck('margin_persen', 'jenisobat')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    private function hargaKhusus(Penjamin $p): array
    {
        return $this->khususCache[$p->id_penjamin] ??= DB::table('harga_penjamin')
            ->where('id_penjamin', $p->id_penjamin)
            ->pluck('harga', 'kd_barang')
            ->map(fn ($v) => (float) $v)
            ->all();
    }
}
