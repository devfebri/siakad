<?php

namespace App;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Jadwal extends Model
{
    use \App\Concerns\BelongsToSekolah;

    protected $table = 'jadwal';
    protected $fillable = ['kelas_id', 'mapel_id', 'guru_id', 'hari', 'jam_mulai', 'jam_selesai', 'ruang', 'semester_id', 'tugas_mengajar_id', 'jam_ke_mulai', 'jam_ke_selesai', 'berlaku_mulai', 'berlaku_sampai'];
    protected $casts = ['berlaku_mulai' => 'date', 'berlaku_sampai' => 'date'];

    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    /**
     * Baris yang berlaku pada tanggal itu. Baris lama (tanggal kosong) dianggap berlaku sepanjang semesternya.
     * Aplikasi lain yang membaca tabel ini langsung harus memakai syarat yang sama.
     */
    public function scopeBerlakuPada(Builder $query, CarbonInterface|string $tanggal): Builder
    {
        $t = Carbon::parse($tanggal)->toDateString();

        return $query
            ->where(fn ($q) => $q->whereNull('jadwal.berlaku_mulai')->orWhereDate('jadwal.berlaku_mulai', '<=', $t))
            ->where(fn ($q) => $q->whereNull('jadwal.berlaku_sampai')->orWhereDate('jadwal.berlaku_sampai', '>=', $t));
    }

    public function scopeBerlakuSekarang(Builder $query): Builder
    {
        return $this->scopeBerlakuPada($query, today());
    }

    public function tugas()
    {
        return $this->belongsTo(TugasMengajar::class, 'tugas_mengajar_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class);
    }

    public function getNamaHariAttribute(): string
    {
        return self::HARI[$this->hari] ?? '-';
    }

    /** Waktu "07:30" tanpa detik. */
    public function getMulaiAttribute(): string
    {
        return substr((string) $this->jam_mulai, 0, 5);
    }

    public function getSelesaiAttribute(): string
    {
        return substr((string) $this->jam_selesai, 0, 5);
    }
}
