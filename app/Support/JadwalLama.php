<?php

namespace App\Support;

use App\Jadwal;
use App\JadwalDraf;
use App\Semester;
use App\TugasMengajar;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Jadwal yang dibuat sebelum ada Tugas Mengajar (satu per satu, tanpa nomor jam) diubah menjadi bahan penjadwalan baru:
 * tiap kombinasi (rombel, mapel) menjadi satu tugas mengajar, tiap baris jadwal menjadi satu blok draf.
 * Aman dijalankan berulang: yang sudah ada dilewati. Baris jadwal tidak diubah selain penautan ke tugasnya.
 */
class JadwalLama
{
    /** JP satu blok menurut lamanya: dibulatkan ke atas, minimal 1. */
    public static function jp(string $mulai, string $selesai, ?int $durasiJp = null): int
    {
        $menit = (strtotime('2000-01-01 '.CekBentrokJadwal::detik(substr($mulai, 0, 8))) - strtotime('2000-01-01 '.CekBentrokJadwal::detik(substr($selesai, 0, 8)))) / -60;

        return max(1, (int) ceil($menit / ($durasiJp ?? PengaturanAkademik::durasiJp())));
    }

    /** Nomor jam pelajaran yang tepat menutupi jam itu pada template, atau null bila tidak ada yang pas. @return array{0: int, 1: int}|null */
    public static function petakanKeJam(Semester $semester, int $hari, string $mulai, string $selesai): ?array
    {
        $slots = JamPelajaranService::slotHari($semester, $hari)?->where('jenis', 'pelajaran');
        $awal = $slots?->first(fn ($s) => $s->mulai_hm === substr($mulai, 0, 5));
        $akhir = $slots?->first(fn ($s) => $s->selesai_hm === substr($selesai, 0, 5) && $s->jam_ke >= $awal?->jam_ke);
        if (! $awal || ! $akhir) {
            return null;
        }

        try {
            JadwalDrafService::hitungSlot($semester, $hari, $awal->jam_ke, $akhir->jam_ke);
        } catch (ValidationException) {
            return null; // melewati istirahat
        }

        return [$awal->jam_ke, $akhir->jam_ke];
    }

    /**
     * Bangun tugas mengajar dan draf dari jadwal yang berlaku pada semester itu.
     *
     * @return array{tugas: int, draf: int, dilewati: int} dilewati = baris yang gurunya berbeda dari guru tugasnya (satu rombel-mapel hanya punya satu guru)
     */
    public static function bangun(Semester $semester): array
    {
        $acuan = Carbon::parse(min(today()->toDateString(), $semester->selesai->toDateString()));
        $baris = Jadwal::where('semester_id', $semester->id)->berlakuPada($acuan)->orderBy('id')->get();

        $tugasBaru = 0;
        $drafBaru = 0;
        $dilewati = 0;

        foreach ($baris->groupBy(fn ($j) => $j->kelas_id.'-'.$j->mapel_id) as $kelompok) {
            // guru yang paling banyak mengajar mapel itu di rombel itu menjadi guru tugasnya
            $guruId = $kelompok->whereNotNull('guru_id')->groupBy('guru_id')->sortByDesc(fn ($g) => $g->count())->keys()->first();
            $tugas = TugasMengajar::where(['semester_id' => $semester->id, 'rombel_id' => $kelompok[0]->kelas_id, 'mapel_id' => $kelompok[0]->mapel_id])->first();

            if (! $tugas) {
                $tugas = TugasMengajar::create([
                    'semester_id' => $semester->id, 'rombel_id' => $kelompok[0]->kelas_id, 'mapel_id' => $kelompok[0]->mapel_id, 'guru_id' => $guruId,
                    'jp_per_minggu' => min(60, max(1, $kelompok->filter(fn ($j) => $j->guru_id === $guruId)->sum(fn ($j) => self::jp($j->jam_mulai, $j->jam_selesai)))),
                ]);
                $tugasBaru++;
            }

            foreach ($kelompok as $j) {
                if ($j->guru_id !== $tugas->guru_id) {
                    $dilewati++;

                    continue;
                }

                $jam = self::petakanKeJam($semester, $j->hari, $j->jam_mulai, $j->jam_selesai);
                $j->updateQuietly(['tugas_mengajar_id' => $tugas->id] + ($jam ? ['jam_ke_mulai' => $jam[0], 'jam_ke_selesai' => $jam[1]] : []));

                $ada = JadwalDraf::where(['semester_id' => $semester->id, 'rombel_id' => $j->kelas_id, 'tugas_mengajar_id' => $tugas->id, 'hari' => $j->hari])
                    ->where('jam_mulai', CekBentrokJadwal::detik(substr($j->jam_mulai, 0, 8)))->where('jam_selesai', CekBentrokJadwal::detik(substr($j->jam_selesai, 0, 8)))->exists();
                if (! $ada) {
                    JadwalDraf::create([
                        'semester_id' => $semester->id, 'rombel_id' => $j->kelas_id, 'tugas_mengajar_id' => $tugas->id, 'hari' => $j->hari,
                        'jam_ke_mulai' => $jam[0] ?? null, 'jam_ke_selesai' => $jam[1] ?? null, 'jp' => $jam ? $jam[1] - $jam[0] + 1 : self::jp($j->jam_mulai, $j->jam_selesai),
                        'jam_mulai' => CekBentrokJadwal::detik(substr($j->jam_mulai, 0, 8)), 'jam_selesai' => CekBentrokJadwal::detik(substr($j->jam_selesai, 0, 8)), 'ruang' => $j->ruang,
                    ]);
                    $drafBaru++;
                }
            }
        }

        return ['tugas' => $tugasBaru, 'draf' => $drafBaru, 'dilewati' => $dilewati];
    }
}
