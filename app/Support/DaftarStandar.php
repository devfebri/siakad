<?php

namespace App\Support;

/** Daftar bawaan untuk mempercepat pengaturan awal: mata pelajaran umum dan tingkat kelas menurut jenjang. */
class DaftarStandar
{
    private const AGAMA_ISLAM = ["Al-Qur'an Hadis", 'Akidah Akhlak', 'Fikih', 'Sejarah Kebudayaan Islam', 'Bahasa Arab'];

    /** @return array<string, array<int, string>> kelompok => nama mata pelajaran */
    public static function mapel(?string $jenjang): array
    {
        $pai = ['Pendidikan Agama dan Budi Pekerti'];
        $madrasah = in_array($jenjang, ['MI', 'MTs', 'MA'], true);
        $agama = $madrasah ? self::AGAMA_ISLAM : $pai;

        return match ($jenjang) {
            'SD', 'MI' => [
                'Agama' => $agama,
                'Umum' => ['Pendidikan Pancasila', 'Bahasa Indonesia', 'Matematika', 'IPAS', 'Bahasa Inggris', 'Seni dan Budaya', 'PJOK', 'Muatan Lokal'],
            ],
            'SMP', 'MTs' => [
                'Agama' => $agama,
                'Umum' => ['Pendidikan Pancasila', 'Bahasa Indonesia', 'Matematika', 'IPA', 'IPS', 'Bahasa Inggris', 'Informatika', 'Seni dan Budaya', 'PJOK', 'Prakarya', 'Muatan Lokal'],
            ],
            'SMA', 'SMK', 'MA' => [
                'Agama' => $agama,
                'Umum' => ['Pendidikan Pancasila', 'Bahasa Indonesia', 'Matematika', 'Bahasa Inggris', 'Sejarah', 'Informatika', 'Seni dan Budaya', 'PJOK', 'Prakarya dan Kewirausahaan', 'Muatan Lokal'],
                'Peminatan' => ['Fisika', 'Kimia', 'Biologi', 'Ekonomi', 'Geografi', 'Sosiologi'],
            ],
            'Pesantren', 'Ula', 'Wustha', 'Ulya' => [
                'Diniyah' => ["Al-Qur'an dan Tahfidz", 'Tajwid', 'Tafsir', 'Hadis', 'Akidah', 'Akhlak dan Tasawuf', 'Fikih', 'Ushul Fikih', 'Nahwu', 'Shorof', 'Balaghah', 'Bahasa Arab', 'Tarikh Islam', 'Imla dan Khat'],
                'Umum' => ['Pendidikan Pancasila', 'Bahasa Indonesia', 'Matematika', 'Bahasa Inggris', 'IPA', 'IPS'],
            ],
            default => [
                'Umum' => ['Pendidikan Agama', 'Pendidikan Pancasila', 'Bahasa Indonesia', 'Matematika', 'Bahasa Inggris', 'IPA', 'IPS', 'Seni dan Budaya', 'PJOK'],
            ],
        };
    }

    /** @return array<int, int> tingkat kelas yang lazim pada jenjang itu */
    public static function tingkat(?string $jenjang): array
    {
        return match ($jenjang) {
            'SD', 'MI', 'Ula' => range(1, 6),
            'SMP', 'MTs', 'Wustha' => range(7, 9),
            'SMA', 'SMK', 'MA', 'Ulya' => range(10, 12),
            'Pesantren' => range(7, 12),
            default => range(1, 12),
        };
    }

    /** Jurusan/peminatan umum untuk membantu mengisi pembuat rombel; hanya jenjang menengah atas. */
    public static function adaPeminatan(?string $jenjang): bool
    {
        return in_array($jenjang, ['SMA', 'MA', 'Ulya'], true);
    }
}
