<?php

namespace App\Http\Controllers;

use App\Models\Icd10;
use App\Models\PaketBhp;
use App\Models\Tindakan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Klinik > Tindakan & Diagnosa (module flag: mklinis).
 * Master tindakan + tarif (dipakai kasir klinik tahap 4) dan master ICD-10 (+ impor CSV).
 */
class InventoryKlinisController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        return view('inventory.klinik.klinis.index', [
            'judul' => 'Inventory',
            'tindakan' => Tindakan::with('paketBhp')->orderByDesc('aktif')->orderBy('kategori')->orderBy('nm_tindakan')->get(),
            'icd' => Icd10::when($q !== '', fn ($w) => $w->where('kode', 'like', "{$q}%")->orWhere('nama', 'like', "%{$q}%")->orWhere('nama_en', 'like', "%{$q}%"))
                ->orderBy('kode')->paginate(30, ['*'], 'hal')->withQueryString(),
            'jmlIcd' => Icd10::count(),
            'q' => $q,
        ]);
    }

    // ---------- TINDAKAN ----------

    public function tindakanCreate()
    {
        return view('inventory.klinik.klinis.tindakan-form', [
            'judul' => 'Inventory', 't' => new Tindakan(['aktif' => true, 'kategori' => 'tindakan']),
            'paket' => PaketBhp::where('aktif', true)->orderBy('nm_paket')->get(),
        ]);
    }

    public function tindakanEdit(Tindakan $tindakan)
    {
        return view('inventory.klinik.klinis.tindakan-form', [
            'judul' => 'Inventory', 't' => $tindakan, 'paket' => PaketBhp::where('aktif', true)->orderBy('nm_paket')->get(),
        ]);
    }

    public function tindakanStore(Request $request)
    {
        Tindakan::create($this->validasiTindakan($request));

        return redirect()->route('inventory.klinis.index')->with('success', 'Tindakan ditambahkan.');
    }

    public function tindakanUpdate(Request $request, Tindakan $tindakan)
    {
        $tindakan->update($this->validasiTindakan($request, $tindakan));

        return redirect()->route('inventory.klinis.index')->with('success', 'Tindakan diperbarui. Tarif baru berlaku untuk pemeriksaan berikutnya.');
    }

    public function tindakanDestroy(Tindakan $tindakan)
    {
        if (DB::table('pemeriksaan_tindakan')->where('id_tindakan', $tindakan->id_tindakan)->exists()) {
            return back()->with('error', 'Tindakan sudah pernah dipakai. Nonaktifkan saja, jangan dihapus.');
        }
        $tindakan->delete();

        return redirect()->route('inventory.klinis.index')->with('success', 'Tindakan dihapus.');
    }

    private function validasiTindakan(Request $request, ?Tindakan $t = null): array
    {
        $data = $request->validate([
            'kd_tindakan' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('tindakan', 'kd_tindakan')->ignore($t?->id_tindakan, 'id_tindakan')],
            'nm_tindakan' => 'required|string|max:150',
            'kategori' => ['required', Rule::in(array_keys(Tindakan::KATEGORI))],
            'tipe' => 'nullable|string|max:20',
            ...array_fill_keys(array_keys(Tindakan::KOMPONEN), 'required|numeric|min:0'),
            'id_paket_bhp' => 'nullable|exists:paket_bhp,id_paket_bhp',
            'kode_icd9' => 'nullable|string|max:10',
        ], [], array_map('mb_strtolower', Tindakan::KOMPONEN));
        // Tarif selalu jumlah komponennya, tidak diisi terpisah.
        $data['tarif'] = array_sum(array_intersect_key($data, Tindakan::KOMPONEN));
        $data['tipe'] = strtoupper(trim((string) ($data['tipe'] ?? ''))) ?: 'REGULER';
        $data['kd_tindakan'] = strtoupper($data['kd_tindakan']);
        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }

    // ---------- ICD-10 ----------

    public function icdStore(Request $request)
    {
        $v = $request->validate([
            'kode' => 'required|string|max:10',
            'nama' => 'required|string|max:255',
        ]);
        Icd10::updateOrCreate(['kode' => strtoupper(trim($v['kode']))], ['nama' => trim($v['nama']), 'aktif' => true]);

        return back()->with('success', 'Diagnosa ICD-10 disimpan.');
    }

    public function icdToggle(Icd10 $icd)
    {
        $icd->update(['aktif' => ! $icd->aktif]);

        return back()->with('success', "ICD {$icd->kode} " . ($icd->aktif ? 'diaktifkan' : 'dinonaktifkan') . '.');
    }

    /** Impor CSV: kolom kode;nama[;nama_en] (pemisah ; atau ,), baris judul boleh ada. */
    public function icdImport(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:10240']);

        $fh = fopen($request->file('file')->getRealPath(), 'r');
        $first = fgets($fh);
        $sep = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        rewind($fh);

        $batch = [];
        $jumlah = 0;
        while (($row = fgetcsv($fh, 0, $sep)) !== false) {
            $kode = strtoupper(trim($row[0] ?? ''));
            $nama = trim($row[1] ?? '');
            if ($kode === '' || $nama === '' || ! preg_match('/^[A-Z][0-9]{2}(\.[0-9A-Z]{1,4})?$/', $kode)) {
                continue; // lewati judul / baris tidak valid
            }
            $batch[] = ['kode' => $kode, 'nama' => mb_substr($nama, 0, 255), 'nama_en' => isset($row[2]) ? mb_substr(trim($row[2]), 0, 255) : null, 'aktif' => true];
            if (count($batch) >= 500) {
                $jumlah += $this->upsertIcd($batch);
                $batch = [];
            }
        }
        fclose($fh);
        $jumlah += $this->upsertIcd($batch);

        return back()->with('success', "Impor selesai: {$jumlah} kode ICD-10 ditambahkan/diperbarui.");
    }

    private function upsertIcd(array $batch): int
    {
        if (! $batch) {
            return 0;
        }
        Icd10::upsert($batch, ['kode'], ['nama', 'nama_en', 'aktif']);

        return count($batch);
    }
}
