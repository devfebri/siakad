<?php

namespace App\Support;

use App\JadwalDraf;
use App\JadwalTerbitLog;
use App\JamPelajaranTemplate;
use App\Kelas;
use App\Semester;
use App\StrukturKurikulum;
use App\TahunAjaran;

/** Daftar langkah menyiapkan jadwal satu tahun ajaran, lengkap dengan status selesai dan tautan ke halamannya. */
class LangkahPenjadwalan
{
    /**
     * @return array<int, array{kunci: string, judul: string, selesai: bool, ket: string, url: string}>
     */
    public static function untuk(TahunAjaran $tahun, bool $denganAwal = true): array
    {
        $semester = Semester::where('tahun_ajaran_id', $tahun->id)->orderBy('mulai')->first();
        $rombel = Kelas::where('tahun_ajaran_id', $tahun->id)->get();
        $tingkat = StrukturKurikulum::tingkatDi($tahun)['tingkat'];
        $langkah = [];

        $tambah = function (string $kunci, string $judul, bool $selesai, string $ket, string $url) use (&$langkah) {
            $langkah[] = compact('kunci', 'judul', 'selesai', 'ket', 'url');
        };

        if ($denganAwal) {
            $tambah('tahun', 'Tahun ajaran & semester', $semester !== null, $semester ? "TA {$tahun->nama}, ".Semester::where('tahun_ajaran_id', $tahun->id)->count().' semester' : 'Belum ada semester', route('admin/tahun-ajaran'));
            $wali = $rombel->whereNotNull('wali_guru_id')->count();
            $tambah('rombel', 'Rombel & wali kelas', $rombel->isNotEmpty(), $rombel->isEmpty() ? 'Belum ada rombel' : "{$rombel->count()} rombel, {$wali} sudah punya wali kelas", route('admin/kelas'));
        }

        $terisi = StrukturKurikulum::where('tahun_ajaran_id', $tahun->id)->pluck('tingkat')->unique()->all();
        $belumTerisi = array_diff(array_keys($tingkat), $terisi);
        $tambah('kurikulum', 'Kurikulum (JP per tingkat)', $tingkat !== [] && $belumTerisi === [], $tingkat === [] ? 'Belum ada rombel yang tingkatnya terbaca' : (count($terisi).' dari '.count($tingkat).' tingkat terisi'), route('admin/kurikulum', ['ta' => $tahun->id]));

        if (! $semester) {
            return $langkah;
        }

        $peta = TugasMengajarService::peta($semester);
        $tanpaGuru = collect($peta['sel'])->whereNull('guru_id')->count();
        $tambah('tugas', 'Tugas mengajar', $peta['sel'] !== [] && $tanpaGuru === 0, $peta['sel'] === [] ? 'Belum ada mapel yang bisa ditugaskan' : ($tanpaGuru === 0 ? count($peta['sel']).' tugas semuanya sudah ada gurunya' : "{$tanpaGuru} dari ".count($peta['sel']).' tugas belum ada gurunya'), route('admin/tugas-mengajar', ['semester' => $semester->id]));

        $hariTerpasang = collect(JamPelajaranTemplate::where('tahun_ajaran_id', $tahun->id)->get())->flatMap(fn ($t) => $t->hariUrut())->unique()->all();
        $hariBelum = array_values(array_diff(PengaturanAkademik::hariSekolah(), $hariTerpasang));
        $tambah('jam', 'Jam pelajaran', $hariTerpasang !== [] && $hariBelum === [], $hariTerpasang === [] ? 'Belum ada template jam' : ($hariBelum === [] ? 'Semua hari sekolah sudah punya jam' : count($hariBelum).' hari sekolah belum punya jam'), route('admin/jam-pelajaran', ['ta' => $tahun->id]));

        $ringkas = JadwalDrafService::ringkasan($semester);
        $lengkap = collect($ringkas['rombel'])->where('lengkap', true)->count();
        $adaDraf = JadwalDraf::where('semester_id', $semester->id)->exists();
        $tambah('susun', 'Susun jadwal', $adaDraf && $ringkas['bentrok'] === [] && $lengkap === count($ringkas['rombel']), ! $adaDraf ? 'Belum ada draf' : "{$lengkap} dari ".count($ringkas['rombel']).' rombel lengkap'.($ringkas['bentrok'] ? ', '.count($ringkas['bentrok']).' bentrok' : ''), route('admin/susun-jadwal', ['semester' => $semester->id]));

        $log = JadwalTerbitLog::where('semester_id', $semester->id)->latest('id')->first();
        $tambah('terbit', 'Terbitkan', $log !== null, $log ? 'Terakhir berlaku mulai '.$log->berlaku_mulai->translatedFormat('d M Y') : 'Belum diterbitkan', route('admin/susun-jadwal', ['semester' => $semester->id, 'tab' => 'terbit']));

        return $langkah;
    }
}
