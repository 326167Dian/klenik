<?php

/*
|--------------------------------------------------------------------------
| Daftar Klinik
|--------------------------------------------------------------------------
|
| Satu entri = satu klinik = satu database MySQL sendiri. Klinik ditentukan dari
| domain yang dibuka; domain yang tidak terdaftar selalu ditolak (404).
|
| Kuncinya (mis. 'btn') dipakai juga sebagai nama:
|   config/klinik/btn.php                profil & teks halaman depan
|   resources/views/klinik/btn/          tampilan halaman depan (tidak ada = memakai "bawaan")
|   public/images/klinik/btn/            foto halaman depan
|   resources/tutorial/btn/              screenshot tutorial
|   storage/app/klinik/btn/              berkas yang diunggah
|
| Menambah klinik baru: lihat bagian "Menambah klinik" di KLINIK-MULTI.md.
|
| Alamat *.localhost dipakai untuk mencoba di komputer sendiri (tanpa mengubah file hosts).
|
| 'config' (opsional) menimpa pengaturan yang seharusnya berbeda per klinik, mis. kunci QRIS:
|   'config' => ['hubqris.branch_code' => 'XXX', 'hubqris.api_key' => env('TENANT_BTN_HUBQRIS_KEY')]
|
*/

return [

    'jakamulya' => [
        'nama' => 'Klinik Jaka Mulya',
        'hosts' => ['jakamulya.mysifafast.my.id', 'jakamulya.localhost'],
        'database' => env('TENANT_JAKAMULYA_DATABASE'),
        'username' => env('TENANT_JAKAMULYA_USERNAME'),
        'password' => env('TENANT_JAKAMULYA_PASSWORD'),
        'config' => [],
    ],

    'btn' => [
        'nama' => 'Klinik BTN Medical Center',
        'hosts' => ['klinikbtn.mysifacenter.my.id', 'klinikbtn.mysifafast.my.id', 'btn.localhost'],
        'database' => env('TENANT_BTN_DATABASE'),
        'username' => env('TENANT_BTN_USERNAME'),
        'password' => env('TENANT_BTN_PASSWORD'),
        'config' => [],
    ],

];
