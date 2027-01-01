<?php

namespace Tests\Feature;

use App\Support\Tenant;
use RuntimeException;
use Tests\TestCase;

/** Aturan pemisahan klinik. Tidak menyentuh database. */
class TenantTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['tenants' => [
            'a' => ['nama' => 'Klinik A', 'hosts' => ['a.test'], 'database' => 'db_a', 'username' => 'user_a', 'password' => 'pw_a', 'config' => ['hubqris.branch_code' => 'AAA']],
            'b' => ['nama' => 'Klinik B', 'hosts' => ['b.test', 'www.b.test'], 'database' => 'db_b', 'username' => null, 'password' => null],
            'kosong' => ['nama' => 'Klinik Kosong', 'hosts' => ['kosong.test'], 'database' => null],
        ], 'hubqris.branch_code' => 'AWAL', 'database.connections.mysql.username' => 'umum', 'database.connections.mysql.password' => 'pw_umum']);
    }

    public function test_domain_menentukan_klinik(): void
    {
        $this->assertSame('a', Tenant::kunciDariHost('A.test'));
        $this->assertSame('b', Tenant::kunciDariHost('www.b.test'));
        $this->assertNull(Tenant::kunciDariHost('x.a.test'));
    }

    public function test_domain_asing_ditolak(): void
    {
        $this->get('http://asing.test/')->assertNotFound();
        $this->assertNull(Tenant::kunci());
    }

    public function test_pengaturan_terpisah_dan_tidak_terbawa(): void
    {
        $lihat = ['database.connections.mysql.database', 'session.files', 'session.cookie', 'cache.prefix', 'cache.stores.file.path', 'filesystems.disks.public.root'];

        Tenant::aktifkan('a');
        $a = array_map(fn ($k) => config($k), $lihat);
        $this->assertSame(['user_a', 'pw_a', 'AAA'], [config('database.connections.mysql.username'), config('database.connections.mysql.password'), config('hubqris.branch_code')]);

        Tenant::aktifkan('b');
        $b = array_map(fn ($k) => config($k), $lihat);
        $this->assertSame(['umum', 'pw_umum', 'AWAL'], [config('database.connections.mysql.username'), config('database.connections.mysql.password'), config('hubqris.branch_code')]);

        foreach ($lihat as $i => $k) {
            $this->assertNotSame($a[$i], $b[$i], "{$k} sama untuk dua klinik");
        }
        $this->assertSame(1, substr_count(str_replace('\\', '/', config('session.files')), '/b'));
    }

    public function test_database_kosong_tidak_jatuh_ke_klinik_lain(): void
    {
        Tenant::aktifkan('a');
        try {
            Tenant::aktifkan('kosong');
            $this->fail('Seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('TENANT_KOSONG_DATABASE', $e->getMessage());
        }
        $this->assertSame('a', Tenant::kunci());
    }

    public function test_klinik_baru_memakai_tampilan_bawaan(): void
    {
        Tenant::aktifkan('b');
        $this->assertSame('klinik.bawaan.home', Tenant::view('home'));
        $this->assertSame('Klinik B', Tenant::profil()['tutorial']['nama']);
    }

    protected function tearDown(): void
    {
        foreach (['a', 'b'] as $k) {
            @rmdir(Tenant::folderBerkas($k));
            @rmdir(storage_path("framework/sessions/{$k}"));
            @rmdir(storage_path("framework/cache/data/{$k}"));
        }
        parent::tearDown();
    }
}
