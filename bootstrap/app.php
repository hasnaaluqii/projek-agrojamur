<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Di Vercel, HTTPS ditangani server di depan aplikasi.
        // Tanpa ini, link CSS dan JS dibuat dengan http:// lalu diblokir browser.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // Tamu diarahkan ke login.
        // Pengguna yang sudah login diarahkan ke beranda sesuai role.
        $middleware->redirectGuestsTo(
            fn () => route('login')
        );

        $middleware->redirectUsersTo(
            fn (Request $request) => route(
                $request->user()->homeRoute()
            )
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // Semua request API selalu dibalas JSON.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) =>
                $request->is('api/*') || $request->expectsJson()
        );

        // Error 401: Belum login.
        $exceptions->render(function (
            AuthenticationException $e,
            Request $request
        ) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan login terlebih dahulu.',
                ], 401);
            }
        });

        // Error 404: Data tidak ditemukan.
        $exceptions->render(function (
            NotFoundHttpException $e,
            Request $request
        ) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan',
                ], 404);
            }
        });

        // Error HTTP lainnya.
        $exceptions->render(function (
            HttpExceptionInterface $e,
            Request $request
        ) {
            if ($request->is('api/*')) {

                $status = $e->getStatusCode();

                $pesan = match ($status) {
                    401 => $e->getMessage()
                        ?: 'Silakan login terlebih dahulu.',

                    403 => 'Anda tidak memiliki akses ke data ini.',

                    405 => 'Metode tidak diizinkan. API ini hanya mendukung GET.',

                    429 => 'Terlalu banyak permintaan. Coba lagi nanti.',

                    default => $e->getMessage()
                        ?: 'Terjadi kesalahan.',
                };

                return response()->json([
                    'success' => false,
                    'message' => $pesan,
                ], $status);
            }
        });
    })
    ->create();