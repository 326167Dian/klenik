<?php

namespace App\Support;

/** Pencocokan sederhana riwayat alergi pasien dengan nama / zat aktif obat. */
class Alergi
{
    /** "Amoksisilin, sulfa; seafood" -> ['amoksisilin', 'sulfa', 'seafood'] */
    public static function token(?string $alergi): array
    {
        if (! $alergi) {
            return [];
        }

        return collect(preg_split('/[,;\/]|\bdan\b/i', mb_strtolower($alergi)))
            ->map(fn ($t) => trim($t))
            ->filter(fn ($t) => mb_strlen($t) >= 3 && ! in_array($t, ['obat', 'tidak ada', 'tidak', '-'], true))
            ->values()->all();
    }

    public static function cocok(array $token, string $teks): ?string
    {
        $teks = mb_strtolower($teks);
        foreach ($token as $t) {
            if (str_contains($teks, $t)) {
                return $t;
            }
        }

        return null;
    }
}
