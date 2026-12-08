<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Mapel extends Model
{
    use \App\Concerns\BelongsToSekolah;


    protected $table = 'mapel';
    protected $fillable = ['mapel_nama'];

    /** Guru yang mapel utamanya ini (kolom lama). */
    public function guru()
    {
        return $this->hasMany(Guru::class);
    }

    /** Guru yang mengampu mapel ini ("Mapel yang Diampu"). */
    public function pengampu()
    {
        return $this->belongsToMany(Guru::class, 'guru_mapel', 'mapel_id', 'guru_id');
    }

    public function tugasMengajar()
    {
        return $this->hasMany(TugasMengajar::class);
    }
    public function jadwal()
    {
        return $this->hasMany(Jadwal::class);
    }

    public function nilai()
    {
        return $this->hasMany(Nilai::class);
    }
}
