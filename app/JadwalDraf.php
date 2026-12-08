<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Satu blok jadwal pada draf: tugas mengajar tertentu di hari dan jam tertentu. Baru berlaku setelah diterbitkan ke tabel jadwal. */
class JadwalDraf extends Model
{
    use \App\Concerns\BelongsToSekolah;

    protected $table = 'jadwal_draf';
    protected $fillable = ['semester_id', 'rombel_id', 'tugas_mengajar_id', 'hari', 'jam_ke_mulai', 'jam_ke_selesai', 'jp', 'jam_mulai', 'jam_selesai', 'ruang'];
    protected $casts = ['hari' => 'integer', 'jam_ke_mulai' => 'integer', 'jam_ke_selesai' => 'integer', 'jp' => 'integer'];

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function rombel()
    {
        return $this->belongsTo(Kelas::class, 'rombel_id');
    }

    public function tugas()
    {
        return $this->belongsTo(TugasMengajar::class, 'tugas_mengajar_id');
    }

    public function getMulaiAttribute(): string
    {
        return substr((string) $this->jam_mulai, 0, 5);
    }

    public function getSelesaiAttribute(): string
    {
        return substr((string) $this->jam_selesai, 0, 5);
    }
}
