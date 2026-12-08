<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Guru yang mengajar satu mapel di satu rombel pada satu semester, beserta JP per minggunya. */
class TugasMengajar extends Model
{
    use \App\Concerns\BelongsToSekolah;

    protected $table = 'tugas_mengajar';
    protected $fillable = ['semester_id', 'rombel_id', 'mapel_id', 'guru_id', 'jp_per_minggu'];
    protected $casts = ['jp_per_minggu' => 'integer'];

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
}
