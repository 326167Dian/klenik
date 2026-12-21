<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Dokter;
use App\Models\JadwalDokter;
use App\Models\Lokasi;
use App\Models\Poli;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Klinik > Poli & Dokter (module flag: mpoli).
 * Master poli, master dokter (terhubung ke akun login level dokter) dan jadwal praktik.
 */
class InventoryPoliController extends Controller
{
    public function index()
    {
        return view('inventory.klinik.poli.index', [
            'judul' => 'Inventory',
            'poli' => Poli::with('depo')->withCount('dokter')->orderByDesc('aktif')->orderBy('kd_poli')->get(),
            'dokter' => Dokter::with(['poli', 'akun', 'jadwal.poli'])->orderByDesc('aktif')->orderBy('nm_dokter')->get(),
        ]);
    }

    // ===================== POLI =====================

    public function poliCreate()
    {
        return view('inventory.klinik.poli.poli-form', [
            'judul' => 'Inventory',
            'poli' => new Poli(['aktif' => true, 'kode_antrian' => 'A', 'id_lokasi_depo' => optional(Lokasi::defaultKeluar())->id_lokasi]),
            'depo' => Lokasi::aktif()->where('jenis', '!=', 'ruangan')->orderBy('kd_lokasi')->get(),
        ]);
    }

    public function poliEdit(Poli $poli)
    {
        return view('inventory.klinik.poli.poli-form', [
            'judul' => 'Inventory',
            'poli' => $poli,
            'depo' => Lokasi::aktif()->where('jenis', '!=', 'ruangan')->orderBy('kd_lokasi')->get(),
        ]);
    }

    public function poliStore(Request $request)
    {
        Poli::create($this->validasiPoli($request));

        return redirect()->route('inventory.poli.index')->with('success', 'Poli ditambahkan.');
    }

    public function poliUpdate(Request $request, Poli $poli)
    {
        $poli->update($this->validasiPoli($request, $poli));

        return redirect()->route('inventory.poli.index')->with('success', 'Poli diperbarui.');
    }

    public function poliDestroy(Poli $poli)
    {
        if (DB::table('kunjungan')->where('id_poli', $poli->id_poli)->exists()) {
            return back()->with('error', "Poli {$poli->nm_poli} sudah punya riwayat kunjungan. Nonaktifkan saja, jangan dihapus.");
        }
        $poli->delete();

        return redirect()->route('inventory.poli.index')->with('success', 'Poli dihapus.');
    }

    private function validasiPoli(Request $request, ?Poli $poli = null): array
    {
        $data = $request->validate([
            'kd_poli' => ['required', 'string', 'max:10', 'alpha_dash', Rule::unique('poli', 'kd_poli')->ignore($poli?->id_poli, 'id_poli')],
            'nm_poli' => 'required|string|max:100',
            'kode_antrian' => 'required|string|max:3|alpha',
            'id_lokasi_depo' => 'nullable|exists:lokasi,id_lokasi',
        ]);
        $data['kd_poli'] = strtoupper($data['kd_poli']);
        $data['kode_antrian'] = strtoupper($data['kode_antrian']);
        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }

    // ===================== DOKTER =====================

    public function dokterCreate()
    {
        return view('inventory.klinik.poli.dokter-form', $this->dataFormDokter(new Dokter(['aktif' => true])));
    }

    public function dokterEdit(Dokter $dokter)
    {
        return view('inventory.klinik.poli.dokter-form', $this->dataFormDokter($dokter->load('jadwal')));
    }

    public function dokterStore(Request $request)
    {
        $data = $this->validasiDokter($request);
        DB::transaction(function () use ($data, $request) {
            $dokter = Dokter::create($data);
            $this->simpanJadwal($dokter, $request);
        });

        return redirect()->route('inventory.poli.index')->with('success', 'Dokter ditambahkan.');
    }

    public function dokterUpdate(Request $request, Dokter $dokter)
    {
        $data = $this->validasiDokter($request, $dokter);
        DB::transaction(function () use ($data, $request, $dokter) {
            $dokter->update($data);
            $this->simpanJadwal($dokter, $request);
        });

        return redirect()->route('inventory.poli.index')->with('success', 'Data dokter diperbarui.');
    }

    public function dokterDestroy(Dokter $dokter)
    {
        if (DB::table('kunjungan')->where('id_dokter', $dokter->id_dokter)->exists()) {
            return back()->with('error', "{$dokter->nm_dokter} sudah punya riwayat kunjungan. Nonaktifkan saja, jangan dihapus.");
        }
        $dokter->delete();

        return redirect()->route('inventory.poli.index')->with('success', 'Dokter dihapus.');
    }

    private function dataFormDokter(Dokter $dokter): array
    {
        // akun login level dokter (atau pemilik yang juga dokter) yang belum dipakai dokter lain
        $terpakai = Dokter::whereNotNull('id_admin')->where('id_dokter', '!=', $dokter->id_dokter ?? 0)->pluck('id_admin');

        return [
            'judul' => 'Inventory',
            'dokter' => $dokter,
            'poli' => Poli::aktif()->orderBy('kd_poli')->get(),
            'akun' => Admin::whereIn('akses_level', ['dokter', 'pemilik'])->whereNotIn('id_admin', $terpakai)->orderBy('nama_lengkap')->get(),
        ];
    }

    private function validasiDokter(Request $request, ?Dokter $dokter = null): array
    {
        $data = $request->validate([
            'nm_dokter' => 'required|string|max:100',
            'id_admin' => ['nullable', 'integer', Rule::exists('admin', 'id_admin')->whereIn('akses_level', ['dokter', 'pemilik']),
                Rule::unique('dokter', 'id_admin')->ignore($dokter?->id_dokter, 'id_dokter')],
            'spesialisasi' => 'nullable|string|max:100',
            'no_sip' => 'nullable|string|max:100',
            'sip_sampai' => 'nullable|date',
            'no_str' => 'nullable|string|max:100',
            'id_poli' => 'nullable|exists:poli,id_poli',
            'tlp' => 'nullable|string|max:30',
            'jadwal' => 'nullable|array',
            'jadwal.*.id_poli' => 'required|exists:poli,id_poli',
            'jadwal.*.hari' => 'required|integer|between:1,7',
            'jadwal.*.jam_mulai' => 'required|date_format:H:i',
            'jadwal.*.jam_selesai' => 'required|date_format:H:i|after:jadwal.*.jam_mulai',
            'jadwal.*.kuota' => 'nullable|integer|min:0|max:999',
        ], [
            'id_admin.exists' => 'Akun login harus berlevel dokter atau pemilik.',
            'id_admin.unique' => 'Akun login ini sudah dipakai dokter lain.',
            'jadwal.*.jam_selesai.after' => 'Jam selesai jadwal harus setelah jam mulai.',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        unset($data['jadwal']);

        return $data;
    }

    private function simpanJadwal(Dokter $dokter, Request $request): void
    {
        JadwalDokter::where('id_dokter', $dokter->id_dokter)->delete();
        foreach ((array) $request->input('jadwal', []) as $j) {
            JadwalDokter::create([
                'id_dokter' => $dokter->id_dokter,
                'id_poli' => $j['id_poli'],
                'hari' => $j['hari'],
                'jam_mulai' => $j['jam_mulai'],
                'jam_selesai' => $j['jam_selesai'],
                'kuota' => (int) ($j['kuota'] ?? 0),
            ]);
        }
    }
}
