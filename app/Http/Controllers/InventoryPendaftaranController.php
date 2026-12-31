<?php

namespace App\Http\Controllers;

use App\Models\Dokter;
use App\Models\Fitur;
use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Models\Penjamin;
use App\Models\Poli;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Klinik > Pendaftaran (flag: pendaftaran) & Antrean Poli (flag: antrean).
 */
class InventoryPendaftaranController extends Controller
{
    // ===================== PENDAFTARAN =====================

    public function create(Request $request)
    {
        $pasien = $request->query('pasien') ? Pasien::with('penjamin')->find($request->query('pasien')) : null;

        return view('inventory.klinik.pendaftaran.create', [
            'judul' => 'Inventory',
            'pasien' => $pasien,
            'poli' => Poli::aktif()->orderBy('kd_poli')->get(),
            'penjamin' => Penjamin::aktif()->orderBy('id_penjamin')->get(),
            'hariIni' => Kunjungan::with(['pasien', 'poli', 'dokter'])
                ->where('tgl_kunjungan', now()->toDateString())
                ->orderByDesc('id_kunjungan')->limit(10)->get(),
        ]);
    }

    /** Dokter yang praktik di poli pada tanggal tsb + sisa kuota (JSON). */
    public function dokterPoli(Request $request)
    {
        $idPoli = (int) $request->query('poli');
        $tgl = $request->query('tgl', now()->toDateString());
        $hari = (int) date('N', strtotime($tgl));

        $dokter = Dokter::praktikHari($idPoli, $hari);
        $terdaftar = DB::table('kunjungan')->where('tgl_kunjungan', $tgl)->where('id_poli', $idPoli)
            ->where('status', '!=', 'batal')->groupBy('id_dokter')->selectRaw('id_dokter, COUNT(*) AS jml')->pluck('jml', 'id_dokter');

        return response()->json($dokter->map(function ($d) use ($terdaftar) {
            $j = $d->jadwal->first();
            $kuota = (int) ($j->kuota ?? 0);
            $isi = (int) ($terdaftar[$d->id_dokter] ?? 0);

            return [
                'id_dokter' => $d->id_dokter,
                'nm_dokter' => $d->nm_dokter,
                'jam' => $j ? substr($j->jam_mulai, 0, 5) . '–' . substr($j->jam_selesai, 0, 5) : null,
                'kuota' => $kuota,
                'terdaftar' => $isi,
                'penuh' => $kuota > 0 && $isi >= $kuota,
            ];
        })->values());
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'id_pasien' => 'required|exists:pasien,id_pasien',
            'tgl_kunjungan' => 'required|date|after_or_equal:today',
            'id_poli' => 'required|exists:poli,id_poli',
            'id_dokter' => 'nullable|exists:dokter,id_dokter',
            'id_penjamin' => 'required|exists:penjamin,id_penjamin',
            'no_kartu' => 'nullable|string|max:50',
            'keluhan' => 'nullable|string|max:255',
        ], ['id_pasien.required' => 'Pilih pasien terlebih dahulu (cari atau daftarkan pasien baru).']);

        // Cegah daftar dobel di poli yang sama pada hari yang sama.
        $dobel = Kunjungan::where('id_pasien', $v['id_pasien'])->where('tgl_kunjungan', $v['tgl_kunjungan'])
            ->where('id_poli', $v['id_poli'])->whereNotIn('status', ['batal', 'selesai'])->first();
        if ($dobel) {
            return back()->withInput()->with('error', "Pasien ini sudah terdaftar di poli yang sama hari itu ({$dobel->no_kunjungan}, antrean {$dobel->kodeAntrian()}).");
        }

        $k = DB::transaction(function () use ($v) {
            $jenis = Kunjungan::where('id_pasien', $v['id_pasien'])->where('status', '!=', 'batal')->exists() ? 'lama' : 'baru';

            $k = Kunjungan::create($v + [
                'no_kunjungan' => Kunjungan::nomorBaru(),
                'no_antrian' => Kunjungan::antrianBaru((int) $v['id_poli'], $v['tgl_kunjungan']),
                'jenis' => $jenis,
                'status' => 'menunggu',
                'waktu_daftar' => now(),
                'id_admin_daftar' => Auth::guard('admin')->id(),
            ]);

            // penjamin & no kartu terakhir disimpan ke data pasien sebagai default berikutnya
            Pasien::whereKey($v['id_pasien'])->update(array_filter([
                'id_penjamin' => $v['id_penjamin'],
                'no_kartu' => $v['no_kartu'] ?? null,
            ], fn ($x) => $x !== null && $x !== ''));

            return $k;
        });

        return redirect()->route('inventory.pendaftaran.create')
            ->with('success', "Terdaftar: {$k->pasien->nm_pasien} - antrean {$k->kodeAntrian()} di {$k->poli->nm_poli}.")
            ->with('cetak_tiket', $k->id_kunjungan);
    }

    public function tiket(Kunjungan $kunjungan)
    {
        $kunjungan->load(['pasien', 'poli', 'dokter', 'penjamin']);

        return view('inventory.klinik.pendaftaran.tiket', [
            'k' => $kunjungan,
            'header' => DB::table('setheader')->first(),
            'didepan' => Kunjungan::where('tgl_kunjungan', $kunjungan->tgl_kunjungan)->where('id_poli', $kunjungan->id_poli)
                ->whereIn('status', ['menunggu', 'dipanggil'])->where('no_antrian', '<', $kunjungan->no_antrian)->count(),
        ]);
    }

    // ===================== ANTREAN =====================

    public function antrean(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        $tgl = $request->query('tgl', now()->toDateString());
        // Filter otomatis ke pasien sendiri hanya untuk akun level dokter; pemilik yang juga dokter tetap melihat semua antrean.
        $dokterSaya = ($admin->isDokter() && ! $admin->isPemilik()) ? Dokter::where('id_admin', $admin->id_admin)->first() : null;
        $idPoli = $request->query('poli');
        $idDokter = $request->query('dokter', $dokterSaya?->id_dokter);

        $data = Kunjungan::with(['pasien', 'poli', 'dokter', 'penjamin'])
            ->where('tgl_kunjungan', $tgl)
            ->when($idPoli, fn ($q) => $q->where('id_poli', $idPoli))
            ->when($idDokter, fn ($q) => $q->where('id_dokter', $idDokter))
            ->orderByRaw("FIELD(status, 'dipanggil', 'diperiksa', 'menunggu', 'farmasi', 'kasir', 'selesai', 'batal')")
            ->orderBy('no_antrian')
            ->get();

        return view('inventory.klinik.antrean.index', [
            'judul' => 'Inventory',
            'data' => $data,
            'tgl' => $tgl,
            'idPoli' => $idPoli,
            'idDokter' => $idDokter,
            'poli' => Poli::aktif()->orderBy('kd_poli')->get(),
            'dokter' => Dokter::aktif()->orderBy('nm_dokter')->get(),
            'rekap' => $data->groupBy('status')->map->count(),
            'bisaPeriksa' => $admin->hasModuleAccess('pemeriksaan'),
            'modeSalin' => Fitur::isPenyalinanAktif(),
        ]);
    }

    public function panggil(Kunjungan $kunjungan)
    {
        if (! in_array($kunjungan->status, ['menunggu', 'dipanggil'], true)) {
            return back()->with('error', 'Pasien ini tidak sedang menunggu.');
        }
        $kunjungan->update(['status' => 'dipanggil', 'waktu_panggil' => now()]);

        return back()->with('success', "Memanggil {$kunjungan->kodeAntrian()} - {$kunjungan->pasien->nm_pasien}.");
    }

    /**
     * Mode penyalinan: pasien selesai diperiksa -> diarahkan ke kasir, tanpa menunggu penyalinan atau pembayaran.
     * Dengan "berikutnya", pasien menunggu berikutnya di poli & dokter yang sama langsung dipanggil.
     */
    public function selesai(Request $request, Kunjungan $kunjungan)
    {
        abort_unless(Fitur::isPenyalinanAktif(), 404);

        [$ok, $berikut] = DB::transaction(function () use ($request, $kunjungan) {
            $k = Kunjungan::whereKey($kunjungan->id_kunjungan)->lockForUpdate()->firstOrFail();
            if (! in_array($k->status, ['dipanggil', 'diperiksa'], true)) {
                return [false, null];
            }
            $k->update(['status' => 'kasir', 'waktu_mulai_periksa' => $k->waktu_mulai_periksa ?? $k->waktu_panggil ?? now(), 'waktu_selesai_periksa' => now()]);
            if (! $request->boolean('berikutnya')) {
                return [true, null];
            }

            // Pasien yang pernah dipanggil lalu dilewati mendapat giliran setelah yang belum pernah dipanggil.
            $n = Kunjungan::where('id_poli', $k->id_poli)->where('tgl_kunjungan', now()->toDateString())->where('status', 'menunggu')
                ->when($k->id_dokter, fn ($q, $d) => $q->where(fn ($w) => $w->where('id_dokter', $d)->orWhereNull('id_dokter')))
                ->orderByRaw('waktu_panggil IS NOT NULL')->orderBy('waktu_panggil')->orderBy('no_antrian')->lockForUpdate()->first();
            $n?->update(['status' => 'dipanggil', 'waktu_panggil' => now()]);

            return [true, $n];
        });

        if (! $ok) {
            return redirect()->route('inventory.antrean.index')->with('error', 'Pasien ini tidak sedang dipanggil atau diperiksa.');
        }

        return redirect()->route('inventory.antrean.index')->with('success', "{$kunjungan->kodeAntrian()} selesai diperiksa, kasir sudah diberi tahu."
            . ($berikut ? " Memanggil {$berikut->kodeAntrian()} - {$berikut->pasien->nm_pasien}." : ($request->boolean('berikutnya') ? ' Tidak ada pasien lain yang menunggu.' : '')));
    }

    /** Koreksi salah tekan, selama kasir belum menginput apa pun. */
    public function batalSelesai(Kunjungan $kunjungan)
    {
        abort_unless(Fitur::isPenyalinanAktif(), 404);
        $ok = DB::transaction(function () use ($kunjungan) {
            $k = Kunjungan::whereKey($kunjungan->id_kunjungan)->lockForUpdate()->firstOrFail();

            return $k->menungguInputKasir() && $k->update(['status' => 'diperiksa', 'waktu_selesai_periksa' => null]);
        });

        return back()->with($ok ? 'success' : 'error', $ok ? "{$kunjungan->kodeAntrian()} dikembalikan ke status diperiksa." : 'Tidak bisa dibatalkan karena kasir sudah menginput pasien ini.');
    }

    public function lewati(Kunjungan $kunjungan)
    {
        if ($kunjungan->status !== 'dipanggil') {
            return back()->with('error', 'Hanya pasien yang sedang dipanggil yang bisa dilewati.');
        }
        $kunjungan->update(['status' => 'menunggu']);

        return back()->with('success', "{$kunjungan->kodeAntrian()} dikembalikan ke antrean menunggu.");
    }

    public function batal(Request $request, Kunjungan $kunjungan)
    {
        $v = $request->validate(['alasan_batal' => 'required|string|max:255']);
        if (! in_array($kunjungan->status, ['menunggu', 'dipanggil'], true)) {
            return back()->with('error', 'Kunjungan yang sudah diperiksa tidak bisa dibatalkan dari antrean.');
        }
        $kunjungan->update(['status' => 'batal', 'alasan_batal' => $v['alasan_batal']]);

        return back()->with('success', "Kunjungan {$kunjungan->no_kunjungan} dibatalkan.");
    }

    /** Layar TV antrean (tanpa sidebar, auto refresh). */
    public function display(Request $request)
    {
        return view('inventory.klinik.antrean.display', [
            'header' => DB::table('setheader')->first(),
            'idPoli' => $request->query('poli'),
        ]);
    }

    public function displayData(Request $request)
    {
        $tgl = now()->toDateString();
        $poli = Poli::aktif()->when($request->query('poli'), fn ($q, $id) => $q->whereKey($id))->orderBy('kd_poli')->get();

        return response()->json($poli->map(function ($p) use ($tgl) {
            $base = Kunjungan::with('pasien')->where('tgl_kunjungan', $tgl)->where('id_poli', $p->id_poli);
            $dipanggil = (clone $base)->where('status', 'dipanggil')->orderByDesc('waktu_panggil')->first();
            $diperiksa = (clone $base)->where('status', 'diperiksa')->orderByDesc('waktu_mulai_periksa')->first();
            $berikut = (clone $base)->where('status', 'menunggu')->orderBy('no_antrian')->limit(5)->get();

            return [
                'poli' => $p->nm_poli,
                'dipanggil' => $dipanggil ? ['kode' => $dipanggil->kodeAntrian(), 'nama' => $this->samarkan($dipanggil->pasien->nm_pasien),
                    'waktu' => optional($dipanggil->waktu_panggil)->timestamp] : null,
                'diperiksa' => $diperiksa ? $diperiksa->kodeAntrian() : null,
                'berikut' => $berikut->map(fn ($k) => $k->kodeAntrian())->values(),
                'menunggu' => (clone $base)->where('status', 'menunggu')->count(),
            ];
        })->values());
    }

    /** "Ahmad Nurdiansyah" -> "Ahmad N." (privasi di layar umum) */
    private function samarkan(string $nama): string
    {
        $bagian = preg_split('/\s+/', trim($nama));
        $depan = array_shift($bagian);

        return trim($depan . ' ' . implode(' ', array_map(fn ($b) => mb_substr($b, 0, 1) . '.', $bagian)));
    }
}
