<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))

    /*
    |--------------------------------------------------------------------------
    | Routing Configuration
    |--------------------------------------------------------------------------
    | Mengatur route web, console, dan health check.
    */

    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )

    /*
    |--------------------------------------------------------------------------
    | Middleware Configuration
    |--------------------------------------------------------------------------
    | Mengatur middleware role serta redirect
    | pengguna yang sudah login.
    */

    ->withMiddleware(function (Middleware $middleware): void {
        // ====================================================
        // ROLE MIDDLEWARE
        // ====================================================

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
            'admin-tab' => \App\Http\Middleware\EnsureAdminTabSession::class,
        ]);

        // ====================================================
        // REDIRECT AUTHENTICATED USERS
        // ====================================================
        // Jika pengguna sudah login dan membuka halaman
        // guest seperti /login atau /register,
        // arahkan ke dashboard sesuai role.

        $middleware->redirectUsersTo(function ($request) {
            $user = $request->user();

            if ($user && $user->role === 'admin') {
                return route('admin.dashboard');
            }

            if ($user && $user->role === 'user') {
                return route('dashboard');
            }

            return route('home');
        });
    })

    /*
    |--------------------------------------------------------------------------
    | Exception Configuration
    |--------------------------------------------------------------------------
    | Menggunakan penanganan exception bawaan Laravel.
    */

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception, \Illuminate\Http\Request $request) {
            if ($exception->getStatusCode() !== 419 || !$request->isMethod('POST') || !$request->routeIs('login.store') || $request->expectsJson()) {
                return null;
            }

            return redirect()->route('login', [], 303)
                ->with('login_expired', 'Sesi formulir login berakhir. Silakan masukkan kembali email dan kata sandi.')
                ->header('Cache-Control', 'no-store');
        });

        // FindBack: sesi/CSRF kedaluwarsa ketika pengguna menekan Keluar.
        // Tetap lindungi endpoint dengan CSRF; arahkan pengguna ke login agar dapat
        // membuat sesi baru, alih-alih menampilkan halaman 419.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception, \Illuminate\Http\Request $request) {
            if ($exception->getStatusCode() !== 419 || !$request->isMethod('POST') || !$request->is('logout') || $request->expectsJson()) {
                return null;
            }

            return redirect()->route('login', [], 303)
                ->with('login_expired', 'Sesi Anda telah berakhir. Silakan login kembali.')
                ->header('Cache-Control', 'no-store');
        });

        // FindBack: tangani token CSRF kedaluwarsa saat generate pencocokan.
        // Tidak menonaktifkan CSRF, tidak memperpanjang sesi, dan tidak mengubah logout.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception, \Illuminate\Http\Request $request) {
            if ($exception->getStatusCode() !== 419 || !$request->isMethod('POST') || !$request->is('admin/matching/generate') || $request->expectsJson()) {
                return null;
            }

            if (!\Illuminate\Support\Facades\Auth::check()) {
                return redirect()->route('login', [], 303)
                    ->with('login_expired', 'Sesi admin telah berakhir. Silakan login kembali sebelum menjalankan pencocokan.')
                    ->header('Cache-Control', 'no-store');
            }

            return redirect()->route('admin.matching.index', [], 303)
                ->with('error', 'Formulir pencocokan telah kedaluwarsa. Silakan klik Generate Pencocokan kembali.')
                ->header('Cache-Control', 'no-store');
        });

        // FindBack: admin matching throttle feedback
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception, \Illuminate\Http\Request $request) {
            if ($exception->getStatusCode() !== 429 || !$request->isMethod('POST') || !$request->routeIs('admin.matching.generate') || $request->expectsJson()) {
                return null;
            }
            $seconds = max(1, (int) ($exception->getHeaders()['Retry-After'] ?? 60));
            return redirect()->route('admin.matching.index', [], 303)->with('error', 'Batas pencocokan tercapai. Coba lagi dalam ' . $seconds . ' detik.');
        });
    })

    ->withCommands()

    ->create();
