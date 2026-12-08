<?php

namespace App\Support;

use App\Guru;
use App\Jadwal;
use App\JadwalDraf;
use App\JadwalTerbitLog;
use App\LogAktivitas;
use App\Semester;
use App\Wa\Kabar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menerbitkan draf ke tabel jadwal. Baris yang tidak berubah dibiarkan; yang berubah atau hilang tidak dihapus,
 * hanya diberi berlaku_sampai = tanggal baru − 1; yang baru dibuat dengan berlaku_mulai = tanggal baru.
 * Dengan begitu data yang menunjuk baris lama (presensi, nilai) tetap benar.
 */
class JadwalTerbitService
{
    /** Tanggal berlaku bawaan: mulai semester, atau hari ini bila semester sudah berjalan. */
    public static function tanggalBawaan(Semester $semester): Carbon
    {
        return today()->gt($semester->mulai) ? today() : $semester->mulai->copy()->startOfDay();
    }

    /** Penanda baris yang sama: rombel, mapel, guru, hari, jam, dan ruang. */
    private static function kunci(int $kelas, int $mapel, ?int $guru, int $hari, string $mulai, string $selesai, ?string $ruang): string
    {
        return implode('|', [$kelas, $mapel, (int) $guru, $hari, CekBentrokJadwal::detik(substr($mulai, 0, 8)), CekBentrokJadwal::detik(substr($selesai, 0, 8)), trim((string) $ruang)]);
    }

    /** @return Collection<int, JadwalDraf> */
    private static function draf(Semester $semester): Collection
    {
        return JadwalDraf::where('semester_id', $semester->id)->with(['tugas.mapel:id,mapel_nama', 'tugas.guru:id,nama_guru', 'rombel:id,nama_kelas'])->get()->filter(fn ($d) => $d->tugas);
    }

    private static function kunciDraf(JadwalDraf $d): string
    {
        return self::kunci($d->rombel_id, $d->tugas->mapel_id, $d->tugas->guru_id, $d->hari, $d->jam_mulai, $d->jam_selesai, $d->ruang);
    }

    /** Baris jadwal yang sedang berlaku pada tanggal itu. @return Collection<int, Jadwal> */
    private static function hidup(Semester $semester, Carbon $tanggal): Collection
    {
        return Jadwal::where('semester_id', $semester->id)->get()->filter(
            fn (Jadwal $j) => (! $j->berlaku_mulai || $j->berlaku_mulai->lte($tanggal)) && (! $j->berlaku_sampai || $j->berlaku_sampai->gte($tanggal)),
        );
    }

    private static function tanggalTerakhir(Semester $semester): ?Carbon
    {
        $terakhir = JadwalTerbitLog::where('semester_id', $semester->id)->max('berlaku_mulai');

        return $terakhir ? Carbon::parse($terakhir)->startOfDay() : null;
    }

