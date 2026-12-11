<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\CompanySetting;
use App\Models\Dokter;
use App\Models\Fitur;
use App\Models\PageVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Halaman depan website klinik ("/") — profil Klinik BTN Medical Center (Klinik Pratama Rawat Inap).
 * Data dokter & jadwal diambil dari menu Dokter di aplikasi; teks lain dari config/klinik.php.
 */
class KlinikHomeController extends Controller
{
    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function index(Request $request)
    {
        $cfg = config('klinik');
        $company = rescue(fn () => CompanySetting::first(), null, false);

        // Branch BTN: identitas klinik diambil dari config/klinik.php (bukan dari
        // Company Setting database, yang masih berisi data klinik asal).
        $klinik = [
            'nama' => $cfg['nama'],
            'alamat' => $cfg['alamat'],
            'maps_query' => $cfg['maps_query'],
            'telepon' => $cfg['telepon_tampil'],
            'wa_klinik' => $cfg['wa_klinik'],
            'email' => $company?->email,
        ];

        $dokter = $this->dokter();
        $artikel = rescue(fn () => Article::where('status', 'published')->latest()->take(3)->get(), collect(), false);
        $ecommerceAktif = rescue(fn () => Fitur::isEcommerceAktif(), false, false);

        rescue(fn () => PageVisit::create([
            'page' => 'klinik-home',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]), null, false);

        seo()->title($cfg['nama'].' — Klinik Pratama Rawat Inap, IGD 24 Jam Subah Batang')
            ->description('Klinik BTN Medical Center, Klinik Pratama Rawat Inap di Kemiri Timur, Subah, Batang: IGD 24 jam, rawat inap, poli umum, poli gigi, kebidanan & persalinan, spesialis kandungan, penyakit dalam & anak, laboratorium, khitan, farmasi, ambulans.')
            ->canonical(url('/'))
            ->image(asset('images/klinik/btn-tampak-depan.jpg'))
            ->addSchema($this->schema($klinik));

        return view('frontend.klinik.home', compact('cfg', 'klinik', 'dokter', 'artikel', 'ecommerceAktif'));
    }

    /** Dokter aktif + jadwal praktik dari aplikasi; jatuh ke config bila belum ada data. */
    private function dokter(): Collection
    {
        $rows = rescue(fn () => Dokter::aktif()->with(['poli', 'jadwal'])->orderBy('nm_dokter')->get(), collect(), false);

        if ($rows->isEmpty()) {
            return collect(config('klinik.dokter_cadangan'))->map(fn ($d) => $d + ['jadwal' => []]);
        }

        return $rows->map(fn ($d) => [
            'nama' => $d->nm_dokter,
            'peran' => $d->spesialisasi ?: ($d->poli?->nm_poli ?? 'Dokter'),
            'jadwal' => $d->jadwal->map(fn ($j) => (self::HARI[$j->hari] ?? $j->hari).' '.substr($j->jam_mulai, 0, 5).'–'.substr($j->jam_selesai, 0, 5))->all(),
        ]);
    }

    /** 0812-9879 8260 / +62 812... -> 6281298798260 (null bila bukan nomor HP). */
    public static function nomorWa(?string $telepon): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $telepon);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return preg_match('/^628\d{7,11}$/', $digits) ? $digits : null;
    }

    /** 6281289277647 -> 0812 8927 7647 */
    public static function formatTelepon(string $wa): string
    {
        $local = '0'.substr($wa, 2);

        return trim(implode(' ', str_split($local, 4)));
    }

    private function schema(array $klinik): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'MedicalClinic',
            'name' => $klinik['nama'],
            'url' => url('/'),
            'image' => asset('images/klinik/btn-tampak-depan.jpg'),
            'telephone' => $klinik['telepon'],
            'medicalSpecialty' => ['PrimaryCare', 'Emergency', 'Dentistry', 'Obstetric', 'InternalMedicine'],
            'openingHours' => 'Mo-Su 00:00-23:59',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $klinik['alamat'],
                'addressRegion' => 'Jawa Tengah',
                'addressCountry' => 'ID',
            ],
        ]);
    }
}
