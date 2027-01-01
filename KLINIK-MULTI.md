# Satu aplikasi untuk banyak klinik

Klinik ditentukan dari **domain** yang dibuka. Setiap klinik punya database, login, dan berkas unggahan sendiri; kodenya satu.

| Yang berbeda per klinik | Tempatnya |
|---|---|
| Domain dan database | `config/tenants.php` + `.env` |
| Teks halaman depan, SEO, teks tutorial | `config/klinik/<klinik>.php` |
| Tampilan halaman depan | `resources/views/klinik/<klinik>/home.blade.php` |
| Foto halaman depan | `public/images/klinik/<klinik>/` |
| Screenshot tutorial | `resources/tutorial/<klinik>/` |
| Berkas yang diunggah | `storage/app/klinik/<klinik>/` (tidak ikut git) |
| Cara kerja (mis. Mode Penyalinan) | menu Pengaturan Fitur di klinik itu |

Jangan membuat branch per klinik. Perbedaan cara kerja dibuat sebagai fitur yang bisa dinyalakan per klinik.

## Mencoba di komputer sendiri

1. Isi `.env`:
   ```
   DB_DATABASE=
   CACHE_STORE=file
   TENANT_JAKAMULYA_DATABASE=klinik
   TENANT_BTN_DATABASE=klinik_btn
   ```
2. Buat database `klinik_btn` di phpMyAdmin, lalu `php artisan tenant:migrate btn` dan `php artisan tenant:admin btn`.
3. `php artisan tenant:cek`, lalu `php artisan serve`.
4. Buka `http://jakamulya.localhost:8000` atau `http://btn.localhost:8000`.

## Perintah

| Perintah | Gunanya |
|---|---|
| `php artisan tenant:cek` | Periksa domain & database semua klinik |
| `php artisan tenant:migrate [klinik]` | Migration untuk satu atau semua klinik. Jangan memakai `php artisan migrate` |
| `php artisan tenant:admin <klinik> [--vendor]` | Akun pemilik pertama klinik baru |
| `php artisan tenant:jalankan "<perintah>" [--klinik=btn]` | Jalankan perintah artisan untuk satu atau semua klinik |

## Menambah klinik

1. Buat database dan user-nya di hPanel.
2. Tambahkan entri di `config/tenants.php`, lalu isi `TENANT_<KLINIK>_DATABASE`, `_USERNAME`, `_PASSWORD` di `.env`.
3. Arahkan domainnya ke folder `public` (symlink seperti di mysifa-multi).
4. `php artisan config:clear`, `tenant:migrate <klinik>`, `tenant:admin <klinik>`, `tenant:cek`.
5. Opsional: buat `config/klinik/<klinik>.php` dan `resources/views/klinik/<klinik>/home.blade.php`. Tanpa itu, klinik memakai tampilan bawaan.

## Di hosting

- Jadwal otomatis cukup satu cron untuk semua klinik: `* * * * * php artisan schedule:run`.
- Jangan menjalankan `storage:link`. Gambar disajikan aplikasi dari folder klinik masing-masing.
- Memindahkan klinik yang sudah berjalan: salin isi `storage/app/public/` lama ke `storage/app/klinik/<klinik>/`. Isi database tidak perlu diubah.
- Kunci QRIS, Midtrans, dan kurir di `.env` berlaku untuk semua klinik. Bila berbeda per klinik, isi bagian `config` di `config/tenants.php`.
