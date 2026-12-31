#!/usr/bin/env bash
# Jalankan ini (bukan "composer install" biasa) setiap kali deploy di hosting yang
# mematikan proc_open/exec/shell_exec (lazim di shared hosting, mis. Hostinger).
#
# "composer install" biasa memicu post-autoload-dump -> "@php artisan package:discover"
# lewat subprocess (Symfony Process), yang butuh proc_open dan akan gagal dengan error:
#   "The Process class relies on proc_open, which is not available on your PHP installation."
# --no-scripts melewati langkah itu, lalu package:discover dijalankan manual di sini
# (bukan lewat subprocess Composer) sehingga tidak butuh proc_open sama sekali.
set -e

composer install --no-scripts
php artisan package:discover --ansi
