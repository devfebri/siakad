<?php

namespace App\Support;

use App\Jadwal;
use App\JadwalDraf;
use App\Kelas;
use App\Semester;
use App\StrukturKurikulum;
use App\TahunAjaran;
use App\TugasMengajar;

/**
 * "Salin jadwal" saat membuka tahun ajaran baru: yang disalin adalah bahan penjadwalan (kurikulum, jam pelajaran, tugas mengajar, dan draf)
 * ke semester Ganjil tahun baru, bukan jadwal terbit. Jadwal baru berlaku setelah admin memeriksa drafnya lalu menerbitkannya.
 */
class SalinPenjadwalan
{
    /**
     * @param  array<int, Kelas>  $peta  id rombel lama => rombel baru
     * @return array{tugas: int, draf: int}
     */
    public static function salin(TahunAjaran $asal, TahunAjaran $baru, array $peta): array
    {
        $sumber = Semester::where('tahun_ajaran_id', $asal->id)->orderByDesc('mulai')->get()->first(
            fn (Semester $s) => TugasMengajar::where('semester_id', $s->id)->exists() || JadwalDraf::where('semester_id', $s->id)->exists() || Jadwal::where('semester_id', $s->id)->exists(),
        );
        $ganjil = $baru->semester->firstWhere('jenis', 'Ganjil');
        if (! $sumber || ! $ganjil) {
            return ['tugas' => 0, 'draf' => 0];
        }

        JadwalLama::bangun($sumber); // jadwal lama yang belum punya tugas mengajar ikut dibawa

        foreach (StrukturKurikulum::where('tahun_ajaran_id', $asal->id)->get() as $s) {
            StrukturKurikulum::firstOrCreate(['tahun_ajaran_id' => $baru->id, 'tingkat' => $s->tingkat, 'mapel_id' => $s->mapel_id], ['jp_per_minggu' => $s->jp_per_minggu]);
        }
        JamPelajaranService::salin($baru, $asal);

        $petaTugas = [];
        $tugas = 0;
        foreach (TugasMengajar::where('semester_id', $sumber->id)->get() as $t) {
            if (! isset($peta[$t->rombel_id])) {
                continue;
            }
            $petaTugas[$t->id] = TugasMengajar::firstOrCreate(
                ['semester_id' => $ganjil->id, 'rombel_id' => $peta[$t->rombel_id]->id, 'mapel_id' => $t->mapel_id],
                ['guru_id' => $t->guru_id, 'jp_per_minggu' => $t->jp_per_minggu],
            )->id;
            $tugas++;
        }

        $draf = 0;
        foreach (JadwalDraf::where('semester_id', $sumber->id)->get() as $d) {
            if (! isset($peta[$d->rombel_id], $petaTugas[$d->tugas_mengajar_id])) {
                continue;
            }
            JadwalDraf::create([
                'semester_id' => $ganjil->id, 'rombel_id' => $peta[$d->rombel_id]->id, 'tugas_mengajar_id' => $petaTugas[$d->tugas_mengajar_id], 'hari' => $d->hari,
                'jam_ke_mulai' => $d->jam_ke_mulai, 'jam_ke_selesai' => $d->jam_ke_selesai, 'jp' => $d->jp, 'jam_mulai' => $d->jam_mulai, 'jam_selesai' => $d->jam_selesai, 'ruang' => $d->ruang,
            ]);
            $draf++;
        }

        return ['tugas' => $tugas, 'draf' => $draf];
    }
}
