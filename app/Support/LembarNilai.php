<?php

namespace App\Support;

use App\Absensi;
use App\Guru;
use App\Jadwal;
use App\Kelas;
use App\Mapel;
use App\Nilai;
use App\Penilaian;
use App\Semester;
use App\Siswa;
use App\TugasMengajar;
use Illuminate\Support\Collection;

/** Isi lembar nilai: siswa, nilai manual, nilai absensi, dan pasangan rombel-mapel yang diajar guru. */
class LembarNilai
{
    /**
     * Pasangan rombel-mapel yang diampu guru pada semester itu: dari tugas mengajar; bila belum ada, dari jadwal;
     * bila itu pun kosong, mapel yang diampu di semua rombel tahun ajaran tersebut.
     *
     * @return Collection<int, array{rombel: Kelas, mapel: Mapel}>
     */
    public static function pasanganGuru(Guru $guru, Semester $semester): Collection
    {
        $pasangan = TugasMengajar::where('semester_id', $semester->id)->where('guru_id', $guru->id)->get(['rombel_id', 'mapel_id'])
            ->map(fn ($t) => [$t->rombel_id, $t->mapel_id]);
        $mapelDiampu = MapelGuru::idMapel($guru, $semester);

        if ($pasangan->isEmpty()) {
            $pasangan = Jadwal::where('semester_id', $semester->id)->where('guru_id', $guru->id)->whereIn('mapel_id', $mapelDiampu)
                ->get(['kelas_id', 'mapel_id'])->map(fn ($j) => [$j->kelas_id, $j->mapel_id]);
        }
        if ($pasangan->isEmpty()) {
            $pasangan = Kelas::where('tahun_ajaran_id', $semester->tahun_ajaran_id)->pluck('id')
                ->crossJoin($mapelDiampu)->map(fn ($p) => [$p[0], $p[1]]);
        }

        $rombel = Kelas::whereIn('id', $pasangan->pluck(0))->get()->keyBy('id');
        $mapel = Mapel::whereIn('id', $pasangan->pluck(1))->get()->keyBy('id');

        return $pasangan->unique(fn ($p) => $p[0].'-'.$p[1])
            ->filter(fn ($p) => $rombel->has($p[0]) && $mapel->has($p[1]))
            ->map(fn ($p) => ['rombel' => $rombel[$p[0]], 'mapel' => $mapel[$p[1]]])
            ->sortBy(fn ($p) => $p['rombel']->nama_kelas.'|'.$p['mapel']->mapel_nama)->values();
    }

    /**
     * Siswa pada lembar. Selama masih bisa diubah: anggota rombel saat ini. Setelah permanen: siswa yang punya nilai
     * di lembar itu, supaya isinya tidak berubah ketika siswa pindah atau naik kelas.
     */
    public static function siswa(Penilaian $p): Collection
    {
        $query = Siswa::query();
        if ($p->bisaDiubah()) {
            $query->where(fn ($q) => $q->where('kelas_id', $p->rombel_id)->orWhereIn('id', $p->rombel->anggota()->pluck('siswa.id')));
        } else {
            $query->whereIn('id', self::nilaiQuery($p)->pluck('siswa_id'));
        }

        return $query->orderBy('nama_siswa')->get(['id', 'nisn', 'nama_siswa']);
    }

    /** Baris tabel nilai milik lembar ini. */
    public static function nilaiQuery(Penilaian $p)
    {
        return Nilai::where('semester_id', $p->semester_id)->where('mapel_id', $p->mapel_id)->where('kelas_id', $p->rombel_id);
    }

    /**
     * Persentase hadir selama semester dari modul absensi (izin, sakit, alpa tidak dihitung hadir).
     *
     * @return array<int, float> siswa_id => 0..100; siswa tanpa catatan absensi tidak ada di dalamnya
     */
    public static function absensi(Semester $semester, Collection $siswaId): array
    {
        return Absensi::whereIn('siswa_id', $siswaId)
            ->whereBetween('tanggal', [$semester->mulai->toDateString(), $semester->selesai->toDateString()])
            ->get(['siswa_id', 'status'])->groupBy('siswa_id')
            ->map(fn ($a) => round($a->where('status', 'hadir')->count() / $a->count() * 100, 2))->all();
    }

    /**
     * Baris lembar: nilai tiap komponen dan nilai akhir. Absensi dihitung langsung selama lembar masih bisa diubah,
     * dan memakai salinan yang tersimpan sesudah permanen.
     *
     * @return Collection<int, array{id: int, nisn: string, nama: string, absensi: ?float, tugas: ?float, uh: ?float, uts: ?float, uas: ?float, akhir: ?float}>
     */
    public static function baris(Penilaian $p): Collection
    {
        $siswa = self::siswa($p);
        $nilai = self::nilaiQuery($p)->get()->groupBy('siswa_id');
        $absensi = $p->bisaDiubah() ? self::absensi($p->semester, $siswa->pluck('id')) : [];
        $bobot = $p->bobot();

        return $siswa->map(function (Siswa $s) use ($p, $nilai, $absensi, $bobot) {
            $per = $nilai->get($s->id, collect())->pluck('nilai', 'jenis')->all();
            $per['absensi'] = $p->bisaDiubah() ? ($absensi[$s->id] ?? null) : ($per['absensi'] ?? null);

            $baris = ['id' => $s->id, 'nisn' => $s->nisn, 'nama' => $s->nama_siswa];
            foreach (array_keys(Nilai::KOMPONEN) as $k) {
                $baris[$k] = $per[$k] ?? null;
            }

            return $baris + ['akhir' => $p->bobotLengkap() ? Nilai::nilaiAkhir($per, $bobot) : null];
        })->values();
    }
}
