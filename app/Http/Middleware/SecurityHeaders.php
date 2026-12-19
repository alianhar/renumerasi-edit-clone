<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan (SECURITY.md §4). CSP hanya di produksi karena server dev Vite memakai origin lain.
 * Menambah CDN baru = tambahkan origin-nya di script-src/style-src di bawah.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $produksi = app()->isProduction();

        if ($produksi) {
            Vite::useCspNonce();
        }

        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($produksi) {
            $nonce = Vite::cspNonce();
            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                // Library dari jsDelivr (versi dikunci + SRI di layouts/).
                "script-src 'self' 'nonce-{$nonce}' https://cdn.jsdelivr.net",
                // SweetAlert2 dan DataTables menulis atribut style inline.
                "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
                "img-src 'self' data:",
                // Font KaTeX (rumus matematika) diambil dari jsDelivr yang sama dengan library lain.
                "font-src 'self' https://cdn.jsdelivr.net",
                "connect-src 'self'",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ]));
        }

        return $response;
    }
}
