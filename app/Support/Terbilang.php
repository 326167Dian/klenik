<?php

namespace App\Support;

/** Angka ke huruf dalam bahasa Indonesia: 82000 -> "Delapan Puluh Dua Ribu". */
class Terbilang
{
    private const HURUF = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

    public static function buat(float $nilai): string
    {
        $n = (int) round(abs($nilai));
        if ($n === 0) {
            return 'Nol';
        }

        return ($nilai < 0 ? 'Minus ' : '') . trim(preg_replace('/\s+/', ' ', self::teks($n)));
    }

    private static function teks(int $n): string
    {
        return match (true) {
            $n < 12 => self::HURUF[$n],
            $n < 20 => self::HURUF[$n - 10] . ' Belas',
            $n < 100 => self::teks(intdiv($n, 10)) . ' Puluh ' . self::teks($n % 10),
            $n < 200 => 'Seratus ' . self::teks($n - 100),
            $n < 1000 => self::teks(intdiv($n, 100)) . ' Ratus ' . self::teks($n % 100),
            $n < 2000 => 'Seribu ' . self::teks($n - 1000),
            $n < 1000000 => self::teks(intdiv($n, 1000)) . ' Ribu ' . self::teks($n % 1000),
            $n < 1000000000 => self::teks(intdiv($n, 1000000)) . ' Juta ' . self::teks($n % 1000000),
            default => self::teks(intdiv($n, 1000000000)) . ' Miliar ' . self::teks($n % 1000000000),
        };
    }
}
