<?php

namespace App\Support;

use App\Jadwal;
use App\JadwalDraf;
use App\KetersediaanGuru;
use App\Semester;
use App\TugasMengajar;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Draf jadwal: menerjemahkan nomor jam pelajaran menjadi jam, bentuk data untuk layar, dan ringkasan kelengkapan. */
class JadwalDrafService
{
    /**
     * Jam sebuah blok: dari jam pelajaran ke-$a sampai ke-$b pada template hari itu.
     *
     * @return array{mulai: string, selesai: string, jp: int}
     *
     * @throws ValidationException
     */
    public static function hitungSlot(Semester $semester, int $hari, int $a, int $b): array
    {
        $nama = Jadwal::HARI[$hari] ?? "hari {$hari}";
        $galat = fn (string $pesan) => throw ValidationException::withMessages(['jam_ke_mulai' => $pesan]);

        $slots = JamPelajaranService::slotHari($semester, $hari);
        if ($slots === null) {
            $galat("{$nama} belum dipasang ke template jam pelajaran. Atur dulu di menu Jam Pelajaran.");
        }
        if ($b < $a) {
            $galat('Jam selesai harus sama dengan atau setelah jam mulai.');
        }

        $pelajaran = $slots->where('jenis', 'pelajaran')->keyBy('jam_ke');
        $awal = $pelajaran->get($a);
        $akhir = $pelajaran->get($b);
        if (! $awal || ! $akhir) {
            $galat('Jam ke-'.(! $awal ? $a : $b)." tidak ada pada template {$nama}.");
        }

        $potong = $slots->first(fn ($s) => $s->urutan > $awal->urutan && $s->urutan < $akhir->urutan && ! $s->isPelajaran());
        if ($potong) {
            $galat('Blok ini melewati '.mb_strtolower($potong->label ?: $potong->jenis)." ({$potong->mulai_hm}–{$potong->selesai_hm}). Pecah menjadi dua blok.");
        }

        return ['mulai' => CekBentrokJadwal::detik($awal->mulai_hm), 'selesai' => CekBentrokJadwal::detik($akhir->selesai_hm), 'jp' => $b - $a + 1];
    }

    /**
     * Hari yang ditampilkan di grid: hari sekolah menurut pengaturan, ditambah hari mana pun (Senin–Minggu) yang sudah dipasangi template jam.
     * Slot null = hari sekolah yang belum punya template.
     *
     * @return array<int, array{no: int, nama: string, slots: ?array}>
     */
    public static function hariDanSlot(Semester $semester): array
    {
        $hari = array_unique(array_merge(PengaturanAkademik::hariSekolah(), array_keys(JamPelajaranService::hariTerpakai($semester->tahun_ajaran_id))));
        sort($hari);

        return array_map(fn (int $no) => [
            'no' => $no, 'nama' => Jadwal::HARI[$no],
            'slots' => JamPelajaranService::slotHari($semester, $no)?->map->untukJson()->values()->all(),
        ], $hari);
    }

    /** @return array<string, mixed> */
    public static function bentuk(JadwalDraf $d): array
    {
        return [
            'id' => $d->id, 'rombel_id' => $d->rombel_id, 'rombel' => $d->rombel?->nama_kelas, 'tugas_id' => $d->tugas_mengajar_id,
            'mapel_id' => $d->tugas?->mapel_id, 'mapel' => $d->tugas?->mapel?->mapel_nama, 'guru_id' => $d->tugas?->guru_id, 'guru' => $d->tugas?->guru?->nama_guru,
            'hari' => $d->hari, 'jam_ke_mulai' => $d->jam_ke_mulai, 'jam_ke_selesai' => $d->jam_ke_selesai, 'mulai' => $d->mulai, 'selesai' => $d->selesai, 'jp' => $d->jp, 'ruang' => $d->ruang,
        ];
    }

    /** @return Collection<int, JadwalDraf> */
    public static function untukRombel(Semester $semester, int $rombelId): Collection
    {
        return JadwalDraf::where('semester_id', $semester->id)->where('rombel_id', $rombelId)->with(['tugas.mapel:id,mapel_nama', 'tugas.guru:id,nama_guru', 'rombel:id,nama_kelas'])->orderBy('hari')->orderBy('jam_mulai')->get();
    }

