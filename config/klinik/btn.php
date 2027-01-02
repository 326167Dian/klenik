<?php

/*
|--------------------------------------------------------------------------
| Profil Klinik BTN Medical Center (halaman depan "/" dan tutorial)
|--------------------------------------------------------------------------
|
| Semua teks halaman depan diambil dari file ini (nama, alamat, telepon,
| layanan, jadwal dokter). Nomor WhatsApp ditulis format internasional
| tanpa "+" (62813...). Foto ada di public/images/klinik/btn.
|
*/

return [
    // false: alamat & telepon selalu dari file ini, bukan dari menu Profil Perusahaan.
    'identitas_dari_aplikasi' => false,

    'seo' => [
        'judul' => 'Klinik BTN Medical Center — Klinik Pratama Rawat Inap, IGD 24 Jam Subah Batang',
        'deskripsi' => 'Klinik BTN Medical Center, Klinik Pratama Rawat Inap di Kemiri Timur, Subah, Batang: IGD 24 jam, rawat inap, poli umum, poli gigi, kebidanan & persalinan, spesialis kandungan, penyakit dalam & anak, laboratorium, khitan, farmasi, ambulans.',
        'gambar' => 'btn-tampak-depan.jpg',
        'provinsi' => 'Jawa Tengah',
        'schema' => [
            'medicalSpecialty' => ['PrimaryCare', 'Emergency', 'Dentistry', 'Obstetric', 'InternalMedicine'],
            'openingHours' => 'Mo-Su 00:00-23:59',
        ],
    ],

    // Nama & keterangan yang tampil di halaman tutorial; screenshot di resources/tutorial/btn
    'tutorial' => [
        'nama' => 'Klinik BTN',
        'nama_lengkap' => 'Klinik BTN Medical Center',
        'contoh_nama' => 'KLINIK BTN MEDICAL CENTER',
        'contoh_apoteker' => 'apt. Agus Wahyudi, S.Farm',
        'catatan_data' => 'Data ini tersimpan di aplikasi online sehingga bisa dicari dengan kata CONTOH.',
        'catatan_gambar' => 'Screenshot diambil 22 Desember 2026.',
    ],

    'nama' => 'Klinik BTN Medical Center',
    'jenis' => 'Klinik Pratama Rawat Inap',
    'tagline' => 'IGD 24 Jam · Rawat Inap · Poli Umum, Gigi & Spesialis',
    'semboyan' => 'Klinik BTN "CEGAT" — Cepat, Tanggap, Akurat',
    'no_sertifikat' => '02202066828520007',
    'alamat' => 'Jl. Kemiri Timur No. 06 RT 01/RW 03, Ds. Kemiri Timur, Kec. Subah, Kab. Batang, Jawa Tengah 51262',
    'kota' => 'Subah, Batang',
    // Koordinat dari Google Maps "Klinik BTN Medical Center"
    'maps_query' => '-6.9591878,109.9114145',
    'maps_link' => 'https://www.google.com/maps/search/?api=1&query=Klinik+BTN+Medical+Center+Subah+Batang',

    'wa_klinik' => '6281350000180',
    'telepon_tampil' => '0813-5000-0180',
    'instagram' => 'https://www.instagram.com/klinikbtn/',
    'tiktok' => 'https://www.tiktok.com/@klinikbtn',

    'pemilik' => ['nama' => 'dr. Miftakhul Huda, M.H., IVO-K', 'peran' => 'Pemilik & Dokter Umum'],
    'apoteker' => ['nama' => 'apt. Agus Wahyudi, S.Farm', 'peran' => 'Apoteker Penanggung Jawab', 'sipa' => 'NR 33252604003011'],

    'jam_buka' => [
        ['IGD', '24 jam, setiap hari'],
        ['Rawat Inap', '24 jam, setiap hari'],
        ['Poli Umum', 'Setiap hari, 24 jam (3 shift dokter)'],
        ['Poli Gigi', 'Setiap hari 16.00 – 20.00'],
        ['Poli Spesialis', 'Sesuai jadwal dokter (lihat Jadwal Dokter)'],
    ],

    // Dari brosur "Jadwal Praktek Dokter" Klinik BTN — mohon dicek ulang bila ada perubahan
    'jadwal_dokter' => [
        ['poli' => 'Poli Umum & IGD', 'dokter' => [
            ['dr. Septi Ali', 'Senin – Ahad', '07.00 – 14.00'],
            ['dr. Miftakhul Huda, M.H.', 'Senin – Ahad', '16.00 – 22.00'],
            ['dr. Evan Rifkian', 'Senin – Ahad', '22.00 – 07.00'],
        ]],
        ['poli' => 'Poli USG', 'dokter' => [
            ['dr. Trianti Yunita', 'Senin, Rabu, Sabtu', '14.30 – 16.00'],
        ]],
        ['poli' => 'Poli Kandungan (Obgyn)', 'dokter' => [
            ['dr. Jonny Wijaya, Sp.OG', 'Senin, Selasa, Jumat', '16.00 – 18.00'],
        ]],
        ['poli' => 'Poli Gigi', 'dokter' => [
            ['drg. Nufsi Egi', 'Senin – Jumat', '16.00 – 20.00'],
            ['drg. Arinta Kusuma', 'Sabtu & Ahad', '16.00 – 20.00'],
        ]],
        ['poli' => 'Poli Penyakit Dalam', 'dokter' => [
            ['dr. Putra, Sp.PD', 'Jumat', '13.00 – 16.00'],
            ['', 'Sabtu', '11.00 – 20.00'],
            ['', 'Ahad', '09.00 – 15.00'],
        ]],
    ],

    'layanan' => [
        ['ikon' => 'pulse', 'judul' => 'IGD 24 Jam', 'teks' => 'Penanganan gawat darurat setiap saat, siang dan malam, termasuk hari libur.'],
        ['ikon' => 'bed', 'judul' => 'Rawat Inap', 'teks' => 'Perawatan inap dengan pemantauan dokter dan perawat selama 24 jam.'],
        ['ikon' => 'stethoscope', 'judul' => 'Poli Umum', 'teks' => 'Pemeriksaan dan pengobatan anak & dewasa, bedah minor, nebulizer, dan fisioterapi.'],
        ['ikon' => 'tooth', 'judul' => 'Poli Gigi', 'teks' => 'Pemeriksaan dan perawatan gigi oleh dokter gigi setiap hari.'],
        ['ikon' => 'baby', 'judul' => 'Kebidanan, KB & Persalinan', 'teks' => 'Pemeriksaan kehamilan, USG, layanan KB, dan pertolongan persalinan.'],
        ['ikon' => 'heart', 'judul' => 'Poli Spesialis', 'teks' => 'Spesialis Kandungan, Spesialis Penyakit Dalam, dan Spesialis Anak.'],
        ['ikon' => 'flask', 'judul' => 'Penunjang Medis', 'teks' => 'Laboratorium, USG, dan rekam jantung (EKG).'],
        ['ikon' => 'shield', 'judul' => 'Khitan Center', 'teks' => 'Khitan modern untuk anak hingga dewasa.'],
        ['ikon' => 'pill', 'judul' => 'Farmasi / Klinik', 'teks' => 'Obat sesuai resep dokter, dilayani oleh apoteker.'],
        ['ikon' => 'ambulance', 'judul' => 'Home Care & Ambulans', 'teks' => 'Layanan perawatan di rumah dan ambulans siaga untuk rujukan.'],
    ],

    'keunggulan' => [
        ['judul' => 'Cepat', 'teks' => 'IGD dan dokter jaga siap 24 jam — tidak perlu menunggu jam praktik.'],
        ['judul' => 'Tanggap', 'teks' => 'Tenaga medis sigap menangani pasien gawat darurat maupun rawat inap.'],
        ['judul' => 'Akurat', 'teks' => 'Didukung laboratorium, USG, dan rekam jantung untuk diagnosis yang tepat.'],
        ['judul' => 'Dokter Spesialis', 'teks' => 'Spesialis kandungan, penyakit dalam, dan anak praktik di klinik.'],
        ['judul' => 'Satu Atap', 'teks' => 'Berobat, periksa penunjang, rawat inap, hingga ambil obat di satu tempat.'],
    ],

    'galeri' => [
        ['btn-tampak-depan.jpg', 'Gedung Klinik BTN Medical Center'],
        ['btn-lobi.jpg', 'Lobi & meja pendaftaran'],
        ['btn-igd-malam.jpg', 'Pintu masuk IGD — buka 24 jam'],
        ['btn-ruang-tunggu.jpg', 'Ruang tunggu pasien & instalasi farmasi'],
        ['btn-ruang-periksa.jpg', 'Ruang periksa dokter'],
        ['btn-selasar.jpg', 'Selasar dan halaman klinik'],
    ],
];
