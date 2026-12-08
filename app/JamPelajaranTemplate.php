<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Satu pola bel (mis. "Normal", "Jumat pendek") yang dipakai pada hari-hari tertentu. */
class JamPelajaranTemplate extends Model
{
    use \App\Concerns\BelongsToSekolah;

    protected $table = 'jam_pelajaran_template';
    protected $fillable = ['tahun_ajaran_id', 'nama', 'hari'];
    protected $casts = ['hari' => 'array'];

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function slots()
    {
        return $this->hasMany(JamPelajaranSlot::class, 'template_id')->orderBy('urutan');
    }

    /** @return array<int, int> nomor hari, urut */
    public function hariUrut(): array
    {
        $hari = array_map('intval', (array) $this->hari);
        sort($hari);

        return $hari;
    }
}
