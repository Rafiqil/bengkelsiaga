<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Daftar sumber mengikuti pustaka yang dipakai aplikasi (Bootstrap, Leaflet, Chart.js, QRCode,
     * ubin OpenStreetMap, Nominatim). 'unsafe-inline' diperlukan karena halaman memakai
     * skrip dan atribut onsubmit inline, jadi CSP ini membatasi sumber tetapi bukan perlindungan XSS penuh.
     */
    private const CSP = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com",
        "font-src 'self' data: https://cdn.jsdelivr.net https://fonts.gstatic.com",
        "img-src 'self' data: blob: https://cdn.jsdelivr.net https://tile.openstreetmap.org https://*.tile.openstreetmap.org",
        "connect-src 'self' https://nominatim.openstreetmap.org",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'self'",
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=()');

        if ($request->isSecure() && app()->environment('production')) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $mode = config('bengkel.csp', 'report-only');
        $csp = implode('; ', self::CSP);

        if ($mode === 'enforce') {
            $headers->set('Content-Security-Policy', $csp);
        } elseif ($mode === 'report-only') {
            $headers->set('Content-Security-Policy-Report-Only', $csp);
        }

        return $response;
    }
}