<?php

namespace App\Http\Controllers;

use App\Models\Dokter;
use App\Models\Poli;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Klinik > Laporan Klinik (module flag: lapklinik).
 *  - kunjungan : jumlah kunjungan, pasien baru/lama, per poli/dokter/penjamin/hari, status pulang, waktu layanan
 *  - penyakit  : 10 (N) besar diagnosa ICD-10
 *  - pendapatan: dari tagihan kasir klinik yang lunas (jasa, obat, diskon, porsi penjamin/pasien)
 * Semua laporan mendukung ?cetak=1 (tampilan cetak tanpa menu).
 */
class InventoryLapKlinikController extends Controller
{
    public function index()
    {
        return redirect()->route('inventory.lapklinik.kunjungan');
    }

    public function kunjungan(Request $request)
    {
        [$awal, $akhir] = $this->periode($request);
        $idPoli = $request->query('poli');
        $idDokter = $request->query('dokter');

        $base = fn () => DB::table('kunjungan as k')
            ->whereBetween('k.tgl_kunjungan', [$awal, $akhir])
            ->when($idPoli, fn ($q) => $q->where('k.id_poli', $idPoli))
            ->when($idDokter, fn ($q) => $q->where('k.id_dokter', $idDokter));

        $aktif = fn () => $base()->where('k.status', '!=', 'batal');

        $ringkas = $base()->selectRaw("
                COUNT(*) AS total,
                SUM(k.status = 'batal') AS batal,
                SUM(k.status != 'batal' AND k.jenis = 'baru') AS baru,
                SUM(k.status != 'batal' AND k.jenis = 'lama') AS lama,
                SUM(k.status = 'selesai') AS selesai,
                COUNT(DISTINCT CASE WHEN k.status != 'batal' THEN k.id_pasien END) AS pasien")->first();

        $perHari = $aktif()->groupBy('k.tgl_kunjungan')->orderBy('k.tgl_kunjungan')
            ->selectRaw("k.tgl_kunjungan AS tgl, COUNT(*) AS jml, SUM(k.jenis = 'baru') AS baru")->get();

        $perPoli = $aktif()->join('poli as p', 'p.id_poli', '=', 'k.id_poli')->groupBy('p.id_poli', 'p.nm_poli')
            ->selectRaw('p.nm_poli AS nama, COUNT(*) AS jml')->orderByDesc('jml')->get();

        $perDokter = $aktif()->leftJoin('dokter as d', 'd.id_dokter', '=', 'k.id_dokter')->groupBy('k.id_dokter', 'd.nm_dokter')
            ->selectRaw("COALESCE(d.nm_dokter, '(tanpa dokter)') AS nama, COUNT(*) AS jml")->orderByDesc('jml')->get();

        $perPenjamin = $aktif()->leftJoin('penjamin as pj', 'pj.id_penjamin', '=', 'k.id_penjamin')->groupBy('k.id_penjamin', 'pj.nm_penjamin')
            ->selectRaw("COALESCE(pj.nm_penjamin, 'UMUM') AS nama, COUNT(*) AS jml")->orderByDesc('jml')->get();

        $perJk = $aktif()->join('pasien as ps', 'ps.id_pasien', '=', 'k.id_pasien')->groupBy('ps.jk')
            ->selectRaw('ps.jk AS nama, COUNT(*) AS jml')->pluck('jml', 'nama');

        $statusPulang = $aktif()->join('pemeriksaan as pm', 'pm.id_kunjungan', '=', 'k.id_kunjungan')->where('pm.selesai', 1)
            ->groupBy('pm.status_pulang')->selectRaw('pm.status_pulang AS nama, COUNT(*) AS jml')->pluck('jml', 'nama');

        // rata-rata waktu layanan (menit)
        $waktu = $aktif()->selectRaw('
                AVG(TIMESTAMPDIFF(MINUTE, k.waktu_daftar, k.waktu_panggil)) AS tunggu_dokter,
                AVG(TIMESTAMPDIFF(MINUTE, k.waktu_mulai_periksa, k.waktu_selesai_periksa)) AS lama_periksa,
                AVG(TIMESTAMPDIFF(MINUTE, k.waktu_daftar, k.waktu_selesai)) AS total_layanan')->first();
        $tungguObat = DB::table('resep as r')->join('kunjungan as k', 'k.id_kunjungan', '=', 'r.id_kunjungan')
            ->whereBetween('k.tgl_kunjungan', [$awal, $akhir])
            ->when($idPoli, fn ($q) => $q->where('k.id_poli', $idPoli))
            ->when($idDokter, fn ($q) => $q->where('k.id_dokter', $idDokter))
            ->where('r.status', 'diserahkan')
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, r.tgl_resep, r.waktu_serah)) AS m')->value('m');

        $daftar = $base()->join('pasien as ps', 'ps.id_pasien', '=', 'k.id_pasien')
            ->join('poli as p', 'p.id_poli', '=', 'k.id_poli')
            ->leftJoin('dokter as d', 'd.id_dokter', '=', 'k.id_dokter')
            ->leftJoin('penjamin as pj', 'pj.id_penjamin', '=', 'k.id_penjamin')
            ->leftJoin('pemeriksaan as pm', 'pm.id_kunjungan', '=', 'k.id_kunjungan')
            ->orderBy('k.tgl_kunjungan')->orderBy('k.no_antrian')
            ->select('k.id_kunjungan', 'k.no_kunjungan', 'k.tgl_kunjungan', 'k.jenis', 'k.status', 'k.keluhan',
                'ps.no_rm', 'ps.nm_pasien', 'ps.jk', 'p.nm_poli', 'd.nm_dokter', 'pj.nm_penjamin', 'pm.status_pulang')
            ->get();
        $diag = DB::table('pemeriksaan_diagnosa as pd')->join('pemeriksaan as pm', 'pm.id_pemeriksaan', '=', 'pd.id_pemeriksaan')
            ->whereIn('pm.id_kunjungan', $daftar->pluck('id_kunjungan'))
            ->orderByRaw("pd.jenis = 'primer' DESC")
            ->get(['pm.id_kunjungan', 'pd.kode_icd'])->groupBy('id_kunjungan')
            ->map(fn ($g) => $g->pluck('kode_icd')->implode(', '));

        return view('inventory.klinik.laporan.kunjungan', $this->umum($request, $awal, $akhir) + compact(
            'ringkas', 'perHari', 'perPoli', 'perDokter', 'perPenjamin', 'perJk', 'statusPulang', 'waktu', 'tungguObat', 'daftar', 'diag', 'idPoli', 'idDokter'
        ));
    }