    /**
     * Pratinjau sebelum menerbitkan: yang menghalangi (bentrok, draf kosong, tanggal), yang hanya informasi, dan perubahan yang akan terjadi.
     *
     * @return array<string, mixed>
     */
    public static function rencana(Semester $semester, Carbon $mulai): array
    {
        $draf = self::draf($semester);
        $hidup = self::hidup($semester, $mulai);
        $pool = $draf->groupBy(fn ($d) => self::kunciDraf($d))->map->count()->all();

        $tetap = 0;
        $diakhiri = [];
        foreach ($hidup as $j) {
            $k = self::kunci($j->kelas_id, $j->mapel_id, $j->guru_id, $j->hari, $j->jam_mulai, $j->jam_selesai, $j->ruang);
            if (($pool[$k] ?? 0) > 0) {
                $pool[$k]--;
                $tetap++;
            } else {
                $diakhiri[] = $j;
            }
        }
        $ditambah = array_sum($pool);

        $guruIds = collect($diakhiri)->pluck('guru_id')->filter()->all();
        foreach ($draf as $d) {
            $k = self::kunciDraf($d);
            // draf yang tidak punya padanan lama = baris baru; gurunya ikut diberi tahu
            if (($pool[$k] ?? 0) > 0) {
                $pool[$k]--;
                $d->tugas->guru_id && $guruIds[] = $d->tugas->guru_id;
            }
        }
        $guruIds = array_values(array_unique($guruIds));

        $ringkasan = JadwalDrafService::ringkasan($semester);
        $beban = collect(TugasMengajarService::beban($semester))->filter(fn ($b) => $b['jp'] > 0 && $b['status'] === 'kurang');
        $terakhir = self::tanggalTerakhir($semester);

        $tanggalSalah = null;
        if ($mulai->lt($semester->mulai) || $mulai->gt($semester->selesai)) {
            $tanggalSalah = 'Tanggal berlaku harus di dalam semester ('.$semester->mulai->translatedFormat('d M Y').' – '.$semester->selesai->translatedFormat('d M Y').').';
        } elseif ($terakhir && $mulai->lt($terakhir)) {
            $tanggalSalah = 'Tanggal berlaku tidak boleh lebih awal dari penerbitan sebelumnya ('.$terakhir->translatedFormat('d M Y').').';
        }

        return [
            'berlaku_mulai' => $mulai->toDateString(),
            'bentrok' => $ringkasan['bentrok'],
            'draf_kosong' => $draf->isEmpty(),
            'tanggal_salah' => $tanggalSalah,
            'bisa' => $ringkasan['bentrok'] === [] && $draf->isNotEmpty() && $tanggalSalah === null,
            'jp_belum' => (int) collect($ringkasan['rombel'])->sum(fn ($r) => collect($r['sisa'])->where('sisa', '>', 0)->sum('sisa')),
            'rombel_belum_lengkap' => collect($ringkasan['rombel'])->where('lengkap', false)->pluck('nama')->values()->all(),
            'blok_tanpa_guru' => $draf->filter(fn ($d) => ! $d->tugas->guru_id)->count(),
            'guru_kurang' => $beban->map(fn ($b) => ['nama' => $b['nama'], 'jp' => $b['jp']])->values()->all(),
            'ditambah' => $ditambah,
            'diakhiri' => count($diakhiri),
            // jadwal lama (belum punya tugas mengajar) yang tidak ada di draf: akan berakhir. Biasanya tanda draf belum dibangun dari jadwal lama.
            'lama_tanpa_draf' => collect($diakhiri)->filter(fn ($j) => $j->tugas_mengajar_id === null)->count(),
            'tetap' => $tetap,
            'guru' => Guru::whereIn('id', $guruIds)->orderBy('nama_guru')->pluck('nama_guru')->all(),
        ];
    }

