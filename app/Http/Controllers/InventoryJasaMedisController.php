<?php

namespace App\Http\Controllers;

use App\Models\BayarJasaMedis;
use App\Models\Dokter;
use App\Models\JurnalKas;
use App\Models\Tindakan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Klinik > Jasa Medis Dokter (module flag: jasamedis).
 *
 * Jasa medis per tagihan = SUM(pemeriksaan_tindakan.jasa_medis) kunjungan itu (nilai dibekukan saat dokter mencatat
 * tindakan). Hanya tagihan kasir klinik yang LUNAS yang dihitung; dokter = dokter pemeriksa (pemeriksaan.id_dokter).
 * Pembayaran ke dokter (khusus pemilik) dicatat sebagai pengeluaran Jurnal Kas "Pembayaran Jasa Medis".
 */
class InventoryJasaMedisController extends Controller
{
    public function index(Request $request)
    {
        [$awal, $akhir] = $this->periode($request);

        $rekap = $this->query($awal, $akhir)
            ->groupBy('pm.id_dokter')
            ->selectRaw('pm.id_dokter, COUNT(*) AS jml, SUM(j.jasa) AS jasa,
                SUM(CASE WHEN bd.id IS NULL THEN j.jasa ELSE 0 END) AS belum,
                SUM(CASE WHEN bd.id IS NULL THEN 1 ELSE 0 END) AS jml_belum')
            ->get()->keyBy('id_dokter');

        return view('inventory.klinik.jasamedis.index', [
            'judul' => 'Inventory',
            'awal' => $awal,
            'akhir' => $akhir,
            'dokter' => Dokter::orderBy('nm_dokter')->get()->filter(fn ($d) => $d->aktif || isset($rekap[$d->id_dokter])),
            'rekap' => $rekap,
            'komponen' => $this->rekapKomponen($awal, $akhir),
            'riwayat' => BayarJasaMedis::with(['dokter', 'petugas'])->orderByDesc('id_bayar')->limit(50)->get(),
            'admin' => Auth::guard('admin')->user(),
        ]);
    }

    public function show(Request $request, Dokter $dokter)
    {
        [$awal, $akhir] = $this->periode($request);

        $rows = $this->query($awal, $akhir)
            ->where('pm.id_dokter', $dokter->id_dokter)
            ->join('pasien as ps', 'ps.id_pasien', '=', 't.id_pasien')
            ->leftJoin('bayar_jasa_medis as b', 'b.id_bayar', '=', 'bd.id_bayar')
            ->orderBy('t.tgl_bayar')
            ->select('t.id_tagihan', 't.no_tagihan', 't.tgl_bayar', 't.id_kunjungan', 'ps.nm_pasien', 'ps.no_rm', 'j.jasa', 'b.no_bayar', 'b.id_bayar')
            ->get();

        $tindakan = DB::table('pemeriksaan_tindakan as pt')->join('pemeriksaan as pm', 'pm.id_pemeriksaan', '=', 'pt.id_pemeriksaan')
            ->whereIn('pm.id_kunjungan', $rows->pluck('id_kunjungan'))
            ->get(['pm.id_kunjungan', 'pt.nm_tindakan', 'pt.qty', 'pt.jasa_medis'])->groupBy('id_kunjungan');

        return view('inventory.klinik.jasamedis.show', [
            'judul' => 'Inventory',
            'awal' => $awal,
            'akhir' => $akhir,
            'd' => $dokter,
            'rows' => $rows,
            'tindakan' => $tindakan,
            'admin' => Auth::guard('admin')->user(),
        ]);
    }

    /** KHUSUS PEMILIK: bayar jasa medis tagihan terpilih ke dokter. */
    public function bayar(Request $request, Dokter $dokter)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isPemilik(), 403, 'Hanya pemilik yang dapat membayar jasa medis.');

        $v = $request->validate([
            'awal' => 'required|date',
            'akhir' => 'required|date',
            'id' => 'required|array|min:1',
            'id.*' => 'integer',
            'potongan' => 'nullable|numeric|min:0',
            'ket_potongan' => 'nullable|string|max:255',
            'carabayar' => 'required|in:TUNAI,TRANSFER',
            'keterangan' => 'nullable|string|max:255',
        ]);

