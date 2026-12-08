<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Hari dan jam saat seorang guru tidak bisa mengajar pada satu semester (mis. mengajar di sekolah lain). */
class KetersediaanGuru extends Model
{
    use \App\Concerns\BelongsToSekolah;

    protected $table = 'ketersediaan_guru';
    protected $fillable = ['guru_id', 'semester_id', 'hari', 'mulai', 'selesai', 'keterangan'];
    protected $casts = ['hari' => 'integer'];

    public function guru()
    {
        return $this->belongsTo(Guru::class);
    }

    public function getMulaiHmAttribute(): string
    {
        return substr((string) $this->mulai, 0, 5);
    }

    public function getSelesaiHmAttribute(): string
    {
        return substr((string) $this->selesai, 0, 5);
    }
}
