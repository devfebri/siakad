<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Lembar nilai satu mapel di satu rombel pada satu semester: bobot nilai akhir, status, dan jejak draft/validasi.
 * Angka per siswa ada di tabel nilai (jenis: tugas, uh, uts, uas; absensi disalin saat disimpan permanen).
 */
class Penilaian extends Model
{
    use \App\Concerns\BelongsToSekolah;

    public const DRAFT = 'draft';
    public const PERMANEN = 'permanen';
    public const DIVALIDASI = 'divalidasi';
    public const DIKEMBALIKAN = 'dikembalikan';

    public const STATUS = [
        self::DRAFT => ['label' => 'Draft', 'badge' => 'muted'],
        self::PERMANEN => ['label' => 'Menunggu validasi', 'badge' => 'warning'],
        self::DIVALIDASI => ['label' => 'Divalidasi', 'badge' => 'success'],
        self::DIKEMBALIKAN => ['label' => 'Dikembalikan', 'badge' => 'danger'],
    ];

    protected $table = 'penilaian';
    protected $fillable = [
        'semester_id', 'rombel_id', 'mapel_id', 'guru_id', 'bobot_absensi', 'bobot_tugas', 'bobot_uh', 'bobot_uts', 'bobot_uas',
        'status', 'dikirim_draft_at', 'draft_data', 'disimpan_permanen_at', 'divalidasi_oleh', 'divalidasi_at',
        'dikembalikan_oleh', 'dikembalikan_at', 'catatan_pengembalian',
    ];
    protected $casts = [
        'draft_data' => 'array', 'dikirim_draft_at' => 'datetime', 'disimpan_permanen_at' => 'datetime',
        'divalidasi_at' => 'datetime', 'dikembalikan_at' => 'datetime',
    ];
    protected $attributes = ['status' => self::DRAFT];

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function rombel()
    {
        return $this->belongsTo(Kelas::class, 'rombel_id');
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class);
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'divalidasi_oleh');
    }

    public function pengembali()
    {
        return $this->belongsTo(User::class, 'dikembalikan_oleh');
    }

    /** @return array<string, int> bobot per komponen (0 bila belum diisi) */
    public function bobot(): array
    {
        $hasil = [];
        foreach (array_keys(Nilai::KOMPONEN) as $k) {
            $hasil[$k] = (int) $this->{"bobot_$k"};
        }

        return $hasil;
    }

    public function bobotLengkap(): bool
    {
        foreach (array_keys(Nilai::KOMPONEN) as $k) {
            if ($this->{"bobot_$k"} === null) {
                return false;
            }
        }

        return array_sum($this->bobot()) === 100;
    }

    /** Guru hanya boleh mengubah lembar yang masih draft atau dikembalikan. */
    public function bisaDiubah(): bool
    {
        return in_array($this->status, [self::DRAFT, self::DIKEMBALIKAN], true);
    }

    public function statusInfo(): array
    {
        return self::STATUS[$this->status];
    }
}
