<?php

namespace App\Http\Controllers;

use App\Models\Pasien;
use App\Models\Penjamin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Klinik > Pasien (module flag: pendaftaran).
 * Master pasien dengan No RM otomatis; setiap pasien ditautkan ke tabel pelanggan lama
 * supaya kasir lama tetap bisa menagih atas nama pasien.
 */
class InventoryPasienController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $pasien = Pasien::with('penjamin')
            ->withCount('kunjungan')
            ->when($q !== '', fn ($w) => $w->where(function ($x) use ($q) {
                $x->where('nm_pasien', 'like', "%{$q}%")
                    ->orWhere('no_rm', 'like', "%{$q}%")
                    ->orWhere('nik', 'like', "{$q}%")
                    ->orWhere('no_kartu', 'like', "{$q}%")
                    ->orWhere('tlp', 'like', "%{$q}%");
            }))
            ->orderByDesc('id_pasien')
            ->paginate(25)
            ->withQueryString();

        return view('inventory.klinik.pasien.index', ['judul' => 'Inventory', 'pasien' => $pasien, 'q' => $q]);
    }

    /** Pencarian cepat untuk form pendaftaran (JSON). */
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $rows = Pasien::with('penjamin')
            ->where(function ($x) use ($q) {
                $x->where('nm_pasien', 'like', "%{$q}%")->orWhere('no_rm', 'like', "%{$q}%")
                    ->orWhere('nik', 'like', "{$q}%")->orWhere('no_kartu', 'like', "{$q}%")->orWhere('tlp', 'like', "%{$q}%");
            })
            ->orderBy('nm_pasien')->limit(20)->get();

        return response()->json($rows->map(fn ($p) => [
            'id_pasien' => $p->id_pasien,
            'no_rm' => $p->no_rm,
            'nm_pasien' => $p->nm_pasien,
            'nik' => $p->nik,
            'jk' => $p->jk,
            'umur' => $p->umur(),
            'tgl_lahir' => optional($p->tgl_lahir)->format('d-m-Y'),
            'alamat' => $p->alamat,
            'tlp' => $p->tlp,
            'alergi' => $p->alergi,
            'id_penjamin' => $p->id_penjamin,
            'nm_penjamin' => $p->penjamin->nm_penjamin ?? null,
            'no_kartu' => $p->no_kartu,
            'kunjungan_terakhir' => optional($p->kunjungan()->first())->tgl_kunjungan?->format('d-m-Y'),
        ]));
    }

    public function create(Request $request)
    {
        return view('inventory.klinik.pasien.form', [
            'judul' => 'Inventory',
            'pasien' => new Pasien(['jk' => 'L', 'id_penjamin' => Penjamin::where('kd_penjamin', 'UMUM')->value('id_penjamin')]),
            'penjamin' => Penjamin::aktif()->orderBy('id_penjamin')->get(),
            'kembaliKe' => $request->query('kembali'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $pasien = DB::transaction(function () use ($data) {
            $data['no_rm'] = Pasien::noRmBaru();
            $data['id_admin'] = Auth::guard('admin')->id();
            $data['id_pelanggan'] = $this->buatPelanggan($data);

            return Pasien::create($data);
        });

        if ($request->query('kembali') === 'pendaftaran' || $request->input('kembali') === 'pendaftaran') {
            return redirect()->route('inventory.pendaftaran.create', ['pasien' => $pasien->id_pasien])
                ->with('success', "Pasien baru {$pasien->nm_pasien} (RM {$pasien->no_rm}) tersimpan. Lanjutkan pendaftaran kunjungan.");
        }

        return redirect()->route('inventory.pasien.show', $pasien->id_pasien)
            ->with('success', "Pasien {$pasien->nm_pasien} tersimpan dengan No RM {$pasien->no_rm}.");
    }

    public function show(Pasien $pasien)
    {
        $pasien->load(['penjamin', 'kunjungan.poli', 'kunjungan.dokter', 'kunjungan.penjamin']);

        return view('inventory.klinik.pasien.show', ['judul' => 'Inventory', 'p' => $pasien]);
    }

    public function edit(Pasien $pasien)
    {
        return view('inventory.klinik.pasien.form', [
            'judul' => 'Inventory',
            'pasien' => $pasien,
            'penjamin' => Penjamin::aktif()->orderBy('id_penjamin')->get(),
            'kembaliKe' => null,
        ]);
    }

    public function update(Request $request, Pasien $pasien)
    {
        $data = $this->validasi($request, $pasien);

        DB::transaction(function () use ($pasien, $data) {
            $pasien->update($data);
            if ($pasien->id_pelanggan) {
                DB::table('pelanggan')->where('id_pelanggan', $pasien->id_pelanggan)->update($this->dataPelanggan($data + ['no_rm' => $pasien->no_rm]));
            } else {
                $pasien->update(['id_pelanggan' => $this->buatPelanggan($data + ['no_rm' => $pasien->no_rm])]);
            }
        });

        return redirect()->route('inventory.pasien.show', $pasien->id_pasien)->with('success', 'Data pasien diperbarui.');
    }

    /** Cetak kartu berobat (ukuran kartu nama). */
    public function kartu(Pasien $pasien)
    {
        return view('inventory.klinik.pasien.kartu', ['p' => $pasien, 'header' => DB::table('setheader')->first()]);
    }

    private function validasi(Request $request, ?Pasien $pasien = null): array
    {
        return $request->validate([
            'nik' => ['nullable', 'digits:16', Rule::unique('pasien', 'nik')->ignore($pasien?->id_pasien, 'id_pasien')],
            'nm_pasien' => 'required|string|max:100',
            'jk' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:60',
            'tgl_lahir' => 'nullable|date|before_or_equal:today',
            'gol_darah' => 'nullable|in:A,B,AB,O,A+,A-,B+,B-,AB+,AB-,O+,O-',
            'tlp' => 'nullable|string|max:30',
            'alamat' => 'nullable|string|max:255',
            'pekerjaan' => 'nullable|string|max:60',
            'nm_penanggung' => 'nullable|string|max:100',
            'alergi' => 'nullable|string|max:255',
            'catatan' => 'nullable|string|max:500',
            'id_penjamin' => 'nullable|exists:penjamin,id_penjamin',
            'no_kartu' => 'nullable|string|max:50',
        ], [
            'nik.digits' => 'NIK harus 16 digit.',
            'nik.unique' => 'NIK ini sudah terdaftar sebagai pasien lain.',
        ]);
    }

    private function buatPelanggan(array $data): int
    {
        return (int) DB::table('pelanggan')->insertGetId($this->dataPelanggan($data) + ['unit' => 1, 'total_poin' => 0]);
    }

    private function dataPelanggan(array $data): array
    {
        return [
            'nm_pelanggan' => mb_substr($data['nm_pasien'], 0, 100),
            'jenis_kelamin' => ($data['jk'] ?? 'L') === 'P' ? 'WANITA' : 'PRIA',
            'tanggal_lahir' => $data['tgl_lahir'] ?? null,
            'tlp_pelanggan' => mb_substr($data['tlp'] ?? '', 0, 30),
            'alamat_pelanggan' => $data['alamat'] ?? '',
            'ket_pelanggan' => 'Pasien klinik' . (isset($data['no_rm']) ? ' RM ' . $data['no_rm'] : ''),
        ];
    }
}
