<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Riwayat penerbitan jadwal: kapan, siapa, berlaku mulai tanggal berapa, dan ringkasan perubahannya. */
class JadwalTerbitLog extends Model
{
    use \App\Concerns\BelongsToSekolah;

    protected $table = 'jadwal_terbit_log';
    protected $fillable = ['semester_id', 'berlaku_mulai', 'oleh', 'ringkasan'];
    protected $casts = ['berlaku_mulai' => 'date', 'ringkasan' => 'array'];

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'oleh');
    }
}