    public function penyakit(Request $request)
    {
        [$awal, $akhir] = $this->periode($request);
        $top = min(100, max(5, (int) $request->query('top', 10)));
        $hanyaPrimer = $request->boolean('primer', true);
        $hanyaBaru = $request->boolean('baru');
        $idPoli = $request->query('poli');

        $data = DB::table('pemeriksaan_diagnosa as pd')
            ->join('pemeriksaan as pm', 'pm.id_pemeriksaan', '=', 'pd.id_pemeriksaan')
            ->join('kunjungan as k', 'k.id_kunjungan', '=', 'pm.id_kunjungan')
            ->join('pasien as ps', 'ps.id_pasien', '=', 'k.id_pasien')
            ->whereBetween('k.tgl_kunjungan', [$awal, $akhir])
            ->where('k.status', '!=', 'batal')
            ->when($hanyaPrimer, fn ($q) => $q->where('pd.jenis', 'primer'))
            ->when($hanyaBaru, fn ($q) => $q->where('pd.kasus', 'baru'))
            ->when($idPoli, fn ($q) => $q->where('k.id_poli', $idPoli))
            ->groupBy('pd.kode_icd')
            ->selectRaw("pd.kode_icd, MAX(pd.nm_diagnosa) AS nm_diagnosa, COUNT(*) AS jml,
                SUM(pd.kasus = 'baru') AS baru, SUM(pd.kasus = 'lama') AS lama,
                SUM(ps.jk = 'L') AS l, SUM(ps.jk = 'P') AS p")
            ->orderByDesc('jml')->orderBy('pd.kode_icd')
            ->limit($top)->get();

        $totalDiag = DB::table('pemeriksaan_diagnosa as pd')
            ->join('pemeriksaan as pm', 'pm.id_pemeriksaan', '=', 'pd.id_pemeriksaan')
            ->join('kunjungan as k', 'k.id_kunjungan', '=', 'pm.id_kunjungan')
            ->whereBetween('k.tgl_kunjungan', [$awal, $akhir])->where('k.status', '!=', 'batal')
            ->when($hanyaPrimer, fn ($q) => $q->where('pd.jenis', 'primer'))
            ->when($hanyaBaru, fn ($q) => $q->where('pd.kasus', 'baru'))
            ->when($idPoli, fn ($q) => $q->where('k.id_poli', $idPoli))
            ->count();

        return view('inventory.klinik.laporan.penyakit', $this->umum($request, $awal, $akhir) + compact(
            'data', 'top', 'hanyaPrimer', 'hanyaBaru', 'idPoli', 'totalDiag'
        ));
    }

    public function pendapatan(Request $request)
    {
        [$awal, $akhir] = $this->periode($request);
        $dari = $awal . ' 00:00:00';
        $sampai = $akhir . ' 23:59:59';

        $tagihan = fn () => DB::table('tagihan as t')->where('t.status', 'lunas')->whereBetween('t.tgl_bayar', [$dari, $sampai]);
        $kolom = 'COUNT(*) AS jml, SUM(t.subtotal_tindakan) AS tindakan, SUM(t.subtotal_lain) AS lain, SUM(t.diskon) AS diskon,
                SUM(t.subtotal_obat) AS obat, SUM(t.total) AS total, SUM(t.ditanggung) AS ditanggung, SUM(t.dibayar_pasien) AS pasien';

        $ringkas = $tagihan()->selectRaw($kolom)->first();
        $perHari = $tagihan()->groupByRaw('DATE(t.tgl_bayar)')->orderByRaw('DATE(t.tgl_bayar)')
            ->selectRaw('DATE(t.tgl_bayar) AS tgl, ' . $kolom)->get();
        $perCarabayar = $tagihan()->leftJoin('carabayar as c', 'c.id_carabayar', '=', 't.id_carabayar')
            ->groupBy('t.id_carabayar', 'c.nm_carabayar')->selectRaw("COALESCE(c.nm_carabayar, '-') AS nama, COUNT(*) AS jml, SUM(t.dibayar_pasien) AS nilai")->get();
        $perPenjamin = $tagihan()->leftJoin('penjamin as pj', 'pj.id_penjamin', '=', 't.id_penjamin')
            ->groupBy('t.id_penjamin', 'pj.nm_penjamin')
            ->selectRaw("COALESCE(pj.nm_penjamin, 'UMUM') AS nama, COUNT(*) AS jml, SUM(t.total) AS total, SUM(t.ditanggung) AS ditanggung,
                SUM(CASE WHEN t.status_klaim = 'belum' THEN t.ditanggung ELSE 0 END) AS piutang, SUM(t.dibayar_pasien) AS pasien")->get();
        $perDokter = $tagihan()->join('kunjungan as k', 'k.id_kunjungan', '=', 't.id_kunjungan')
            ->leftJoin('dokter as d', 'd.id_dokter', '=', 'k.id_dokter')
            ->groupBy('k.id_dokter', 'd.nm_dokter')
            ->selectRaw("COALESCE(d.nm_dokter, '(tanpa dokter)') AS nama, COUNT(*) AS jml,
                SUM(t.subtotal_tindakan + t.subtotal_lain - t.diskon) AS jasa, SUM(t.subtotal_obat) AS obat, SUM(t.total) AS total")
            ->orderByDesc('total')->get();
        $perTindakan = DB::table('tagihan_detail as td')->join('tagihan as t', 't.id_tagihan', '=', 'td.id_tagihan')
            ->where('t.status', 'lunas')->whereBetween('t.tgl_bayar', [$dari, $sampai])
            ->whereIn('td.jenis', ['tindakan', 'lain'])
            ->groupBy('td.jenis', 'td.uraian')
            ->selectRaw('td.jenis, td.uraian, SUM(td.qty) AS qty, SUM(td.subtotal) AS nilai')
            ->orderByDesc('nilai')->get();

        return view('inventory.klinik.laporan.pendapatan', $this->umum($request, $awal, $akhir) + compact(
            'ringkas', 'perHari', 'perCarabayar', 'perPenjamin', 'perDokter', 'perTindakan'
        ));
    }

    /** Mode penyalinan: tindakan yang tarifnya berbeda dari daftar, atau tidak ada di daftar tarif. */
    public function selisihTarif(Request $request)
    {
        [$awal, $akhir] = $this->periode($request);
        $idDokter = $request->query('dokter');

        $data = DB::table('pemeriksaan_tindakan as pt')
            ->join('pemeriksaan as pm', 'pm.id_pemeriksaan', '=', 'pt.id_pemeriksaan')
            ->join('kunjungan as k', 'k.id_kunjungan', '=', 'pm.id_kunjungan')
            ->join('pasien as ps', 'ps.id_pasien', '=', 'k.id_pasien')
            ->leftJoin('dokter as d', 'd.id_dokter', '=', 'pm.id_dokter')
            ->leftJoin('admin as a', 'a.id_admin', '=', 'pt.id_admin_input')
            ->leftJoin('tagihan as t', fn ($j) => $j->on('t.id_kunjungan', '=', 'k.id_kunjungan')->where('t.status', 'lunas'))
            ->whereNotNull('pt.id_admin_input')
            ->whereBetween('k.tgl_kunjungan', [$awal, $akhir])
            ->when($idDokter, fn ($q) => $q->where('pm.id_dokter', $idDokter))
            ->where(fn ($q) => $q->whereNull('pt.tarif_standar')->orWhereRaw('ABS(pt.tarif - pt.tarif_standar) > 0.001'))
            ->orderByDesc('pt.waktu_input')
            ->get(['pt.*', 'k.id_kunjungan', 'k.no_kunjungan', 'ps.nm_pasien', 'ps.no_rm', 'd.nm_dokter', 'a.nama_lengkap', 't.no_tagihan'])
            ->each(fn ($r) => $r->selisih = $r->tarif_standar === null ? null : round(($r->tarif - $r->tarif_standar) * $r->qty, 2));

        $rekap = fn (string $kolom) => $data->groupBy(fn ($r) => $r->{$kolom} ?? '-')->map(fn ($g) => (object) [
            'jml' => $g->count(),
            'naik' => $g->where('selisih', '>', 0)->sum('selisih'),
            'turun' => $g->where('selisih', '<', 0)->sum('selisih'),
            'luar' => $g->whereNull('selisih')->sum('subtotal'),
        ]);

        return view('inventory.klinik.laporan.selisih-tarif', $this->umum($request, $awal, $akhir) + [
            'data' => $data, 'idDokter' => $idDokter, 'perDokter' => $rekap('nm_dokter'), 'perKasir' => $rekap('nama_lengkap'),
        ]);
    }

    // ---------------------------------------------------------------

    /** @return array{0: string, 1: string} */
    private function periode(Request $request): array
    {
        $awal = $request->query('awal', now()->startOfMonth()->toDateString());
        $akhir = $request->query('akhir', now()->toDateString());
        if ($awal > $akhir) {
            [$awal, $akhir] = [$akhir, $awal];
        }

        return [$awal, $akhir];
    }

    private function umum(Request $request, string $awal, string $akhir): array
    {
        return [
            'judul' => 'Inventory',
            'awal' => $awal,
            'akhir' => $akhir,
            'cetak' => $request->boolean('cetak'),
            'header' => DB::table('setheader')->first(),
            'poli' => Poli::orderBy('nm_poli')->get(),
            'dokter' => Dokter::orderBy('nm_dokter')->get(),
        ];
    }
}
