<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Satu baris pada bel: jam pelajaran ke-n, istirahat, atau kegiatan (upacara dsb.) yang tidak bisa diisi mapel. */
class JamPelajaranSlot extends Model
{
    use \App\Concerns\BelongsToSekolah;

    public const PELAJARAN = 'pelajaran';

    protected $table = 'jam_pelajaran_slot';
    protected $fillable = ['template_id', 'urutan', 'jenis', 'jam_ke', 'label', 'mulai', 'selesai'];
    protected $casts = ['urutan' => 'integer', 'jam_ke' => 'integer'];

    public function template()
    {
        return $this->belongsTo(JamPelajaranTemplate::class, 'template_id');
    }

    public function isPelajaran(): bool
    {
        return $this->jenis === self::PELAJARAN;
    }

    public function getMulaiHmAttribute(): string
    {
        return substr((string) $this->mulai, 0, 5);
    }

    public function getSelesaiHmAttribute(): string
    {
        return substr((string) $this->selesai, 0, 5);
    }

    /** @return array<string, mixed> */
    public function untukJson(): array
    {
        return ['urutan' => $this->urutan, 'jenis' => $this->jenis, 'jam_ke' => $this->jam_ke, 'label' => $this->label, 'mulai' => $this->mulai_hm, 'selesai' => $this->selesai_hm];
    }
}
