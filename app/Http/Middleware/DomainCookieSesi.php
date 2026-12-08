<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Domain cookie ditentukan per request supaya session bisa dipakai bersama Ruang Hadir:
 *  - domain utama dan subdomainnya: ".{domain_utama}";
 *  - domain kustom sekolah, localhost, atau alamat IP: null (cookie hanya untuk host itu).
 * SESSION_DOMAIN di .env sengaja diabaikan: nilai tetap membuat browser menolak cookie di domain kustom.
 */
class DomainCookieSesi
{
    public function handle(Request $request, Closure $next): Response
    {
        $domain = self::untukHost($request->getHost());
        config(['session.domain' => $domain]);

        // Cookie jar (dipakai cookie "ingat saya") menyalin konfigurasi sekali saat dibuat, jadi ikut disetel ulang.
        app('cookie')->setDefaultPathAndDomain(config('session.path'), $domain, config('session.secure'), config('session.same_site'));

        return $next($request);
    }

    public static function untukHost(string $host): ?string
    {
        $utama = trim(strtolower((string) config('sekolah.domain_utama')), '. ');

        // Browser menolak cookie domain untuk nama tanpa titik (mis. "localhost") dan alamat IP.
        if ($utama === '' || ! str_contains($utama, '.') || filter_var($utama, FILTER_VALIDATE_IP)) {
            return null;
        }

        $host = strtolower($host);

        return $host === $utama || str_ends_with($host, '.'.$utama) ? '.'.$utama : null;
    }
}