    /** @return Collection<int, JadwalDraf> */
    public static function untukGuru(Semester $semester, int $guruId): Collection
    {
        return JadwalDraf::where('semester_id', $semester->id)->whereHas('tugas', fn ($q) => $q->where('guru_id', $guruId))
            ->with(['tugas.mapel:id,mapel_nama', 'tugas.guru:id,nama_guru', 'rombel:id,nama_kelas'])->orderBy('hari')->orderBy('jam_mulai')->get();
    }

    /** JP terjadwal tiap tugas: tugas_mengajar_id => jp. @return array<int, int> */
    public static function jpPerTugas(Semester $semester): array
    {
        return JadwalDraf::where('semester_id', $semester->id)->selectRaw('tugas_mengajar_id, sum(jp) as jp')->groupBy('tugas_mengajar_id')->pluck('jp', 'tugas_mengajar_id')->map(fn ($v) => (int) $v)->all();
    }

    /** Tugas satu rombel beserta sisa JP-nya: bahan pilihan saat mengisi sel. @return array<int, array<string, mixed>> */
    public static function tugasRombel(Semester $semester, int $rombelId): array
    {
        $aktif = collect(TugasMengajarService::peta($semester)['sel'])->where('r', $rombelId)->pluck('m')->all();
        $terjadwal = self::jpPerTugas($semester);

        return TugasMengajar::where('semester_id', $semester->id)->where('rombel_id', $rombelId)->whereIn('mapel_id', $aktif)->with(['mapel:id,mapel_nama', 'guru:id,nama_guru'])->get()
            ->map(fn (TugasMengajar $t) => [
                'id' => $t->id, 'mapel_id' => $t->mapel_id, 'mapel' => $t->mapel?->mapel_nama, 'guru_id' => $t->guru_id, 'guru' => $t->guru?->nama_guru,
                'jp' => $t->jp_per_minggu, 'terjadwal' => $terjadwal[$t->id] ?? 0, 'sisa' => $t->jp_per_minggu - ($terjadwal[$t->id] ?? 0),
            ])->sortBy('mapel')->values()->all();
    }

    /**
     * Kelengkapan per rombel: JP ditugaskan vs terjadwal, tugas yang masih punya sisa JP, dan sel yang belum ada gurunya.
     *
     * @return array{rombel: array<int, array<string, mixed>>, bentrok: array<int, string>}
     */
    public static function ringkasan(Semester $semester): array
    {
        $peta = TugasMengajarService::peta($semester);
        $sel = collect($peta['sel']);
        $namaMapel = collect($peta['mapel'])->pluck('nama', 'id');
        $tugas = TugasMengajar::where('semester_id', $semester->id)->get()->keyBy(fn ($t) => $t->rombel_id.'-'.$t->mapel_id);
        $terjadwal = self::jpPerTugas($semester);

        $rombel = [];
        foreach ($peta['rombel'] as $r) {
            $ditugaskan = 0;
            $jadwal = 0;
            $sisa = [];
            $belumGuru = 0;

            foreach ($sel->where('r', $r['id']) as $s) {
                $t = $tugas->get($r['id'].'-'.$s['m']);
                if (! $t || ! $t->guru_id) {
                    $belumGuru++;
                }
                $jp = $t?->jp_per_minggu ?? $s['jp'];
                $sudah = $t ? ($terjadwal[$t->id] ?? 0) : 0;
                $ditugaskan += $jp;
                $jadwal += $sudah;
                if ($sudah !== $jp) {
                    $sisa[] = ['mapel' => $namaMapel[$s['m']] ?? '-', 'jp' => $jp, 'terjadwal' => $sudah, 'sisa' => $jp - $sudah, 'tanpa_guru' => ! $t?->guru_id];
                }
            }

            $rombel[] = ['id' => $r['id'], 'nama' => $r['nama'], 'ditugaskan' => $ditugaskan, 'terjadwal' => $jadwal, 'belum_guru' => $belumGuru, 'sisa' => $sisa, 'lengkap' => $ditugaskan > 0 && $sisa === []];
        }

        return ['rombel' => $rombel, 'bentrok' => CekBentrokJadwal::semuaBentrokDraf($semester)];
    }

    /** @return Collection<int, KetersediaanGuru> */
    public static function ketersediaan(Semester $semester, int $guruId): Collection
    {
        return KetersediaanGuru::where('semester_id', $semester->id)->where('guru_id', $guruId)->orderBy('hari')->orderBy('mulai')->get();
    }
}
