<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    use \App\Concerns\BelongsToSekolah;

    protected $table = 'nilai';
    protected $fillable = ['siswa_id', 'kelas_id', 'mapel_id', 'semester_id', 'jenis', 'nilai', 'dicatat_oleh'];
    protected $casts = ['nilai' => 'float'];

    /** Komponen nilai akhir. Absensi diambil dari modul absensi; sisanya diisi guru. */
    public const KOMPONEN = ['absensi' => 'Absensi', 'tugas' => 'Tugas', 'uh' => 'Ulangan Harian', 'uts' => 'UTS', 'uas' => 'UAS'];

    /** Komponen yang diisi manual oleh guru. */
    public const MANUAL = ['tugas', 'uh', 'uts', 'uas'];

    /** Hanya baris dari lembar penilaian yang sudah divalidasi Kepala Sekolah. */
    public function scopeDivalidasi($query)
    {
        return $query->whereExists(fn ($q) => $q->selectRaw('1')->from('penilaian')
            ->where('penilaian.status', Penilaian::DIVALIDASI)
            ->whereColumn('penilaian.semester_id', 'nilai.semester_id')
            ->whereColumn('penilaian.rombel_id', 'nilai.kelas_id')
            ->whereColumn('penilaian.mapel_id', 'nilai.mapel_id'));
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }

    /**
     * Nilai akhir tertimbang menurut bobot mapel. Komponen berbobot yang tidak punya data (mis. absensi belum pernah
     * dicatat) tidak dihitung dan bobotnya dibagi ulang di antara komponen yang ada.
     *
     * @param  array<string, ?float>  $per   ['tugas' => 80, 'uh' => 90, ...]
     * @param  array<string, int>  $bobot
     */
    public static function nilaiAkhir(array $per, array $bobot): ?float
    {
        $total = 0.0;
        $jumlah = 0;

        foreach ($bobot as $kode => $b) {
            if (isset($per[$kode])) {
                $total += $per[$kode] * $b;
                $jumlah += $b;
            }
        }

        return $jumlah > 0 ? round($total / $jumlah, 2) : null;
    }

    public static function predikat(?float $nilai): string
    {
        return match (true) {
            $nilai === null => '-',
            $nilai >= 90 => 'A',
            $nilai >= 80 => 'B',
            $nilai >= 70 => 'C',
            $nilai >= 60 => 'D',
            default => 'E',
        };
    }
}
