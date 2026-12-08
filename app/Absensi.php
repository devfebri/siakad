<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use \App\Concerns\BelongsToSekolah;

    protected $table = 'absensi';
    protected $fillable = ['siswa_id', 'kelas_id', 'tanggal', 'semester_id', 'status', 'keterangan', 'dicatat_oleh', 'sumber'];
    protected $casts = ['tanggal' => 'date', 'notifikasi_wa_at' => 'datetime'];
    protected $attributes = ['sumber' => self::SUMBER_MANUAL];

    public const SUMBER_MANUAL = 'manual';
    public const SUMBER_RUANG_HADIR = 'ruang_hadir';

    public const STATUS = [
        'hadir' => ['label' => 'Hadir', 'huruf' => 'H', 'badge' => 'success'],
        'izin' => ['label' => 'Izin', 'huruf' => 'I', 'badge' => 'primary'],
        'sakit' => ['label' => 'Sakit', 'huruf' => 'S', 'badge' => 'warning'],
        'alpa' => ['label' => 'Alpa', 'huruf' => 'A', 'badge' => 'danger'],
    ];

    protected static function booted(): void
    {
        // semester menurut tanggal absensi (rentang tanggal semester di tabel semester)
        static::saving(function (self $a) {
            if ($a->isDirty('tanggal') || $a->semester_id === null) {
                $a->semester_id = Semester::untukTanggal($a->tanggal)?->id;
            }
        });
    }

    /**
     * Apakah isian formulir manual tidak mengubah apa pun pada baris ini. Formulir mengirim keterangan kosong
     * untuk status "hadir", jadi keterangan buatan Ruang Hadir tidak dianggap dihapus.
     */
    public function samaDenganIsian(string $status, ?string $keterangan): bool
    {
        $keterangan = trim((string) $keterangan);

        return $this->status === $status && ($keterangan === trim((string) $this->keterangan) || ($status === 'hadir' && $keterangan === ''));
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }
}
