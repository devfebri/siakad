<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Mapel yang diampu seorang guru. Satu baris per guru bertanda utama (selaras dengan guru.mapel_id). */
class GuruMapel extends Model
{
    use \App\Concerns\BelongsToSekolah;

    protected $table = 'guru_mapel';
    protected $fillable = ['guru_id', 'mapel_id', 'utama'];
    protected $casts = ['utama' => 'boolean'];

    public function guru()
    {
        return $this->belongsTo(Guru::class);
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }
}
