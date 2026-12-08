<?php

namespace App\Support;

/** Sambungan ke aplikasi presensi Ruang Hadir (database dan session dipakai bersama). */
class RuangHadir
{
    public const MODUL = 'absensi';

    /** Alamat Ruang Hadir untuk sekolah aktif: {RUANG_HADIR_URL}/{subdomain}/{path}; null bila belum diatur atau tanpa sekolah aktif. */
    public static function url(?string $path = null): ?string
    {
        $basis = rtrim(trim((string) config('sekolah.ruang_hadir_url')), '/');
        $sekolah = SekolahAktif::instance()->get();
        if ($basis === '' || ! $sekolah) {
            return null;
        }

        $path = ltrim((string) $path, '/');

        return $basis.'/'.$sekolah->subdomain.($path !== '' ? '/'.$path : '');
    }

    /** Tombol dan menu hanya tampil bila alamatnya ada dan paket sekolah memuat modul absensi. */
    public static function tersedia(): bool
    {
        return self::url() !== null && AksesSekolah::modul(self::MODUL);
    }

    /**
     * Alamat tujuan setelah login/logout. Hanya diterima bila skema, host, dan port-nya sama persis dengan
     * salah satu aplikasi terhubung (mencegah open redirect); selain itu null.
     */
    public static function tujuanSah(mixed $url): ?string
    {
        // Spasi, karakter kontrol, dan garis miring terbalik ditafsirkan berbeda oleh browser dan parse_url.
        if (! is_string($url) || strlen($url) > 2000 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return null;
        }

        $tujuan = self::asal($url);
        if (! $tujuan) {
            return null;
        }

        foreach ((array) config('sekolah.aplikasi_terhubung') as $aplikasi) {
            if (self::asal((string) $aplikasi) === $tujuan) {
                return $url;
            }
        }

        return null;
    }

    /** "skema://host:port" dari alamat http(s) tanpa nama pengguna/sandi; null bila tidak memenuhi. */
    private static function asal(string $url): ?string
    {
        $bagian = parse_url($url);
        $skema = strtolower($bagian['scheme'] ?? '');
        if (! in_array($skema, ['http', 'https'], true) || empty($bagian['host']) || isset($bagian['user']) || isset($bagian['pass'])) {
            return null;
        }

        return $skema.'://'.strtolower($bagian['host']).':'.($bagian['port'] ?? ($skema === 'https' ? 443 : 80));
    }
}
