<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Artisan;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        // Dijalankan untuk SEMUA klinik satu per satu. Memakai call(), bukan command(), karena command()
        // butuh proc_open yang dimatikan di shared hosting. Kuncinya di store tersendiri yang tidak
        // ikut berpindah per klinik (config/cache.php).
        $schedule->useCache('jadwal');
        $schedule->call(fn () => Artisan::call('tenant:jalankan', ['perintah' => 'stok:sinkronisasi']))
            ->name('klinik-stok-sinkronisasi')->dailyAt('02:00')->withoutOverlapping(60);
        // Varian klinik: rapikan selisih stok total ke stok per lokasi (setelah sinkronisasi di atas).
        $schedule->call(fn () => Artisan::call('tenant:jalankan', ['perintah' => 'stok:sinkron-lokasi']))
            ->name('klinik-stok-sinkron-lokasi')->everyFifteenMinutes()->withoutOverlapping(60);
    })
    ->withMiddleware(function (Middleware $middleware): void {
        // Harus paling pertama: tentukan klinik dari domain sebelum sesi & login berjalan.
        $middleware->prepend(\App\Http\Middleware\IdentifyTenant::class);
        $middleware->append([
            \App\Http\Middleware\PreventBackHistory::class,
            \App\Http\Middleware\CaptureResellerReferral::class,
        ]);
        // Notifikasi pembayaran dari server Midtrans tidak membawa token CSRF.
        $middleware->validateCsrfTokens(except: ['midtrans-callback', 'webhooks/hub-qris/*', 'webhooks/biteship/*']);
        $middleware->alias([
            'is.customer' => \App\Http\Middleware\IsCustomer::class,
            'prevent.back.history' => \App\Http\Middleware\PreventBackHistory::class,
            'admin.active' => \App\Http\Middleware\EnsureAdminActive::class,
            'inventory.module' => \App\Http\Middleware\EnsureInventoryModuleAccess::class,
            'transisi.lock' => \App\Http\Middleware\EnsureNotInTransisi::class,
            'ecommerce.active' => \App\Http\Middleware\EnsureEcommerceActive::class,
            'track.visit' => \App\Http\Middleware\TrackPageVisit::class,
        ]);
        $middleware->redirectGuestsTo(function ($request) {
            return $request->is('backend/*') || $request->is('inventory') || $request->is('inventory/*')
                ? route('admin.login.form')
                : route('login.form');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
