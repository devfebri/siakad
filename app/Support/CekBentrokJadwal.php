<?php

namespace App\Support;

use App\Jadwal;
use App\JadwalDraf;
use App\KetersediaanGuru;
use App\Semester;
use App\TugasMengajar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat aturan bentrok jadwal: rombel yang sama atau guru yang sama tidak boleh punya dua pelajaran yang jamnya
 * bertumpuk di hari yang sama. Dipakai penambahan jadwal manual (tabel jadwal), penyusunan draf, dan penerbitan.
 */
class CekBentrokJadwal
{
    /** Waktu "07:00" atau "07:00:00" menjadi "07:00:00", agar perbandingan teks konsisten di semua database. */
    public static function detik(string $waktu): string
    {
        return strlen($waktu) === 5 ? $waktu.':00' : $waktu;
    }

    /**
     * Batasi query pada baris yang jamnya bertumpuk dengan [mulai, selesai) di hari itu. Jam berurutan (selesai = mulai) tidak bertumpuk.
     * Kolom jam bawaan jam_mulai/jam_selesai (jadwal, draf); tabel ketersediaan memakai mulai/selesai.
     */
    public static function bertumpuk(Builder $query, int $hari, string $mulai, string $selesai, ?int $kecualiId = null, string $kolomMulai = 'jam_mulai', string $kolomSelesai = 'jam_selesai'): Builder
    {
        return $query->where('hari', $hari)
            ->where($kolomMulai, '<', self::detik($selesai))
            ->where($kolomSelesai, '>', self::detik($mulai))
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId));
    }

    /**
     * Jadwal terbit (tabel jadwal): tolak bila kelas atau guru bentrok. $dasar = query jadwal yang sedang dipakai (mis. semester aktif).
     *
     * @param  array{kelas_id: int, guru_id: ?int, hari: int, jam_mulai: string, jam_selesai: string}  $data
     *
     * @throws ValidationException
     */
    public static function pastikanTidakBentrok(Builder $dasar, array $data, ?Jadwal $abaikan = null): void
    {
        $bertumpuk = fn () => self::bertumpuk(clone $dasar, $data['hari'], $data['jam_mulai'], $data['jam_selesai'], $abaikan?->id);

        if ($bertumpuk()->where('kelas_id', $data['kelas_id'])->exists()) {
            throw ValidationException::withMessages(['jam_mulai' => 'Bentrok: kelas ini sudah punya pelajaran di jam tersebut.']);
        }

        if ($data['guru_id'] && $bertumpuk()->where('guru_id', $data['guru_id'])->exists()) {
            throw ValidationException::withMessages(['guru_id' => 'Bentrok: guru ini sudah mengajar di kelas lain pada jam tersebut.']);
        }
    }

    /**
     * Periksa satu blok draf sebelum disimpan. "errors" menolak penyimpanan; "warnings" hanya memberi tahu.
     *
     * @param  array{rombel_id: int, tugas_id: int, hari: int, jam_ke_mulai: int, jam_ke_selesai: int}  $in
     * @return array{errors: array<int, string>, warnings: array<int, string>, slot: ?array{mulai: string, selesai: string, jp: int}}
     */
    public static function periksaDraf(Semester $semester, array $in, ?int $abaikanId = null): array
    {
        $errors = [];
        $warnings = [];

        $tugas = TugasMengajar::where('semester_id', $semester->id)->where('rombel_id', $in['rombel_id'])->with(['mapel:id,mapel_nama', 'guru:id,nama_guru', 'rombel:id,nama_kelas'])->find($in['tugas_id']);
        if (! $tugas) {
            return ['errors' => ['Tugas mengajar tidak ditemukan pada rombel dan semester ini.'], 'warnings' => [], 'slot' => null];
        }

        try {
            $slot = JadwalDrafService::hitungSlot($semester, (int) $in['hari'], (int) $in['jam_ke_mulai'], (int) $in['jam_ke_selesai']);
        } catch (ValidationException $e) {
            return ['errors' => [collect($e->errors())->flatten()->first()], 'warnings' => [], 'slot' => null];
        }

        $namaHari = Jadwal::HARI[$in['hari']] ?? "hari {$in['hari']}";
        $waktu = fn (string $mulai, string $selesai) => substr($mulai, 0, 5).'–'.substr($selesai, 0, 5);
        $draf = fn () => self::bertumpuk(JadwalDraf::where('semester_id', $semester->id), (int) $in['hari'], $slot['mulai'], $slot['selesai'], $abaikanId);

        // ---- ditolak
        if ($b = $draf()->where('rombel_id', $tugas->rombel_id)->with('tugas.mapel:id,mapel_nama')->first()) {
            $errors[] = "Bentrok: {$tugas->rombel->nama_kelas} sudah punya {$b->tugas?->mapel?->mapel_nama} pada {$namaHari} ".$waktu($b->jam_mulai, $b->jam_selesai).'.';
        }
        if ($tugas->guru_id && ($b = $draf()->whereHas('tugas', fn ($q) => $q->where('guru_id', $tugas->guru_id))->with(['tugas.mapel:id,mapel_nama', 'rombel:id,nama_kelas'])->first())) {
            $errors[] = "Bentrok: {$tugas->guru->nama_guru} sudah mengajar {$b->tugas?->mapel?->mapel_nama} di {$b->rombel?->nama_kelas} pada {$namaHari} ".$waktu($b->jam_mulai, $b->jam_selesai).'.';
        }

        // ---- peringatan
        $mapel = $tugas->mapel?->mapel_nama;
        if (! $tugas->guru_id) {
            $warnings[] = "{$mapel} di {$tugas->rombel->nama_kelas} belum punya guru (isi di menu Tugas Mengajar).";
        }

        $lain = fn () => JadwalDraf::where('semester_id', $semester->id)->where('tugas_mengajar_id', $tugas->id)->when($abaikanId, fn ($q) => $q->whereKeyNot($abaikanId));
        $totalJp = (int) $lain()->sum('jp') + $slot['jp'];
        if ($totalJp > $tugas->jp_per_minggu) {
            $warnings[] = "Total jadwal {$mapel} di {$tugas->rombel->nama_kelas} menjadi {$totalJp} JP, melebihi tugas mengajar ({$tugas->jp_per_minggu} JP).";
        }

        $jpHari = (int) $lain()->where('hari', $in['hari'])->sum('jp') + $slot['jp'];
        if ($jpHari > PengaturanAkademik::maksJpPerHari()) {
            $warnings[] = "{$mapel} di {$tugas->rombel->nama_kelas} pada {$namaHari} menjadi {$jpHari} JP (batas yang disarankan ".PengaturanAkademik::maksJpPerHari().' JP per hari).';
        }

        if ($tugas->guru_id) {
            $tidakBisa = self::bertumpuk(KetersediaanGuru::where('semester_id', $semester->id)->where('guru_id', $tugas->guru_id), (int) $in['hari'], $slot['mulai'], $slot['selesai'], null, 'mulai', 'selesai')->first();
            if ($tidakBisa) {
                $warnings[] = "{$tugas->guru->nama_guru} ditandai tidak bisa mengajar pada {$namaHari} ".$waktu($tidakBisa->mulai, $tidakBisa->selesai).($tidakBisa->keterangan ? " ({$tidakBisa->keterangan})" : '').'.';
            }
        }

        return ['errors' => $errors, 'warnings' => $warnings, 'slot' => $slot];
    }

    /**
     * Semua bentrok pada draf satu semester (rombel atau guru yang sama dengan jam bertumpuk). Harus kosong sebelum jadwal diterbitkan.
     *
     * @return array<int, string>
     */
    public static function semuaBentrokDraf(Semester $semester): array
    {
        $bentrok = [];

        $baris = JadwalDraf::where('semester_id', $semester->id)->with(['tugas.mapel:id,mapel_nama', 'tugas.guru:id,nama_guru', 'rombel:id,nama_kelas'])->orderBy('hari')->orderBy('jam_mulai')->get()->groupBy('hari');

        foreach ($baris as $hari => $hariIni) {
            $hariIni = $hariIni->values();
            foreach ($hariIni as $i => $a) {
                foreach ($hariIni->slice($i + 1) as $b) {
                    if (! ($a->jam_mulai < self::detik($b->jam_selesai) && $a->jam_selesai > self::detik($b->jam_mulai))) {
                        continue;
                    }
                    $nama = Jadwal::HARI[$hari] ?? "Hari {$hari}";
                    if ($a->rombel_id === $b->rombel_id) {
                        $bentrok[] = "{$nama}: {$a->rombel?->nama_kelas} punya dua pelajaran bertumpuk ({$a->tugas?->mapel?->mapel_nama} {$a->mulai}–{$a->selesai} dan {$b->tugas?->mapel?->mapel_nama} {$b->mulai}–{$b->selesai}).";
                    }
                    if ($a->tugas?->guru_id && $a->tugas->guru_id === $b->tugas?->guru_id) {
                        $bentrok[] = "{$nama}: {$a->tugas->guru->nama_guru} mengajar di {$a->rombel?->nama_kelas} dan {$b->rombel?->nama_kelas} pada jam bertumpuk ({$a->mulai}–{$a->selesai} dan {$b->mulai}–{$b->selesai}).";
                    }
                }
            }
        }

        return $bentrok;
    }
}
