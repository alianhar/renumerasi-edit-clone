<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Kontrak JSON {success, message, data, errors} dengan pesan Bahasa Indonesia (ENGINEERING.md §4).
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Periksa kembali isian yang ditandai.',
                'data' => null,
                'errors' => $e->errors(),
            ], $e->status);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            $status = $e->getStatusCode();
            $pesan = match ($status) {
                403 => 'Anda tidak memiliki akses untuk tindakan ini.',
                404 => 'Data tidak ditemukan. Mungkin sudah dihapus.',
                409 => $e->getMessage() ?: 'Data sudah diubah pengguna lain. Muat ulang lalu coba lagi.',
                419 => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
                429 => 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.',
                default => 'Terjadi kesalahan pada sistem. Silakan coba lagi.',
            };

            return response()->json([
                'success' => false,
                'message' => $pesan,
                'data' => null,
                'errors' => (object) [],
            ], $status, $e->getHeaders());
        });
    })->create();
