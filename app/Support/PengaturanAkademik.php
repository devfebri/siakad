<?php

namespace App\Support;

use App\Sekolah;

/** Pengaturan akademik sekolah aktif (durasi JP, hari sekolah, batas beban mengajar, dst.). Sumbernya config/akademik.php + menu Pengaturan. */
class PengaturanAkademik
{
    public const MODE_PILIH_GURU = [
        'sesuai_mapel' => 'Dahulukan guru pengampu mapel',
        'ketat' => 'Hanya guru pengampu mapel',
        'bebas' => 'Semua guru, tanpa pengelompokan',
    ];


    /** Durasi 1 JP (menit): pilihan admin, atau bawaan menurut jenjang sekolah. */
    public static function durasiJp(?Sekolah $sekolah = null): int
    {
        $diatur = (int) config('akademik.durasi_jp');
        if ($diatur > 0) {
            return $diatur;
        }

        $sekolah ??= SekolahAktif::instance()->get();

        return (int) (config('akademik.durasi_jenjang')[$sekolah?->jenjang] ?? config('akademik.durasi_bawaan'));
    }

    /** Nomor hari sekolah, 1 = Senin, 7 = Minggu. @return array<int, int> */
    public static function hariSekolah(): array
    {
        $n = (int) config('akademik.hari_sekolah');

        return range(1, in_array($n, [6, 7], true) ? $n : 5);
    }

    public static function jamMasuk(): string
    {
        $jam = (string) config('akademik.jam_masuk');

        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam) ? $jam : '07:00';
    }

    public static function tampilBeban(): bool
    {
        return (bool) config('akademik.tampil_beban');
    }

    public static function targetJpMin(): int
    {
        return max(0, (int) config('akademik.target_jp_min'));
    }

    public static function batasJpMaks(): int
    {
        return max(1, (int) config('akademik.batas_jp_maks'));
    }

    public static function maksJpPerHari(): int
    {
        return max(1, (int) config('akademik.maks_jp_per_hari'));
    }

    public static function modePilihGuru(): string
    {
        $mode = (string) config('akademik.mode_pilih_guru');

        return array_key_exists($mode, self::MODE_PILIH_GURU) ? $mode : 'sesuai_mapel';
    }

    /** Status beban satu guru terhadap target dan batas: kurang | sesuai | lebih. */
    public static function statusBeban(int $jp): string
    {
        return match (true) {
            $jp > self::batasJpMaks() => 'lebih',
            $jp < self::targetJpMin() => 'kurang',
            default => 'sesuai',
        };
    }
}