        try {
            $b = DB::transaction(function () use ($v, $dokter, $admin) {
                $rows = $this->query($v['awal'], $v['akhir'])
                    ->where('pm.id_dokter', $dokter->id_dokter)
                    ->whereIn('t.id_tagihan', $v['id'])
                    ->whereNull('bd.id')
                    ->get(['t.id_tagihan', 'j.jasa']);
                if ($rows->isEmpty()) {
                    throw new RuntimeException('Tidak ada tagihan yang bisa dibayar (mungkin sudah dibayar sebelumnya).');
                }
                $total = round($rows->sum('jasa'), 2);
                $potongan = (float) ($v['potongan'] ?? 0);
                if ($potongan > $total) {
                    throw ValidationException::withMessages(['potongan' => 'Potongan melebihi total jasa medis.']);
                }

                $b = BayarJasaMedis::create([
                    'no_bayar' => BayarJasaMedis::nomorBaru(),
                    'id_dokter' => $dokter->id_dokter,
                    'tgl_awal' => $v['awal'],
                    'tgl_akhir' => $v['akhir'],
                    'jml_tagihan' => $rows->count(),
                    'total_jasa' => $total,
                    'potongan' => $potongan,
                    'ket_potongan' => $potongan > 0 ? ($v['ket_potongan'] ?? null) : null,
                    'dibayar' => round($total - $potongan, 2),
                    'carabayar' => $v['carabayar'],
                    'keterangan' => $v['keterangan'] ?? null,
                    'status' => 'dibayar',
                    'tgl_bayar' => now(),
                    'id_admin' => $admin->id_admin,
                ]);
                foreach ($rows as $r) {
                    $b->detail()->create(['id_tagihan' => $r->id_tagihan, 'nilai' => $r->jasa]);
                }

                if ($b->dibayar > 0) {
                    JurnalKas::create([
                        'tanggal' => now()->toDateString(),
                        'ket' => "Jasa medis {$dokter->nm_dokter} {$b->no_bayar} ({$b->jml_tagihan} pasien, " . \Carbon\Carbon::parse($v['awal'])->format('d/m') . '-' . \Carbon\Carbon::parse($v['akhir'])->format('d/m/Y') . ')',
                        'petugas' => mb_substr($admin->nama_lengkap, 0, 30),
                        'idjenis' => (int) DB::table('jenis_jurnal')->where('nm_jurnal', 'Pembayaran Jasa Medis')->value('idjenis'),
                        'kd_referensi' => $b->no_bayar,
                        'debit' => (int) round($b->dibayar),
                        'kredit' => 0,
                        'carabayar' => $v['carabayar'],
                        'current' => now(),
                    ]);
                    app(InventoryJurnalkasController::class)->recomputeSaldo();
                }

                return $b;
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return back()->with('error', 'Sebagian tagihan baru saja dibayar oleh petugas lain. Muat ulang halaman.');
        }

        return redirect()->route('inventory.jasa-medis.show', ['dokter' => $dokter->id_dokter, 'awal' => $v['awal'], 'akhir' => $v['akhir']])
            ->with('success', "Pembayaran jasa medis {$b->no_bayar} tersimpan (Rp " . number_format($b->dibayar, 0, ',', '.') . ').')
            ->with('cetak_slip', $b->id_bayar);
    }

    public function slip(BayarJasaMedis $bayar)
    {
        $bayar->load(['dokter', 'petugas', 'detail.tagihan.pasien']);

        return view('inventory.klinik.jasamedis.slip', ['b' => $bayar, 'header' => DB::table('setheader')->first()]);
    }

    /** KHUSUS PEMILIK: batalkan pembayaran jasa medis (koreksi). */
    public function batal(Request $request, BayarJasaMedis $bayar)
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->isPemilik(), 403, 'Hanya pemilik yang dapat membatalkan pembayaran jasa medis.');
        $v = $request->validate(['alasan_batal' => 'required|string|max:255']);
        if ($bayar->status !== 'dibayar') {
            return back()->with('error', 'Pembayaran ini sudah dibatalkan.');
        }

        DB::transaction(function () use ($bayar, $v) {
            DB::table('jurnal')->where('kd_referensi', $bayar->no_bayar)->delete();
            app(InventoryJurnalkasController::class)->recomputeSaldo();
            $bayar->detail()->delete();
            $bayar->update(['status' => 'batal', 'alasan_batal' => $v['alasan_batal']]);
        });

        return back()->with('success', "Pembayaran {$bayar->no_bayar} dibatalkan; jasa medisnya kembali berstatus belum dibayar.");
    }

    // ---------------------------------------------------------------

    /** Total kelima komponen tarif (sarana, pelayanan, dokter, bidan, perawat) dari tagihan lunas dalam periode. */
    private function rekapKomponen(string $awal, string $akhir): object
    {
        $kolom = collect(array_keys(Tindakan::KOMPONEN))->map(fn ($k) => "COALESCE(SUM(pt.$k), 0) AS $k")->implode(', ');

        return DB::table('pemeriksaan_tindakan as pt')
            ->join('pemeriksaan as pm', 'pm.id_pemeriksaan', '=', 'pt.id_pemeriksaan')
            ->whereIn('pm.id_kunjungan', DB::table('tagihan')->select('id_kunjungan')->where('status', 'lunas')
                ->whereBetween('tgl_bayar', [$awal . ' 00:00:00', $akhir . ' 23:59:59']))
            ->selectRaw($kolom)->first();
    }

    /** Tagihan lunas dalam periode + nilai jasa medisnya (j.jasa) + penanda sudah dibayar (bd.id). */
    private function query(string $awal, string $akhir)
    {
        $jasa = DB::table('pemeriksaan_tindakan as pt')
            ->join('pemeriksaan as pm2', 'pm2.id_pemeriksaan', '=', 'pt.id_pemeriksaan')
            ->groupBy('pm2.id_kunjungan')
            ->selectRaw('pm2.id_kunjungan, SUM(pt.jasa_medis) AS jasa');

        return DB::table('tagihan as t')
            ->join('pemeriksaan as pm', 'pm.id_kunjungan', '=', 't.id_kunjungan')
            ->joinSub($jasa, 'j', 'j.id_kunjungan', '=', 't.id_kunjungan')
            ->leftJoin('bayar_jasa_medis_detail as bd', 'bd.id_tagihan', '=', 't.id_tagihan')
            ->where('t.status', 'lunas')
            ->where('j.jasa', '>', 0)
            ->whereBetween('t.tgl_bayar', [$awal . ' 00:00:00', $akhir . ' 23:59:59']);
    }

    /** @return array{0: string, 1: string} */
    private function periode(Request $request): array
    {
        $awal = $request->query('awal', now()->startOfMonth()->toDateString());
        $akhir = $request->query('akhir', now()->toDateString());

        return $awal > $akhir ? [$akhir, $awal] : [$awal, $akhir];
    }
}
