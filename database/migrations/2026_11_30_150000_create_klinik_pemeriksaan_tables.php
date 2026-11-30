<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MODUL KLINIK - TAHAP 2: PEMERIKSAAN DOKTER & E-RESEP
 *  - icd10, tindakan (master)
 *  - pemeriksaan (TTV + SOAP), pemeriksaan_diagnosa, pemeriksaan_tindakan
 *  - resep, resep_racikan, resep_detail
 *  - flag menu: pemeriksaan, mklinis (Tindakan & Diagnosa)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('icd10', function (Blueprint $table) {
            $table->string('kode', 10)->primary();
            $table->string('nama', 255);
            $table->string('nama_en', 255)->nullable();
            $table->boolean('aktif')->default(true);
            $table->index('nama', 'idx_icd10_nama');
        });

        Schema::create('tindakan', function (Blueprint $table) {
            $table->increments('id_tindakan');
            $table->string('kd_tindakan', 20)->unique();
            $table->string('nm_tindakan', 150);
            $table->enum('kategori', ['konsultasi', 'tindakan', 'laboratorium', 'lainnya'])->default('tindakan');
            $table->double('tarif')->default(0);
            $table->double('jasa_medis')->default(0); // bagian tarif untuk dokter/perawat
            $table->unsignedInteger('id_paket_bhp')->nullable();
            $table->string('kode_icd9', 10)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('pemeriksaan', function (Blueprint $table) {
            $table->increments('id_pemeriksaan');
            $table->unsignedInteger('id_kunjungan')->unique();
            $table->unsignedInteger('id_pasien');
            $table->unsignedInteger('id_dokter')->nullable();
            // Tanda-tanda vital
            $table->unsignedSmallInteger('td_sistol')->nullable();
            $table->unsignedSmallInteger('td_diastol')->nullable();
            $table->unsignedSmallInteger('nadi')->nullable();
            $table->unsignedSmallInteger('rr')->nullable();
            $table->decimal('suhu', 4, 1)->nullable();
            $table->unsignedTinyInteger('spo2')->nullable();
            $table->decimal('bb', 5, 1)->nullable();
            $table->decimal('tb', 5, 1)->nullable();
            $table->decimal('lingkar_perut', 5, 1)->nullable();
            $table->unsignedInteger('id_admin_ttv')->nullable();
            $table->dateTime('waktu_ttv')->nullable();
            // SOAP
            $table->text('subjektif')->nullable();
            $table->text('objektif')->nullable();
            $table->text('asesmen')->nullable();
            $table->text('plan')->nullable();
            $table->text('edukasi')->nullable();
            // Tindak lanjut
            $table->enum('status_pulang', ['pulang', 'kontrol', 'rujuk', 'rawat_inap'])->default('pulang');
            $table->date('tgl_kontrol')->nullable();
            $table->string('rujuk_ke', 150)->nullable();
            $table->boolean('selesai')->default(false);
            $table->dateTime('waktu_selesai')->nullable();
            $table->timestamps();

            $table->foreign('id_kunjungan')->references('id_kunjungan')->on('kunjungan')->cascadeOnDelete();
            $table->index('id_pasien', 'idx_pemeriksaan_pasien');
        });

        Schema::create('pemeriksaan_diagnosa', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_pemeriksaan');
            $table->string('kode_icd', 10);
            $table->string('nm_diagnosa', 255);
            $table->enum('jenis', ['primer', 'sekunder'])->default('primer');
            $table->enum('kasus', ['baru', 'lama'])->default('baru');

            $table->foreign('id_pemeriksaan')->references('id_pemeriksaan')->on('pemeriksaan')->cascadeOnDelete();
            $table->index('kode_icd', 'idx_pdiag_kode');
        });

        Schema::create('pemeriksaan_tindakan', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_pemeriksaan');
            $table->unsignedInteger('id_tindakan');
            $table->string('nm_tindakan', 150);
            $table->double('qty')->default(1);
            $table->double('tarif')->default(0);
            $table->double('subtotal')->default(0);
            $table->string('keterangan', 255)->nullable();

            $table->foreign('id_pemeriksaan')->references('id_pemeriksaan')->on('pemeriksaan')->cascadeOnDelete();
        });

        Schema::create('resep', function (Blueprint $table) {
            $table->increments('id_resep');
            $table->string('no_resep', 30)->unique();
            $table->unsignedInteger('id_kunjungan');
            $table->unsignedInteger('id_pemeriksaan');
            $table->unsignedInteger('id_pasien');
            $table->unsignedInteger('id_dokter');
            $table->unsignedInteger('id_lokasi_depo')->nullable();
            $table->unsignedInteger('id_penjamin')->nullable();
            $table->dateTime('tgl_resep');
            // draft -> dikirim (ke farmasi) -> ditelaah -> disiapkan -> diserahkan | batal
            $table->enum('status', ['draft', 'dikirim', 'ditelaah', 'disiapkan', 'diserahkan', 'batal'])->default('draft');
            $table->string('catatan_dokter', 255)->nullable();
            $table->timestamps();

            $table->unique('id_pemeriksaan', 'uq_resep_pemeriksaan');
            $table->index(['status', 'tgl_resep'], 'idx_resep_status_tgl');
        });

        Schema::create('resep_racikan', function (Blueprint $table) {
            $table->increments('id_racikan');
            $table->unsignedInteger('id_resep');
            $table->string('nm_racikan', 100);
            $table->enum('bentuk', ['puyer', 'kapsul', 'salep', 'sirup', 'lainnya'])->default('puyer');
            $table->unsignedSmallInteger('jumlah');
            $table->string('signa', 100);
            $table->string('aturan', 100)->nullable();

            $table->foreign('id_resep')->references('id_resep')->on('resep')->cascadeOnDelete();
        });

        Schema::create('resep_detail', function (Blueprint $table) {
            $table->increments('id_resep_detail');
            $table->unsignedInteger('id_resep');
            $table->unsignedInteger('id_racikan')->nullable(); // null = obat jadi (non racik)
            $table->string('kd_barang', 50);
            $table->string('nm_barang', 100);
            $table->string('satuan', 30)->nullable();
            $table->double('qty');
            $table->string('signa', 100)->nullable();   // non racik: mis. 3x1
            $table->string('aturan', 100)->nullable();  // mis. sesudah makan
            $table->double('harga')->default(0);        // harga per penjamin saat diresepkan
            $table->double('subtotal')->default(0);

            $table->foreign('id_resep')->references('id_resep')->on('resep')->cascadeOnDelete();
            $table->index('kd_barang', 'idx_resep_detail_barang');
        });

        Schema::table('admin', function (Blueprint $table) {
            $table->string('pemeriksaan', 1)->default('N')->after('antrean');
            $table->string('mklinis', 1)->default('N')->after('pemeriksaan');
        });
        DB::table('admin')->where('akses_level', 'pemilik')->update(['pemeriksaan' => 'Y', 'mklinis' => 'Y']);
        DB::table('admin')->whereIn('akses_level', ['dokter', 'perawat'])->update(['pemeriksaan' => 'Y', 'antrean' => 'Y']);

        $this->seedIcd10();
        $this->seedTindakan();
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn(['pemeriksaan', 'mklinis']);
        });
        foreach (['resep_detail', 'resep_racikan', 'resep', 'pemeriksaan_tindakan', 'pemeriksaan_diagnosa', 'pemeriksaan', 'tindakan', 'icd10'] as $t) {
            Schema::dropIfExists($t);
        }
    }

    /** Diagnosa yang paling sering di FKTP. Daftar lengkap bisa diimpor dari CSV di menu Tindakan & Diagnosa. */
    private function seedIcd10(): void
    {
        $data = [
            ['A01.0', 'Demam tifoid'], ['A09', 'Diare dan gastroenteritis yang diduga infeksi'], ['A15.0', 'Tuberkulosis paru, terkonfirmasi BTA'],
            ['A16.2', 'Tuberkulosis paru tanpa konfirmasi bakteriologis'], ['A90', 'Demam dengue'], ['A91', 'Demam berdarah dengue'],
            ['B00.9', 'Infeksi herpes simpleks'], ['B01.9', 'Varisela (cacar air) tanpa komplikasi'], ['B02.9', 'Herpes zoster tanpa komplikasi'],
            ['B35.4', 'Tinea korporis'], ['B35.6', 'Tinea kruris'], ['B36.0', 'Pitiriasis versikolor (panu)'], ['B37.0', 'Kandidiasis oral'],
            ['B54', 'Malaria, tidak spesifik'], ['B86', 'Skabies'], ['D64.9', 'Anemia, tidak spesifik'],
            ['E03.9', 'Hipotiroidisme, tidak spesifik'], ['E05.9', 'Tirotoksikosis (hipertiroid), tidak spesifik'],
            ['E11.9', 'Diabetes melitus tipe 2 tanpa komplikasi'], ['E78.5', 'Hiperlipidemia, tidak spesifik'], ['E79.0', 'Hiperurisemia tanpa gejala'],
            ['F32.9', 'Episode depresif, tidak spesifik'], ['F41.1', 'Gangguan cemas menyeluruh'], ['G43.9', 'Migren, tidak spesifik'],
            ['G44.2', 'Nyeri kepala tipe tegang (tension headache)'], ['G47.0', 'Insomnia'], ['H10.9', 'Konjungtivitis, tidak spesifik'],
            ['H61.2', 'Serumen obsturan'], ['H66.9', 'Otitis media, tidak spesifik'], ['H81.1', 'Vertigo posisional paroksismal jinak (BPPV)'],
            ['I10', 'Hipertensi esensial (primer)'], ['I25.9', 'Penyakit jantung iskemik kronik, tidak spesifik'], ['I50.9', 'Gagal jantung, tidak spesifik'],
            ['I63.9', 'Infark serebral (stroke), tidak spesifik'], ['J00', 'Nasofaringitis akut (common cold)'], ['J01.9', 'Sinusitis akut, tidak spesifik'],
            ['J02.9', 'Faringitis akut, tidak spesifik'], ['J03.9', 'Tonsilitis akut, tidak spesifik'], ['J06.9', 'Infeksi saluran pernapasan atas akut, tidak spesifik'],
            ['J18.9', 'Pneumonia, tidak spesifik'], ['J20.9', 'Bronkitis akut, tidak spesifik'], ['J30.4', 'Rinitis alergi, tidak spesifik'],
            ['J32.9', 'Sinusitis kronik, tidak spesifik'], ['J45.9', 'Asma, tidak spesifik'], ['K02.9', 'Karies gigi, tidak spesifik'],
            ['K04.0', 'Pulpitis'], ['K05.1', 'Gingivitis kronik'], ['K12.0', 'Stomatitis aftosa rekuren (sariawan)'],
            ['K21.9', 'Penyakit refluks gastroesofageal (GERD) tanpa esofagitis'], ['K29.7', 'Gastritis, tidak spesifik'], ['K30', 'Dispepsia fungsional'],
            ['K35.8', 'Apendisitis akut lainnya'], ['K59.0', 'Konstipasi'], ['L01.0', 'Impetigo'], ['L02.9', 'Abses kulit, furunkel dan karbunkel, tidak spesifik'],
            ['L20.9', 'Dermatitis atopik, tidak spesifik'], ['L23.9', 'Dermatitis kontak alergi, penyebab tidak spesifik'], ['L30.9', 'Dermatitis, tidak spesifik'],
            ['L50.9', 'Urtikaria, tidak spesifik'], ['M10.9', 'Gout, tidak spesifik'], ['M17.9', 'Osteoartritis lutut (gonartrosis), tidak spesifik'],
            ['M25.5', 'Nyeri sendi'], ['M54.5', 'Nyeri punggung bawah (low back pain)'], ['M79.1', 'Mialgia'],
            ['N18.9', 'Penyakit ginjal kronik, tidak spesifik'], ['N30.0', 'Sistitis akut'], ['N39.0', 'Infeksi saluran kemih, lokasi tidak spesifik'],
            ['N76.0', 'Vaginitis akut'], ['O21.0', 'Hiperemesis gravidarum ringan'], ['R05', 'Batuk'], ['R10.4', 'Nyeri perut lainnya dan tidak spesifik'],
            ['R11', 'Mual dan muntah'], ['R42', 'Pusing (dizziness)'], ['R50.9', 'Demam, tidak spesifik'], ['R51', 'Nyeri kepala'],
            ['T14.1', 'Luka terbuka, regio tubuh tidak spesifik'], ['T30.0', 'Luka bakar, regio tubuh dan derajat tidak spesifik'],
            ['T78.4', 'Alergi, tidak spesifik'], ['Z00.0', 'Pemeriksaan kesehatan umum'], ['Z30.0', 'Konseling dan nasihat umum kontrasepsi'],
            ['Z34.9', 'Pengawasan kehamilan normal, tidak spesifik'],
        ];

        DB::table('icd10')->insert(array_map(fn ($r) => ['kode' => $r[0], 'nama' => $r[1], 'aktif' => true], $data));
    }

    private function seedTindakan(): void
    {
        $now = now();
        $rows = [
            ['KONS-UM', 'Konsultasi Dokter Umum', 'konsultasi'],
            ['TND-LUKA', 'Rawat Luka Kecil', 'tindakan'],
            ['TND-JAHIT', 'Hecting / Jahit Luka', 'tindakan'],
            ['TND-NEBU', 'Nebulizer', 'tindakan'],
            ['TND-INJ', 'Injeksi', 'tindakan'],
            ['LAB-GDS', 'Cek Gula Darah Sewaktu', 'laboratorium'],
            ['LAB-AU', 'Cek Asam Urat', 'laboratorium'],
            ['LAB-CHOL', 'Cek Kolesterol Total', 'laboratorium'],
        ];
        DB::table('tindakan')->insert(array_map(fn ($r) => [
            'kd_tindakan' => $r[0], 'nm_tindakan' => $r[1], 'kategori' => $r[2], 'tarif' => 0, 'jasa_medis' => 0,
            'aktif' => true, 'created_at' => $now, 'updated_at' => $now,
        ], $rows));
    }
};
