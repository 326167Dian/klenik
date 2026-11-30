<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MODUL KLINIK - TAHAP 1: PENDAFTARAN
 *  - admin.akses_level + 'dokter', 'perawat'
 *  - poli, dokter, jadwal_dokter, pasien, kunjungan (+ nomor antrean per poli per hari)
 *  - flag menu: mpoli (Poli & Dokter), pendaftaran (Pasien & Pendaftaran), antrean (Antrean Poli)
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE admin MODIFY akses_level ENUM('pemilik','petugas','apoteker','dokter','perawat') NOT NULL DEFAULT 'petugas'");

        Schema::create('poli', function (Blueprint $table) {
            $table->increments('id_poli');
            $table->string('kd_poli', 10)->unique();
            $table->string('nm_poli', 100);
            // huruf awalan nomor antrean, mis. A -> A-001
            $table->string('kode_antrian', 3)->default('A');
            // depo farmasi yang melayani resep dari poli ini
            $table->unsignedInteger('id_lokasi_depo')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('dokter', function (Blueprint $table) {
            $table->increments('id_dokter');
            // akun login dokter (admin.akses_level = dokter); boleh kosong untuk dokter tamu
            $table->unsignedInteger('id_admin')->nullable()->unique();
            $table->string('nm_dokter', 100);
            $table->string('spesialisasi', 100)->nullable();
            $table->string('no_sip', 100)->nullable();
            $table->date('sip_sampai')->nullable();
            $table->string('no_str', 100)->nullable();
            $table->unsignedInteger('id_poli')->nullable();
            $table->string('tlp', 30)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('jadwal_dokter', function (Blueprint $table) {
            $table->increments('id_jadwal');
            $table->unsignedInteger('id_dokter');
            $table->unsignedInteger('id_poli');
            $table->unsignedTinyInteger('hari'); // 1 = Senin ... 7 = Minggu (ISO)
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedSmallInteger('kuota')->default(0); // 0 = tanpa batas

            $table->foreign('id_dokter')->references('id_dokter')->on('dokter')->cascadeOnDelete();
            $table->foreign('id_poli')->references('id_poli')->on('poli')->cascadeOnDelete();
        });

        Schema::create('pasien', function (Blueprint $table) {
            $table->increments('id_pasien');
            $table->string('no_rm', 20)->unique();
            $table->string('nik', 20)->nullable()->index();
            $table->string('nm_pasien', 100)->index();
            $table->enum('jk', ['L', 'P']);
            $table->string('tempat_lahir', 60)->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->string('gol_darah', 3)->nullable();
            $table->string('tlp', 30)->nullable();
            $table->string('alamat', 255)->nullable();
            $table->string('pekerjaan', 60)->nullable();
            $table->string('nm_penanggung', 100)->nullable();
            $table->string('alergi', 255)->nullable();
            $table->unsignedInteger('id_penjamin')->nullable();
            $table->string('no_kartu', 50)->nullable(); // no BPJS / no polis
            // tautan ke pelanggan (dipakai kasir lama)
            $table->unsignedInteger('id_pelanggan')->nullable();
            $table->unsignedInteger('id_admin')->nullable();
            $table->timestamps();
        });

        Schema::create('kunjungan', function (Blueprint $table) {
            $table->increments('id_kunjungan');
            $table->string('no_kunjungan', 30)->unique();
            $table->date('tgl_kunjungan');
            $table->unsignedInteger('id_pasien');
            $table->unsignedInteger('id_poli');
            $table->unsignedInteger('id_dokter')->nullable();
            $table->unsignedInteger('id_penjamin')->nullable();
            $table->string('no_kartu', 50)->nullable();
            $table->unsignedSmallInteger('no_antrian');
            $table->enum('jenis', ['baru', 'lama'])->default('lama');
            $table->string('keluhan', 255)->nullable();
            // alur: menunggu -> dipanggil -> diperiksa -> farmasi -> kasir -> selesai | batal
            $table->enum('status', ['menunggu', 'dipanggil', 'diperiksa', 'farmasi', 'kasir', 'selesai', 'batal'])->default('menunggu');
            $table->dateTime('waktu_daftar');
            $table->dateTime('waktu_panggil')->nullable();
            $table->dateTime('waktu_mulai_periksa')->nullable();
            $table->dateTime('waktu_selesai_periksa')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->string('alasan_batal', 255)->nullable();
            $table->unsignedInteger('id_admin_daftar');
            $table->timestamps();

            $table->unique(['tgl_kunjungan', 'id_poli', 'no_antrian'], 'uq_kunjungan_antrian');
            $table->index(['tgl_kunjungan', 'status'], 'idx_kunjungan_tgl_status');
            $table->foreign('id_pasien')->references('id_pasien')->on('pasien')->restrictOnDelete();
            $table->foreign('id_poli')->references('id_poli')->on('poli')->restrictOnDelete();
        });

        // Poli bawaan, dilayani depo farmasi default keluar (FRJ).
        DB::table('poli')->insert([
            'kd_poli' => 'UMUM', 'nm_poli' => 'Poli Umum', 'kode_antrian' => 'A',
            'id_lokasi_depo' => DB::table('lokasi')->where('default_keluar', true)->value('id_lokasi'),
            'aktif' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        Schema::table('admin', function (Blueprint $table) {
            $table->string('mpoli', 1)->default('N')->after('bhp');
            $table->string('pendaftaran', 1)->default('N')->after('mpoli');
            $table->string('antrean', 1)->default('N')->after('pendaftaran');
        });
        DB::table('admin')->where('akses_level', 'pemilik')->update(['mpoli' => 'Y', 'pendaftaran' => 'Y', 'antrean' => 'Y']);
        DB::table('admin')->whereIn('akses_level', ['apoteker'])->update(['pendaftaran' => 'Y', 'antrean' => 'Y']);
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn(['mpoli', 'pendaftaran', 'antrean']);
        });
        Schema::dropIfExists('kunjungan');
        Schema::dropIfExists('pasien');
        Schema::dropIfExists('jadwal_dokter');
        Schema::dropIfExists('dokter');
        Schema::dropIfExists('poli');

        DB::table('admin')->whereIn('akses_level', ['dokter', 'perawat'])->update(['akses_level' => 'petugas']);
        DB::statement("ALTER TABLE admin MODIFY akses_level ENUM('pemilik','petugas','apoteker') NOT NULL DEFAULT 'petugas'");
    }
};
