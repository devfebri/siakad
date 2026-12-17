<?php

namespace App\Support;

use App\Guru;
use App\Jadwal;
use App\Kelas;
use App\Mapel;
use App\Nilai;
use App\Penilaian;
use App\StrukturKurikulum;
use App\TugasMengajar;

/**
 * Syarat Usulan Kenaikan: setiap siswa di rombel sudah punya nilai akhir untuk setiap mata pelajaran kelas itu
 * pada semester aktif. Nilai akhir dianggap ada bila lembar penilaiannya sudah divalidasi Kepala Sekolah.
 */
class KelengkapanNilai
{
    /**
     * @return array{siap: bool, belum: array<int, string>, pesan: ?string} belum = nama mapel yang nilai akhirnya belum lengkap
     */
    public static function rombel(Kelas $rombel): array
    {
        // sekolah tanpa modul nilai tidak mungkin melengkapinya, jadi tidak dikunci
        if (! AksesSekolah::modul('nilai_rapor')) {
            return ['siap' => true, 'belum' => [], 'pesan' => null];
        }

        $semester = Akademik::semesterAktif();
        $mapel = self::mapelKelas($rombel, $semester->id);
        if ($mapel->isEmpty()) {
            return ['siap' => false, 'belum' => [], 'pesan' => 'Belum ada mata pelajaran di kelas ini'];
        }

        $siswa = $rombel->anggota()->where('siswa.status', 'aktif')->pluck('siswa.id');
        // nilai dari rombel lama milik siswa pindahan juga dihitung
        $punya = Nilai::divalidasi()->where('semester_id', $semester->id)->whereIn('siswa_id', $siswa)
            ->get(['siswa_id', 'mapel_id'])->groupBy('mapel_id')->map(fn ($n) => $n->pluck('siswa_id')->unique()->count());

        $belum = $mapel->filter(fn ($nama, $id) => ($punya[$id] ?? 0) < $siswa->count())->sort()->values()->all();

        return ['siap' => ! $belum, 'belum' => $belum, 'pesan' => $belum ? count($belum).' MK belum lengkap' : null];
    }

    /** Alasan menu Usulan Kenaikan terkunci, atau null bila sedikitnya satu rombel wali sudah siap. */
    public static function alasanMenu(?Guru $guru): ?string
    {
        $aktif = ProsesTahunan::tahunAktif();
        $rombel = $guru && $aktif ? Kelas::where('tahun_ajaran_id', $aktif->id)->where('wali_guru_id', $guru->id)->get() : collect();
        if ($rombel->isEmpty()) {
            return null; // halamannya sendiri menjelaskan bahwa ia belum menjadi wali
        }

        $status = $rombel->map(fn (Kelas $k) => self::rombel($k));
        if ($status->contains('siap', true)) {
            return null;
        }

        $jumlah = $status->sum(fn ($s) => count($s['belum']));

        return $jumlah ? "{$jumlah} MK belum lengkap" : $status->first()['pesan'];
    }

    /** Mata pelajaran kelas: gabungan tugas mengajar, struktur kurikulum tingkatnya, jadwal, dan lembar penilaian. */
    private static function mapelKelas(Kelas $rombel, int $semesterId)
    {
        $tingkat = Tingkat::angka($rombel->tingkat, $rombel->nama_kelas);

        $id = TugasMengajar::where('semester_id', $semesterId)->where('rombel_id', $rombel->id)->pluck('mapel_id')
            ->merge($tingkat ? array_keys(StrukturKurikulum::untukTingkat($rombel->tahun_ajaran_id, $tingkat)) : [])
            ->merge(Jadwal::where('semester_id', $semesterId)->where('kelas_id', $rombel->id)->pluck('mapel_id'))
            ->merge(Penilaian::where('semester_id', $semesterId)->where('rombel_id', $rombel->id)->pluck('mapel_id'))
            ->filter()->unique();

        return Mapel::whereIn('id', $id)->pluck('mapel_nama', 'id');
    }
}
