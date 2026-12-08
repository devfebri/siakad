<?php

namespace App\Support;

use App\Guru;
use App\GuruMapel;
use App\Kelas;
use App\Mapel;
use App\Semester;
use App\StrukturKurikulum;
use App\TugasMengajar;
use Illuminate\Validation\ValidationException;

/** Tabel rombel × mapel untuk satu semester, aturan mengisinya, dan beban mengajar tiap guru. */
class TugasMengajarService
{
    /**
     * @return array{rombel: array<int, array{id: int, nama: string, tingkat: int|null}>, mapel: array<int, array{id: int, nama: string}>, sel: array<int, array<string, mixed>>}
     */
    public static function peta(Semester $semester): array
    {
        $rombel = Kelas::where('tahun_ajaran_id', $semester->tahun_ajaran_id)->orderBy('nama_kelas')->get(['id', 'nama_kelas', 'tingkat'])
            ->map(fn (Kelas $k) => ['id' => $k->id, 'nama' => $k->nama_kelas, 'tingkat' => Tingkat::angka($k->tingkat, $k->nama_kelas)]);

        $struktur = StrukturKurikulum::where('tahun_ajaran_id', $semester->tahun_ajaran_id)->get(['tingkat', 'mapel_id', 'jp_per_minggu']);
        $perTingkat = $struktur->groupBy('tingkat');
        $tugas = TugasMengajar::where('semester_id', $semester->id)->get()->keyBy(fn ($t) => $t->rombel_id.'-'.$t->mapel_id);

        $sel = [];
        foreach ($rombel as $r) {
            foreach ($perTingkat[$r['tingkat']] ?? [] as $s) {
                $t = $tugas[$r['id'].'-'.$s->mapel_id] ?? null;
                $sel[] = ['r' => $r['id'], 'm' => $s->mapel_id, 'jp_bawaan' => $s->jp_per_minggu, 'jp' => $t?->jp_per_minggu ?? $s->jp_per_minggu, 'guru_id' => $t?->guru_id];
            }
        }

        $mapel = Mapel::whereIn('id', $struktur->pluck('mapel_id')->unique())->orderBy('mapel_nama')->get(['id', 'mapel_nama'])
            ->map(fn ($m) => ['id' => $m->id, 'nama' => $m->mapel_nama]);

        return ['rombel' => $rombel->values()->all(), 'mapel' => $mapel->values()->all(), 'sel' => $sel];
    }

    /**
     * JP kurikulum bila (tahun ajaran semester, tingkat rombel, mapel) diajarkan.
     *
     * @throws ValidationException
     */
    public static function jpBawaan(Semester $semester, Kelas $rombel, int $mapelId): int
    {
        if ($rombel->tahun_ajaran_id !== $semester->tahun_ajaran_id) {
            throw ValidationException::withMessages(['rombel_id' => 'Rombel ini bukan milik tahun ajaran semester yang dipilih.']);
        }

        $tingkat = Tingkat::angka($rombel->tingkat, $rombel->nama_kelas);
        $jp = $tingkat ? (int) StrukturKurikulum::where('tahun_ajaran_id', $semester->tahun_ajaran_id)->where('tingkat', $tingkat)->where('mapel_id', $mapelId)->value('jp_per_minggu') : 0;
        if ($jp <= 0) {
            throw ValidationException::withMessages(['mapel_id' => 'Mapel ini tidak diajarkan di tingkat '.($tingkat ?? 'rombel ini').'. Atur dulu di menu Kurikulum.']);
        }

        return $jp;
    }

    /**
     * Isi satu sel. Mengembalikan 'tidak_mengampu' = true bila guru dipilih tetapi tidak mengampu mapel itu (diizinkan pada mode sesuai_mapel).
     *
     * @return array{jp: int, guru_id: ?int, tidak_mengampu: bool}
     *
     * @throws ValidationException
     */
    public static function isi(Semester $semester, Kelas $rombel, int $mapelId, ?int $guruId, ?int $jp = null): array
    {
        $bawaan = self::jpBawaan($semester, $rombel, $mapelId);
        $tidakMengampu = false;

        if ($guruId !== null) {
            $guru = Guru::findOrFail($guruId);
            $tidakMengampu = ! in_array($mapelId, MapelGuru::idDiampu($guru), true);
            if ($tidakMengampu && PengaturanAkademik::modePilihGuru() === 'ketat') {
                throw ValidationException::withMessages(['guru_id' => "{$guru->nama_guru} belum mengampu mapel ini. Tambahkan mapelnya di Data Guru, atau ubah pilihan guru di Pengaturan > Akademik."]);
            }
            $tidakMengampu = $tidakMengampu && PengaturanAkademik::modePilihGuru() === 'sesuai_mapel';
        }

        $t = TugasMengajar::updateOrCreate(
            ['semester_id' => $semester->id, 'rombel_id' => $rombel->id, 'mapel_id' => $mapelId],
            ['guru_id' => $guruId, 'jp_per_minggu' => $jp ?: $bawaan],
        );

        return ['jp' => $t->jp_per_minggu, 'guru_id' => $t->guru_id, 'tidak_mengampu' => $tidakMengampu];
    }

