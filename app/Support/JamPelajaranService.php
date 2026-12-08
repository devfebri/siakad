<?php

namespace App\Support;

use App\JadwalDraf;
use App\JamPelajaranSlot;
use App\JamPelajaranTemplate;
use App\Semester;
use App\TahunAjaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Template jam pelajaran: pembuatan otomatis, pemeriksaan slot, penyimpanan, salinan antar tahun ajaran, dan pencarian template per hari. */
class JamPelajaranService
{
    public const JENIS = ['pelajaran' => 'Pelajaran', 'istirahat' => 'Istirahat', 'kegiatan' => 'Upacara / kegiatan'];
    public const MAKS_SLOT = 30;
    public const MAKS_JAM = 14;

    /**
     * Susun slot dari jam masuk + durasi JP + jumlah jam + istirahat. Hasilnya belum disimpan (masih bisa diedit admin).
     *
     * @param  array{jam_masuk: string, durasi: int, jumlah_jam: int, istirahat?: array<int, array{setelah: int, menit: int}>, kegiatan_menit?: int, kegiatan_label?: string}  $o
     * @return array<int, array{jenis: string, label: string, mulai: string, selesai: string}>
     *
     * @throws ValidationException
     */
    public static function otomatis(array $o): array
    {
        $durasi = (int) $o['durasi'];
        $jumlah = (int) $o['jumlah_jam'];
        $istirahat = collect($o['istirahat'] ?? [])->filter(fn ($i) => (int) ($i['menit'] ?? 0) > 0 && (int) ($i['setelah'] ?? 0) >= 1 && (int) $i['setelah'] < $jumlah)
            ->keyBy(fn ($i) => (int) $i['setelah']);

        $t = Carbon::createFromFormat('H:i', $o['jam_masuk'])->setDate(2000, 1, 1);
        $slot = [];
        $tambah = function (string $jenis, string $label, int $menit) use (&$slot, &$t) {
            $selesai = $t->copy()->addMinutes($menit);
            if (! $selesai->isSameDay($t)) {
                throw ValidationException::withMessages(['jumlah_jam' => 'Jam pelajaran melewati tengah malam. Kurangi jumlah jam atau durasinya.']);
            }
            $slot[] = ['jenis' => $jenis, 'label' => $label, 'mulai' => $t->format('H:i'), 'selesai' => $selesai->format('H:i')];
            $t = $selesai;
        };

        if (($menit = (int) ($o['kegiatan_menit'] ?? 0)) > 0) {
            $tambah('kegiatan', trim((string) ($o['kegiatan_label'] ?? '')) ?: 'Upacara / kegiatan', $menit);
        }
        for ($i = 1; $i <= $jumlah; $i++) {
            $tambah('pelajaran', "Jam ke-{$i}", $durasi);
            if ($istirahat->has($i)) {
                $tambah('istirahat', 'Istirahat', (int) $istirahat[$i]['menit']);
            }
        }

        return $slot;
    }

