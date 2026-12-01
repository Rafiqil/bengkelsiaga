<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConfigureTrustedProxies
{
    public function handle(Request $request, Closure $next): Response
    {
        $setting = trim((string) config('bengkel.trusted_proxies', ''));

        if ($setting === '') {
            $proxies = [];
        } elseif ($setting === '*') {
            $proxies = array_filter([$request->server->get('REMOTE_ADDR')]);
        } else {
            $proxies = array_values(array_filter(array_map('trim', explode(',', $setting))));
        }

        // Selalu dipanggil (termasuk saat kosong) agar status statis tidak bocor antar permintaan/tes.
        Request::setTrustedProxies(
            $proxies,
            Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
        );

        return $next($request);
    }
}