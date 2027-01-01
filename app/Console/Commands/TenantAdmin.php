<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Setheader;
use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Akun pemilik pertama untuk klinik baru: database yang baru di-migrate belum punya akun sama sekali. */
class TenantAdmin extends Command
{
    protected $signature = 'tenant:admin
                            {klinik : Kunci klinik di config/tenants.php}
                            {--vendor : Tandai sebagai akun vendor MySIFA (bisa membuka Pengaturan Fitur)}';

    protected $description = 'Buat akun pemilik pertama untuk satu klinik';

    /** Kolom fillable yang bukan centang menu. */
    private const BUKAN_MENU = ['username', 'password', 'nama_lengkap', 'no_telp', 'foto', 'akses_level', 'blokir', 'nama_bank', 'rekening_bank', 'mysifa'];

    public function handle(): int
    {
        $kunci = $this->argument('klinik');
        if (! isset(Tenant::daftar()[$kunci])) {
            $this->error("Klinik [{$kunci}] tidak ada di config/tenants.php.");

            return self::FAILURE;
        }
        Tenant::aktifkan($kunci);
        $this->info(Tenant::aktif()['nama'] . ' (database ' . DB::getDatabaseName() . ')');

        $username = trim((string) $this->ask('Username login'));
        if ($username === '' || Admin::where('username', $username)->exists()) {
            $this->error($username === '' ? 'Username wajib diisi.' : "Username [{$username}] sudah dipakai di klinik ini.");

            return self::FAILURE;
        }
        $nama = trim((string) $this->ask('Nama lengkap'));
        $telp = trim((string) $this->ask('No. telp', '-'));
        $password = (string) $this->secret('Password (min. 8 karakter, tidak tampil saat diketik)');
        if (strlen($password) < 8 || $password !== (string) $this->secret('Ulangi password')) {
            $this->error('Password kurang dari 8 karakter atau tidak sama.');

            return self::FAILURE;
        }

        $admin = new Admin;
        $data = [
            'username' => $username, 'password' => $password, 'nama_lengkap' => $nama ?: $username, 'no_telp' => $telp ?: '-',
            'akses_level' => 'pemilik', 'blokir' => 'N', 'mysifa' => $this->option('vendor') ? 'Y' : 'N',
        ];
        foreach (array_diff($admin->getFillable(), self::BUKAN_MENU) as $menu) {
            $data[$menu] = 'Y';
        }
        $admin->forceFill($data)->save();
        $this->info("Akun pemilik [{$username}] dibuat dengan semua menu aktif.");

        if (! Setheader::query()->exists()) {
            DB::table('setheader')->insert(['satu' => Tenant::aktif()['nama'], 'empatbelas' => 0, 'logo' => '', 'tandatangan' => '', 'capapotek' => '']);
            $this->info('Lengkapi identitas klinik di Data Master > Pengaturan.');
        }

        return self::SUCCESS;
    }
}
