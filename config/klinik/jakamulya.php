<?php

/*
|--------------------------------------------------------------------------
| Profil Klinik Jaka Mulya (halaman depan "/" dan tutorial)
|--------------------------------------------------------------------------
|
| Data yang tampil di halaman depan klinik. Nama, alamat & telepon diambil
| dari Company Setting bila sudah diisi; nilai di bawah dipakai sebagai cadangan.
| Foto ada di public/images/klinik/jakamulya.
| Nomor WhatsApp ditulis format internasional tanpa "+" (62812...).
|
*/

return [
    // true: alamat & telepon mengikuti menu Profil Perusahaan di aplikasi, nilai di file ini hanya cadangan.
    'identitas_dari_aplikasi' => true,

    'seo' => [
        'judul' => 'Klinik Jakamulya Bekasi — Klinik Umum, Gigi & Diva Skincare',
        'deskripsi' => 'Klinik Jakamulya di Jaka Mulya, Bekasi Selatan: klinik umum, poli gigi, laboratorium, sunat center, KB, dan perawatan kecantikan Diva Skincare oleh dokter. Buat janji via WhatsApp.',
        'gambar' => 'tampak-depan.jpg',
        'provinsi' => 'Jawa Barat',
        'schema' => ['medicalSpecialty' => ['PrimaryCare', 'Dentistry', 'Dermatology']],
    ],

    // Nama & keterangan yang tampil di halaman tutorial; screenshot di resources/tutorial/jakamulya
    'tutorial' => [
        'nama' => 'Klinik Jaka Mulya',
        'nama_lengkap' => 'Klinik Jaka Mulya',
        'contoh_nama' => 'KLINIK JAKA MULYA & DIVA SKIN CARE',
        'contoh_apoteker' => 'apt. Ahmad Nurdiansyah, S.Si',
        'catatan_data' => 'Data ini tidak otomatis tersedia di aplikasi. Anda bisa memasukkannya sendiri sebagai latihan; nomor dokumen akan mengikuti tanggal dan urutan input Anda.',
        'catatan_gambar' => 'Screenshot memakai data latihan (Desember 2026), jadi isi daftar di aplikasi Anda bisa berbeda.',
    ],

    'nama' => 'Klinik Jakamulya',
    'tagline' => 'Klinik Umum · Gigi · Laboratorium · Kecantikan',
    'alamat' => 'Jl. Cikunir Raya No. 29 RT 01/02, Jaka Mulya, Bekasi Selatan, Kota Bekasi 17146',
    'maps_query' => 'Klinik Jakamulya, Jl. Cikunir Raya No.29, Jaka Mulya, Bekasi Selatan',

    'wa_klinik' => '6281298798260',       // informasi pelayanan klinik & poli gigi
    'wa_diva' => '6281289277647',    // Diva Skincare
    'telepon_tampil' => '0812 9879 8260',
    'instagram_diva' => 'https://www.instagram.com/diva_skincare12/',

    'jam_buka' => [
        ['Klinik Umum', 'Senin – Sabtu: pagi 08.00 – 11.00 · sore 16.00 – 21.00'],
        ['', 'Minggu: sore 16.00 – 21.00'],
        ['Poli Gigi', 'Senin – Jumat 16.30 – 21.00'],
        ['', 'Sabtu 10.00 – 14.00 · Minggu 16.30 – 21.00'],
        ['Diva Skincare', 'Dengan janji temu via WhatsApp'],
    ],

    // Dipakai bila data dokter di aplikasi (menu Dokter) belum diisi
    'dokter_cadangan' => [
        ['nama' => 'dr. Agus Supriatna', 'peran' => 'Dokter Umum · Diva Skincare'],
        ['nama' => 'dr. Ika Febriyanti', 'peran' => 'Dokter Umum · Diva Skincare'],
    ],

    'layanan' => [
        ['ikon' => 'stethoscope', 'judul' => 'Klinik Umum', 'teks' => 'Pemeriksaan dan pengobatan anak & dewasa, operasi kecil, serta suntik vitamin.'],
        ['ikon' => 'tooth', 'judul' => 'Poli Gigi', 'teks' => 'Pemeriksaan dan perawatan gigi oleh dokter gigi, setiap hari sesuai jadwal praktik.'],
        ['ikon' => 'flask', 'judul' => 'Laboratorium', 'teks' => 'Cek kolesterol, asam urat, gula darah, tes kehamilan, dan tes narkoba.'],
        ['ikon' => 'shield', 'judul' => 'Sunat Center', 'teks' => 'Khitan bayi, anak, dewasa — metode laser, manual & smart klamp, tersedia home care.'],
        ['ikon' => 'heart', 'judul' => 'Keluarga Berencana', 'teks' => 'Konsultasi dan layanan KB yang aman bersama tenaga kesehatan.'],
        ['ikon' => 'sparkle', 'judul' => 'Klinik Kecantikan', 'teks' => 'Perawatan wajah & tubuh di Diva Skincare, ditangani langsung oleh dokter.'],
    ],

    // Kelompok perawatan Diva Skincare (dari daftar perawatan resmi Diva)
    'diva_program' => [
        [
            'judul' => 'Clear', 'sub' => 'Kulit bersih & bebas jerawat', 'foto' => 'diva-perawatan.jpg',
            'item' => ['Facial Acne / Jerawat', 'Detox Wajah', 'Facial Micro PDT', 'Oxy Serum', 'Totok Aura'],
        ],
        [
            'judul' => 'Glow', 'sub' => 'Wajah cerah & bercahaya', 'foto' => 'diva-led.jpg',
            'item' => ['Facial Whitening', 'Facial Vitamin C', 'Facial Gold', 'Micro Glowing', 'Injeksi Vitamin C'],
        ],
        [
            'judul' => 'Renew', 'sub' => 'Peremajaan & anti aging', 'foto' => 'diva-masker.jpg',
            'item' => ['Facial Anti Aging', 'Peeling Wajah', 'Microdermabrasi', 'Dermapen + Serum', 'PRP + Dermaroller', 'Messo Non Needle'],
        ],
        [
            'judul' => 'Body', 'sub' => 'Perawatan tubuh', 'foto' => 'diva-ruang.jpg',
            'item' => ['Peeling Tangan & Kaki', 'Waxing Ketiak, Tangan & Kaki', 'Lulur & Massage Badan', 'Oxy ZetPeel'],
        ],
    ],

    'keunggulan' => [
        ['judul' => 'Ditangani Dokter', 'teks' => 'Setiap perawatan dirancang dan diawasi langsung oleh dokter.'],
        ['judul' => 'Konsultasi Gratis', 'teks' => 'Konsultasi dokter gratis sebelum memulai perawatan kecantikan.'],
        ['judul' => 'Aman & Higienis', 'teks' => 'Alat steril dan ruangan bersih, mengikuti standar pelayanan klinik.'],
        ['judul' => 'Nyaman & Privat', 'teks' => 'Ruang perawatan nyaman, tersedia ruangan khusus facial pria.'],
        ['judul' => 'Satu Atap', 'teks' => 'Berobat, cek lab, gigi, dan perawatan kulit di satu tempat.'],
    ],

    'galeri' => [
        ['tampak-depan.jpg', 'Gedung Klinik Jakamulya'],
        ['diva-ruang2.jpg', 'Ruang perawatan Diva Skincare'],
        ['interior.jpg', 'Area pelayanan klinik'],
        ['diva-produk.jpg', 'Produk perawatan Diva Skincare'],
        ['laboratorium.jpg', 'Laboratorium klinik'],
        ['diva-meja.jpg', 'Ruang konsultasi kecantikan'],
        ['ruang-tunggu.jpg', 'Ruang tunggu pasien'],
        ['papan-malam.jpg', 'Buka hingga malam hari'],
    ],
];
