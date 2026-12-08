<?php

namespace App\Support;

use App\Guru;
use App\GuruMapel;
use App\Semester;
use App\TugasMengajar;

/**
 * Mapel apa yang menjadi hak seorang guru. Urutan sumber kebenaran:
 *  1. tugas mengajar pada semester itu (dan rombel itu, bila disebut);
 *  2. bila guru belum punya tugas mengajar di semester itu: "Mapel yang Diampu" (guru_mapel);
 *  3. bila kosong: kolom lama guru.mapel_id.
 */
class MapelGuru
{
    /** @return array<int, int> id mapel */
    public static function idMapel(Guru $guru, ?Semester $semester = null, ?int $rombelId = null): array
    {
        if ($semester && $semester->exists) {
            $tugas = TugasMengajar::where('semester_id', $semester->id)->where('guru_id', $guru->id);
            if ((clone $tugas)->exists()) {
                return $tugas->when($rombelId, fn ($q) => $q->where('rombel_id', $rombelId))->pluck('mapel_id')->unique()->values()->all();
            }
        }

        return self::idDiampu($guru);
    }

    /** Mapel yang diampu menurut data guru (guru_mapel, lalu guru.mapel_id). @return array<int, int> */
    public static function idDiampu(Guru $guru): array
    {
        $diampu = GuruMapel::where('guru_id', $guru->id)->pluck('mapel_id')->all();

        return $diampu ?: array_filter([$guru->mapel_id]);
    }

    public static function boleh(Guru $guru, int $mapelId, ?Semester $semester = null, ?int $rombelId = null): bool
    {
        return in_array($mapelId, self::idMapel($guru, $semester, $rombelId), true);
    }
}