    /**
     * Beban mengajar tiap guru pada semester itu. Hanya tugas yang masih ada di kurikulum yang dihitung.
     * "terjadwal" = JP tugas guru itu yang sudah ditempatkan di draf jadwal.
     *
     * @return array<int, array{guru_id: int, nama: string, jp: int, status: string, mapel: array<int, string>, rombel: array<int, string>, terjadwal: int}>
     */
    public static function beban(Semester $semester): array
    {
        $peta = self::peta($semester);
        $aktif = collect($peta['sel'])->keyBy(fn ($s) => $s['r'].'-'.$s['m']);
        $namaRombel = collect($peta['rombel'])->pluck('nama', 'id');
        $namaMapel = collect($peta['mapel'])->pluck('nama', 'id');

        $terjadwal = JadwalDrafService::jpPerTugas($semester);
        $perGuru = [];
        foreach (TugasMengajar::where('semester_id', $semester->id)->whereNotNull('guru_id')->get() as $t) {
            if (! $aktif->has($t->rombel_id.'-'.$t->mapel_id)) {
                continue;
            }
            $perGuru[$t->guru_id]['jp'] = ($perGuru[$t->guru_id]['jp'] ?? 0) + $t->jp_per_minggu;
            $perGuru[$t->guru_id]['terjadwal'] = ($perGuru[$t->guru_id]['terjadwal'] ?? 0) + ($terjadwal[$t->id] ?? 0);
            $perGuru[$t->guru_id]['mapel'][$t->mapel_id] = $namaMapel[$t->mapel_id] ?? '-';
            $perGuru[$t->guru_id]['rombel'][] = $namaRombel[$t->rombel_id] ?? '-';
        }

        $hasil = [];
        foreach (Guru::orderBy('nama_guru')->get(['id', 'nama_guru']) as $g) {
            $jp = $perGuru[$g->id]['jp'] ?? 0;
            $hasil[] = [
                'guru_id' => $g->id, 'nama' => $g->nama_guru, 'jp' => $jp, 'status' => PengaturanAkademik::statusBeban($jp),
                'mapel' => array_values($perGuru[$g->id]['mapel'] ?? []), 'rombel' => $perGuru[$g->id]['rombel'] ?? [], 'terjadwal' => $perGuru[$g->id]['terjadwal'] ?? 0,
            ];
        }

        return $hasil;
    }

    /** Guru untuk pemilih: id, nama, dan id mapel yang diampu. @return array<int, array{id: int, nama: string, mapel: array<int, int>}> */
    public static function daftarGuru(): array
    {
        $diampu = GuruMapel::get(['guru_id', 'mapel_id'])->groupBy('guru_id');

        return Guru::orderBy('nama_guru')->get(['id', 'nama_guru', 'mapel_id'])
            ->map(fn (Guru $g) => ['id' => $g->id, 'nama' => $g->nama_guru, 'mapel' => ($diampu[$g->id] ?? collect())->pluck('mapel_id')->map(fn ($m) => (int) $m)->all() ?: array_filter([(int) $g->mapel_id])])
            ->values()->all();
    }

    /** Semester yang menjadi sumber salinan: semester lain di tahun ajaran yang sama bila punya tugas, selain itu semester terakhir tahun sebelumnya. */
    public static function sumberSalinan(Semester $semester): ?Semester
    {
        $punya = fn (Semester $s) => TugasMengajar::where('semester_id', $s->id)->exists();

        $serumpun = Semester::where('tahun_ajaran_id', $semester->tahun_ajaran_id)->where('id', '!=', $semester->id)->orderBy('mulai')->get()->first($punya);
        if ($serumpun) {
            return $serumpun;
        }

        return Semester::where('mulai', '<', $semester->mulai)->where('tahun_ajaran_id', '!=', $semester->tahun_ajaran_id)->orderByDesc('mulai')->get()->first($punya);
    }
}
