<?php

/*
| Nilai bawaan untuk klinik yang profilnya (config/klinik/<klinik>.php) belum lengkap.
| Klinik baru cukup menulis bagian yang ingin diisi; selebihnya diambil dari sini.
*/

return [
    'identitas_dari_aplikasi' => true,
    'tagline' => 'Melayani kesehatan Anda dan keluarga',
    'alamat' => '',
    'maps_query' => '',
    'wa_klinik' => '',
    'telepon_tampil' => '',
    'warna' => '#0f4c3a',
    'foto_depan' => null, // nama file di public/images/klinik/<klinik>/
    'jam_buka' => [],     // [['Poli Umum', 'Senin – Sabtu 08.00 – 20.00'], ...]
    'layanan' => [],      // [['judul' => 'Poli Umum', 'teks' => '...'], ...]
    'dokter_cadangan' => [],

    'seo' => [
        'gambar' => null,
        'provinsi' => null,
        'schema' => ['medicalSpecialty' => ['PrimaryCare']],
    ],

    'tutorial' => [
        'contoh_apoteker' => 'apt. Nama Apoteker, S.Farm',
        'catatan_data' => 'Data ini tidak otomatis tersedia di aplikasi. Anda bisa memasukkannya sendiri sebagai latihan.',
        'catatan_gambar' => 'Screenshot memakai data latihan, jadi isi daftar di aplikasi Anda bisa berbeda.',
    ],
];
