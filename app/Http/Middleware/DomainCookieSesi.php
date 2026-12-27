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
        self::aturNamaCookie(self::domainBersama($request->getHost()) !== null);

        // Cookie jar (dipakai cookie "ingat saya") menyalin konfigurasi sekali saat dibuat, jadi ikut disetel ulang.
        app('cookie')->setDefaultPathAndDomain(config('session.path'), $domain, config('session.secure'), config('session.same_site'));

        return $next($request);
    }

    /**
     * Domain kustom yang berbagi login dengan Ruang Hadir-nya sendiri (RUANG_HADIR_DOMAIN_KUSTOM),
     * bila host ini domain tersebut, "www."-nya, atau alamat Ruang Hadir-nya; selain itu null.
     */
    public static function domainBersama(string $host): ?string
    {
        $host = strtolower($host);
        foreach ((array) config('sekolah.ruang_hadir_domain_kustom') as $domain) {
            if (in_array($host, [$domain, 'www.'.$domain, self::awalanHadir().'.'.$domain], true)) {
                return $domain;
            }
        }

        return null;
    }

    /** Label subdomain Ruang Hadir, diambil dari RUANG_HADIR_URL (mis. "presensi"); bawaan "hadir". */
    public static function awalanHadir(): string
    {
        $host = strtolower((string) parse_url((string) config('sekolah.ruang_hadir_url'), PHP_URL_HOST));

        return substr_count($host, '.') >= 2 ? explode('.', $host)[0] : 'hadir';
    }

    /** Nama cookie dibedakan di domain bersama agar tidak bentrok dengan cookie lama yang hanya milik satu host. */
    private static function aturNamaCookie(bool $bersama): void
    {
        $dasar = config('session.cookie_dasar') ?? config('session.cookie');
        $nama = $bersama ? $dasar.'_bersama' : $dasar;
        config(['session.cookie_dasar' => $dasar, 'session.cookie' => $nama]);

        foreach (app('session')->getDrivers() as $sesi) {
            $sesi->setName($nama);
        }
    }

    public static function untukHost(string $host): ?string
    {
        if ($bersama = self::domainBersama($host)) {
            return '.'.$bersama;
        }

        $utama = trim(strtolower((string) config('sekolah.domain_utama')), '. ');

        // Browser menolak cookie domain untuk nama tanpa titik (mis. "localhost") dan alamat IP.
        if ($utama === '' || ! str_contains($utama, '.') || filter_var($utama, FILTER_VALIDATE_IP)) {
            return null;
        }

        $host = strtolower($host);

        return $host === $utama || str_ends_with($host, '.'.$utama) ? '.'.$utama : null;
    }
}
