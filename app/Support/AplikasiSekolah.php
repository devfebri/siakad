<?php

namespace App\Support;

/** Daftar layanan digital di halaman Aplikasi: bawaan SIAKAD (mengikuti modul aktif) + tambahan dari Pengaturan. */
class AplikasiSekolah
{
    public const IKON_BAWAAN = 'app-indicator';

    /**
     * url null = tombol pembuka widget konsultasi online.
     *
     * @return array<int, array{nama: string, ket: string, ikon: string, url: ?string, luar: bool}>
     */
    public static function daftar(): array
    {
        $ppdb = AksesSekolah::modul('ppdb');
        $konten = AksesSekolah::modul('konten_web');

        $bawaan = array_filter([
            ['Portal SIAKAD', 'Masuk untuk guru, siswa, orang tua, dan staf.', 'grid-1x2-fill', auth()->check() ? auth()->user()->dashboardUrl() : route('login')],
            // Tautan langsung: pengunjung yang belum masuk diarahkan ke halaman login oleh Ruang Hadir.
            RuangHadir::tersedia() ? ['Ruang Hadir', 'Presensi kehadiran harian.', 'qr-code-scan', RuangHadir::url()] : null,
            $ppdb ? ['PPDB Online', 'Pendaftaran peserta didik baru secara daring.', 'person-plus-fill', route('ppdb')] : null,
            $ppdb ? ['Cek Status PPDB', 'Pantau hasil seleksi pendaftaran.', 'search', route('ppdb.cek')] : null,
            Integrasi::alamatElearning() ? ['E-Learning', 'Materi, tugas, dan ujian daring.', 'laptop', route('elearning.buka')] : null,
            $konten ? ['Pengumuman', 'Informasi resmi dari sekolah.', 'megaphone-fill', route('pengumuman')] : null,
            $konten ? ['Agenda Sekolah', 'Kalender kegiatan dan ujian.', 'calendar-event-fill', route('agenda')] : null,
            AksesSekolah::modul('unduhan') ? ['Unduhan', 'Formulir, kisi-kisi, dan dokumen.', 'cloud-arrow-down-fill', route('unduhan')] : null,
            AksesSekolah::modul('konsultasi_online') ? ['Konsultasi Online', 'Tanya langsung ke petugas sekolah.', 'chat-dots-fill', null] : null,
        ]);

        $daftar = array_map(fn ($a) => ['nama' => $a[0], 'ket' => $a[1], 'ikon' => $a[2], 'url' => $a[3], 'luar' => false], array_values($bawaan));

        return array_merge($daftar, self::urai((string) config('school.aplikasi')));
    }

    /**
     * Satu aplikasi per baris: Nama | Tautan | Keterangan | ikon (dua bagian terakhir boleh kosong).
     * Baris tanpa nama atau tautan http/https dilewati.
     *
     * @return array<int, array{nama: string, ket: string, ikon: string, url: string, luar: bool}>
     */
    public static function urai(string $teks): array
    {
        $hasil = [];
        foreach (preg_split('/\R/', $teks) ?: [] as $baris) {
            [$nama, $url, $ket, $ikon] = array_pad(array_map('trim', explode('|', $baris)), 4, '');
            if ($nama === '' || ! preg_match('~^https?://[^\s]+$~i', $url)) {
                continue;
            }
            $ikon = preg_replace('/^bi-/', '', strtolower($ikon));
            $hasil[] = [
                'nama' => $nama,
                'ket' => $ket,
                'ikon' => preg_match('/^[a-z0-9-]+$/', $ikon) ? $ikon : self::IKON_BAWAAN,
                'url' => $url,
                'luar' => true,
            ];
        }

        return $hasil;
    }
}