    /**
     * @throws ValidationException bila masih ada bentrok, draf kosong, atau tanggal tidak sah
     */
    public static function terbitkan(Semester $semester, Carbon $mulai, ?int $oleh = null): JadwalTerbitLog
    {
        Periode::pastikanTerbuka($semester);

        $log = DB::transaction(function () use ($semester, $mulai, $oleh) {
            // dikunci supaya dua penerbitan bersamaan tidak saling menimpa
            Semester::whereKey($semester->id)->lockForUpdate()->first();

            $rencana = self::rencana($semester, $mulai);
            if ($rencana['tanggal_salah']) {
                throw ValidationException::withMessages(['berlaku_mulai' => $rencana['tanggal_salah']]);
            }
            if ($rencana['draf_kosong']) {
                throw ValidationException::withMessages(['draf' => 'Draf jadwal masih kosong. Isi dulu di Susun Jadwal; jadwal yang sedang berlaku tidak akan dikosongkan.']);
            }
            if ($rencana['bentrok']) {
                throw ValidationException::withMessages(['bentrok' => 'Masih ada '.count($rencana['bentrok']).' bentrok pada draf. Selesaikan dulu: '.$rencana['bentrok'][0]]);
            }

            $kemarin = $mulai->copy()->subDay()->toDateString();
            $pool = self::draf($semester)->groupBy(fn ($d) => self::kunciDraf($d))->map(fn ($g) => $g->values());
            $guruIds = [];
            $tetap = 0;
            $diakhiri = 0;

            foreach (self::hidup($semester, $mulai) as $j) {
                $k = self::kunci($j->kelas_id, $j->mapel_id, $j->guru_id, $j->hari, $j->jam_mulai, $j->jam_selesai, $j->ruang);
                if ($pool->has($k) && $pool[$k]->isNotEmpty()) {
                    $d = $pool[$k]->shift();
                    $j->updateQuietly(['tugas_mengajar_id' => $d->tugas_mengajar_id, 'jam_ke_mulai' => $d->jam_ke_mulai, 'jam_ke_selesai' => $d->jam_ke_selesai]);
                    $tetap++;

                    continue;
                }

                $j->guru_id && $guruIds[] = $j->guru_id;
                $diakhiri++;
                // Baris yang baru mulai berlaku pada tanggal ini (atau sesudahnya) belum pernah dipakai: diganti, bukan diakhiri.
                $j->berlaku_mulai && $j->berlaku_mulai->gte($mulai) ? $j->delete() : $j->update(['berlaku_sampai' => $kemarin]);
            }

            $ditambah = 0;
            foreach ($pool as $sisa) {
                foreach ($sisa as $d) {
                    Jadwal::create([
                        'semester_id' => $semester->id, 'kelas_id' => $d->rombel_id, 'mapel_id' => $d->tugas->mapel_id, 'guru_id' => $d->tugas->guru_id,
                        'hari' => $d->hari, 'jam_mulai' => $d->jam_mulai, 'jam_selesai' => $d->jam_selesai, 'ruang' => $d->ruang,
                        'tugas_mengajar_id' => $d->tugas_mengajar_id, 'jam_ke_mulai' => $d->jam_ke_mulai, 'jam_ke_selesai' => $d->jam_ke_selesai,
                        'berlaku_mulai' => $mulai->toDateString(), 'berlaku_sampai' => null,
                    ]);
                    $d->tugas->guru_id && $guruIds[] = $d->tugas->guru_id;
                    $ditambah++;
                }
            }

            $guruIds = array_values(array_unique($guruIds));

            return JadwalTerbitLog::create([
                'semester_id' => $semester->id, 'berlaku_mulai' => $mulai->toDateString(), 'oleh' => $oleh,
                'ringkasan' => ['ditambah' => $ditambah, 'diakhiri' => $diakhiri, 'tetap' => $tetap, 'guru_ids' => $guruIds],
            ]);
        });

        LogAktivitas::catat('jadwal.terbit', "Jadwal {$semester->label} diterbitkan, berlaku mulai {$mulai->translatedFormat('d F Y')}: +{$log->ringkasan['ditambah']}, diakhiri {$log->ringkasan['diakhiri']}, tetap {$log->ringkasan['tetap']}.", null, ['semester_id' => $semester->id]);

        // Guru yang jadwalnya berubah diberi tahu lewat WhatsApp (bila modulnya aktif). Notifikasi di aplikasi dibaca dari riwayat ini.
        foreach (Guru::whereIn('id', $log->ringkasan['guru_ids'])->get() as $guru) {
            Kabar::jadwalBerubah($guru, $mulai, $log->id);
        }

        return $log;
    }

    /** Riwayat penerbitan terbaru. @return array<int, array<string, mixed>> */
    public static function riwayat(Semester $semester, int $batas = 20): array
    {
        return JadwalTerbitLog::where('semester_id', $semester->id)->with('pengguna:id,name')->latest('id')->limit($batas)->get()
            ->map(fn (JadwalTerbitLog $l) => [
                'id' => $l->id, 'waktu' => $l->created_at?->translatedFormat('d M Y H:i'), 'berlaku_mulai' => $l->berlaku_mulai->translatedFormat('d M Y'),
                'oleh' => $l->pengguna?->name ?? '-', 'ditambah' => $l->ringkasan['ditambah'] ?? 0, 'diakhiri' => $l->ringkasan['diakhiri'] ?? 0,
                'tetap' => $l->ringkasan['tetap'] ?? 0, 'guru' => count($l->ringkasan['guru_ids'] ?? []),
            ])->all();
    }
}