    /**
     * Periksa slot yang diisi admin: jenis dikenal, jam sah, selesai setelah mulai, berurutan tanpa bertumpuk, minimal satu jam pelajaran.
     * Jam pelajaran dinomori ulang (1, 2, 3, ...) menurut urutan; istirahat dan kegiatan tanpa nomor.
     *
     * @param  array<int, array<string, mixed>>  $slots
     * @return array<int, array{urutan: int, jenis: string, jam_ke: ?int, label: ?string, mulai: string, selesai: string}>
     *
     * @throws ValidationException
     */
    public static function rapikan(array $slots): array
    {
        $galat = [];
        $hasil = [];
        $sebelumnya = null;
        $jamKe = 0;

        foreach (array_values($slots) as $i => $s) {
            $n = $i + 1;
            $jenis = (string) ($s['jenis'] ?? '');
            $mulai = (string) ($s['mulai'] ?? '');
            $selesai = (string) ($s['selesai'] ?? '');

            if (! isset(self::JENIS[$jenis])) {
                $galat["slots.$i.jenis"] = "Baris {$n}: jenis tidak dikenal.";
            }
            if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $mulai) || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $selesai)) {
                $galat["slots.$i.mulai"] = "Baris {$n}: jam harus berformat JJ:MM.";

                continue;
            }
            if ($selesai <= $mulai) {
                $galat["slots.$i.selesai"] = "Baris {$n}: jam selesai harus setelah jam mulai.";
            } elseif ($sebelumnya !== null && $mulai < $sebelumnya) {
                $galat["slots.$i.mulai"] = "Baris {$n}: bertumpuk dengan baris sebelumnya (mulai {$mulai}, padahal baris sebelumnya selesai {$sebelumnya}). Urutkan dari pagi ke siang.";
            }
            $sebelumnya = $selesai;

            $hasil[] = [
                'urutan' => $n, 'jenis' => $jenis, 'jam_ke' => $jenis === 'pelajaran' ? ++$jamKe : null,
                'label' => trim((string) ($s['label'] ?? '')) ?: ($jenis === 'pelajaran' ? "Jam ke-{$jamKe}" : (self::JENIS[$jenis] ?? null)),
                'mulai' => $mulai, 'selesai' => $selesai,
            ];
        }

        if (count($hasil) > self::MAKS_SLOT) {
            $galat['slots'] = 'Maksimal '.self::MAKS_SLOT.' baris per template.';
        }
        if ($jamKe === 0 && ! isset($galat['slots'])) {
            $galat['slots'] = 'Minimal harus ada satu baris berjenis Pelajaran.';
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        return $hasil;
    }

    /** Simpan template beserta slotnya (slot lama diganti seluruhnya). */
    public static function simpan(?JamPelajaranTemplate $template, int $tahunAjaranId, string $nama, array $hari, array $slots): JamPelajaranTemplate
    {
        $slots = self::rapikan($slots);

        return DB::transaction(function () use ($template, $tahunAjaranId, $nama, $hari, $slots) {
            $hari = array_values(array_unique(array_map('intval', $hari)));
            sort($hari);

            $template ??= new JamPelajaranTemplate(['tahun_ajaran_id' => $tahunAjaranId]);
            $template->fill(['nama' => $nama, 'hari' => $hari])->save();

            $template->slots()->delete();
            foreach ($slots as $s) {
                $template->slots()->create(['mulai' => $s['mulai'].':00', 'selesai' => $s['selesai'].':00'] + $s + ['sekolah_id' => $template->sekolah_id]);
            }

            return $template->load('slots');
        });
    }

    /** Hari yang sudah dipakai template lain pada tahun ajaran itu: nomor hari => nama template. @return array<int, string> */
    public static function hariTerpakai(int $tahunAjaranId, ?int $kecualiTemplateId = null): array
    {
        $terpakai = [];
        foreach (JamPelajaranTemplate::where('tahun_ajaran_id', $tahunAjaranId)->when($kecualiTemplateId, fn ($q) => $q->whereKeyNot($kecualiTemplateId))->get() as $t) {
            foreach ($t->hariUrut() as $h) {
                $terpakai[$h] = $t->nama;
            }
        }

        return $terpakai;
    }

    /** Slot pada hari itu menurut template yang memasangnya, atau null bila hari itu belum punya template. @return Collection<int, JamPelajaranSlot>|null */
    public static function slotHari(Semester|int $semester, int $hari): ?Collection
    {
        $tahunId = $semester instanceof Semester ? $semester->tahun_ajaran_id : $semester;

        $template = JamPelajaranTemplate::where('tahun_ajaran_id', $tahunId)->get()->first(fn ($t) => in_array($hari, array_map('intval', (array) $t->hari), true));

        return $template ? $template->slots()->get() : null;
    }

    /**
     * Setelah template diubah, jam pada draf jadwal ikut disesuaikan menurut nomor jam-nya.
     * Ditolak (409) bila hari yang dilepas masih punya draf, atau jam yang dipakai draf hilang atau terpotong istirahat.
     */
    public static function selaraskanDraf(JamPelajaranTemplate $template, array $hariLama): void
    {
        $semesterIds = Semester::where('tahun_ajaran_id', $template->tahun_ajaran_id)->pluck('id');
        $hariBaru = $template->hariUrut();

        $dilepas = array_values(array_diff(array_map('intval', $hariLama), $hariBaru));
        if ($dilepas && JadwalDraf::whereIn('semester_id', $semesterIds)->whereIn('hari', $dilepas)->exists()) {
            abort(409, 'Hari yang dilepas dari template ini masih punya draf jadwal. Pindahkan atau hapus draf hari itu dulu.');
        }

        $slots = $template->slots()->get();
        $pelajaran = $slots->where('jenis', 'pelajaran')->keyBy('jam_ke');

        foreach (JadwalDraf::whereIn('semester_id', $semesterIds)->whereIn('hari', $hariBaru)->whereNotNull('jam_ke_mulai')->get() as $draf) {
            $awal = $pelajaran->get($draf->jam_ke_mulai);
            $akhir = $pelajaran->get($draf->jam_ke_selesai);
            $terpotong = $awal && $akhir && $slots->contains(fn ($s) => $s->urutan > $awal->urutan && $s->urutan < $akhir->urutan && ! $s->isPelajaran());
            if (! $awal || ! $akhir || $terpotong) {
                abort(409, 'Draf jadwal masih memakai jam ke-'.$draf->jam_ke_mulai.($draf->jam_ke_selesai !== $draf->jam_ke_mulai ? '–'.$draf->jam_ke_selesai : '').' hari '.(\App\Jadwal::HARI[$draf->hari] ?? $draf->hari).' yang akan hilang atau terpotong istirahat. Pindahkan draf itu dulu.');
            }
            $draf->update(['jam_mulai' => $awal->mulai, 'jam_selesai' => $akhir->selesai]);
        }
    }

    /** Template tahun ajaran sumber disalin ke tahun ajaran tujuan; template yang harinya bentrok dengan yang sudah ada dilewati. @return array{disalin: int, dilewati: int} */
    public static function salin(TahunAjaran $tujuan, TahunAjaran $sumber): array
    {
        $disalin = 0;
        $dilewati = 0;

        DB::transaction(function () use ($tujuan, $sumber, &$disalin, &$dilewati) {
            foreach (JamPelajaranTemplate::where('tahun_ajaran_id', $sumber->id)->with('slots')->orderBy('id')->get() as $t) {
                $terpakai = self::hariTerpakai($tujuan->id);
                if (array_intersect_key($terpakai, array_flip($t->hariUrut()))) {
                    $dilewati++;

                    continue;
                }
                self::simpan(null, $tujuan->id, $t->nama, $t->hariUrut(), $t->slots->map(fn ($s) => ['jenis' => $s->jenis, 'label' => $s->label, 'mulai' => $s->mulai_hm, 'selesai' => $s->selesai_hm])->all());
                $disalin++;
            }
        });

        return ['disalin' => $disalin, 'dilewati' => $dilewati];
    }
}
