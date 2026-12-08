<?php

namespace App\Support;

use App\Kelas;
use App\TahunAjaran;

/**
 * Langkah menyiapkan tahun ajaran baru, dari membuka tahun sampai jadwalnya terbit.
 * `stepper()` statis (tanpa query) dipakai di atas setiap halaman langkah; `ringkasan()` menghitung status untuk halaman Siapkan Tahun Ajaran.
 */
class LangkahTahunAjaran
{
    /** @return array<int, array{kunci: string, judul: string, route: string, params: array, match: array<int, string>}> */
    public static function stepper(): array
    {
        return [
            ['kunci' => 'tahun', 'judul' => 'Tahun & siswa', 'route' => 'admin/proses-tahunan', 'params' => [], 'match' => ['admin/proses-tahunan*']],
            ['kunci' => 'kurikulum', 'judul' => 'Kurikulum', 'route' => 'admin/kurikulum', 'params' => [], 'match' => ['admin/kurikulum*']],
            ['kunci' => 'tugas', 'judul' => 'Tugas mengajar', 'route' => 'admin/tugas-mengajar', 'params' => [], 'match' => ['admin/tugas-mengajar*']],
            ['kunci' => 'jam', 'judul' => 'Jam pelajaran', 'route' => 'admin/jam-pelajaran', 'params' => [], 'match' => ['admin/jam-pelajaran*']],
            ['kunci' => 'susun', 'judul' => 'Susun jadwal', 'route' => 'admin/susun-jadwal', 'params' => [], 'match' => ['admin/susun-jadwal*']],
            ['kunci' => 'terbit', 'judul' => 'Terbitkan', 'route' => 'admin/susun-jadwal', 'params' => ['tab' => 'terbit'], 'match' => ['admin/susun-jadwal*']],
        ];
    }

    /** Kunci langkah yang sedang dibuka menurut URL sekarang (null bila bukan halaman langkah). */
    public static function saatIni(): ?string
    {
        foreach (self::stepper() as $s) {
            if (! request()->is(...$s['match'])) {
                continue;
            }
            if ($s['kunci'] === 'terbit') {
                continue;
            }
            if ($s['kunci'] === 'susun' && request('tab') === 'terbit') {
                return 'terbit';
            }

            return $s['kunci'];
        }

        return null;
    }

    /**
     * @return array{target: ?TahunAjaran, baru: ?TahunAjaran, aktif: ?TahunAjaran, langkah: array<int, array<string, mixed>>, selesai: int, berikutnya: ?string}
     */
    public static function ringkasan(): array
    {
        $aktif = ProsesTahunan::tahunAktif();
        $baru = ProsesTahunan::tahunBaru();
        $target = $baru ?? $aktif;
        $langkah = [];

        if (! $target) {
            return ['target' => null, 'baru' => null, 'aktif' => null, 'langkah' => [], 'selesai' => 0, 'berikutnya' => null];
        }

        // 1. tahun baru dan kenaikan siswa (opsional bila sekolah menyiapkan tahun yang sedang berjalan)
        $belum = $baru && $aktif ? ProsesTahunan::belumDiproses($aktif, $baru)->count() : 0;
        $langkah[] = [
            'kunci' => 'tahun', 'judul' => 'Buka tahun ajaran & proses kenaikan siswa', 'url' => route('admin/proses-tahunan'),
            'opsional' => $baru === null,
            'selesai' => $baru !== null && $belum === 0,
            'ket' => $baru === null
                ? 'Belum ada tahun ajaran baru. Buka di sini saat tahun ajaran berganti, atau lewati bila Anda menyiapkan tahun yang sedang berjalan.'
                : ($belum > 0 ? "Tahun {$baru->nama} (draf) sudah dibuka, {$belum} siswa belum diproses kenaikannya" : "Tahun {$baru->nama} (draf) sudah dibuka dan semua siswa sudah diproses"),
            'tombol' => $baru === null ? 'Buka tahun baru' : 'Proses kenaikan',
        ];

        foreach (LangkahPenjadwalan::untuk($target, false) as $l) {
            $langkah[] = $l + ['opsional' => false, 'tombol' => $l['selesai'] ? 'Lihat' : 'Kerjakan'];
        }

        if ($baru) {
            $langkah[] = [
                'kunci' => 'aktifkan', 'judul' => "Aktifkan tahun ajaran {$baru->nama}", 'url' => route('admin/proses-tahunan'), 'opsional' => false, 'selesai' => false,
                'ket' => 'Langkah terakhir: setelah semua siswa diproses, tahun ajaran baru diaktifkan di halaman Proses Tahunan.', 'tombol' => 'Aktifkan',
            ];
        }

        $wajib = array_values(array_filter($langkah, fn ($l) => ! $l['opsional']));
        $berikutnya = collect($wajib)->firstWhere('selesai', false)['kunci'] ?? null;

        return [
            'target' => $target, 'baru' => $baru, 'aktif' => $aktif, 'langkah' => $langkah,
            'selesai' => count(array_filter($wajib, fn ($l) => $l['selesai'])), 'berikutnya' => $berikutnya,
            'rombel' => Kelas::where('tahun_ajaran_id', $target->id)->count(),
        ];
    }
}
