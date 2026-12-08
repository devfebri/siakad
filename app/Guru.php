<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Guru extends Model
{
    use \App\Concerns\BelongsToSekolah;


    protected $casts = ['tanggal_lahir' => 'datetime'];
    protected $table = 'guru';
    protected $fillable = ['nip_guru', 'nama_guru', 'user_id', 'mapel_id', 'jenis_kelamin', 'no_hp', 'tanggal_lahir', 'avatar'];

    public function getAvatar()
    {
        if (!$this->avatar) {
            return asset('images/default.png');
        }
        return asset('storage/guru/' . ($this->user->email ?? auth()->user()->email) . '/' . $this->avatar);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    /** Mapel utama (kolom lama guru.mapel_id, selalu selaras dengan baris utama di guru_mapel). */
    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }

    protected static function booted(): void
    {
        // Kode lama menulis guru.mapel_id langsung (impor, seeder, API): guru_mapel ikut diselaraskan.
        static::saved(function (self $guru) {
            if ($guru->mapel_id && ($guru->wasRecentlyCreated || $guru->wasChanged('mapel_id'))) {
                GuruMapel::updateOrCreate(['guru_id' => $guru->id, 'mapel_id' => $guru->mapel_id], ['utama' => true, 'sekolah_id' => $guru->sekolah_id]);
                GuruMapel::where('guru_id', $guru->id)->where('mapel_id', '!=', $guru->mapel_id)->update(['utama' => false]);
            }
        });
    }

    /** Semua mapel yang diampu, dengan penanda utama di pivot. */
    public function mapelDiampu()
    {
        return $this->belongsToMany(Mapel::class, 'guru_mapel', 'guru_id', 'mapel_id')->withPivot('utama');
    }

    public function daftarMapel()
    {
        return $this->hasMany(GuruMapel::class);
    }

    public function tugasMengajar()
    {
        return $this->hasMany(TugasMengajar::class);
    }

    /**
     * Tetapkan mapel yang diampu. Mapel utama: yang diminta (bila termasuk), atau mapel utama sebelumnya, atau yang pertama.
     * guru.mapel_id diselaraskan dengan mapel utama (kosong bila tidak mengampu apa pun). Mengembalikan true bila ada yang berubah.
     *
     * @param  array<int, int|string>  $mapelIds
     */
    public function tetapkanMapel(array $mapelIds, ?int $utamaId = null): bool
    {
        $ids = array_values(array_unique(array_map('intval', $mapelIds)));
        $utama = match (true) {
            $ids === [] => null,
            $utamaId !== null && in_array($utamaId, $ids, true) => $utamaId,
            in_array((int) $this->mapel_id, $ids, true) => (int) $this->mapel_id,
            default => $ids[0],
        };

        $sebelum = GuruMapel::where('guru_id', $this->id)->orderBy('mapel_id')->get(['mapel_id', 'utama'])->map(fn ($g) => $g->mapel_id.':'.(int) $g->utama)->all();

        DB::transaction(function () use ($ids, $utama) {
            GuruMapel::where('guru_id', $this->id)->whereNotIn('mapel_id', $ids ?: [0])->delete();
            foreach ($ids as $mapelId) {
                GuruMapel::updateOrCreate(['guru_id' => $this->id, 'mapel_id' => $mapelId], ['utama' => $mapelId === $utama, 'sekolah_id' => $this->sekolah_id]);
            }
            if ($this->mapel_id !== $utama) {
                $this->forceFill(['mapel_id' => $utama])->saveQuietly();
            }
        });

        $sesudah = GuruMapel::where('guru_id', $this->id)->orderBy('mapel_id')->get(['mapel_id', 'utama'])->map(fn ($g) => $g->mapel_id.':'.(int) $g->utama)->all();

        return $sebelum !== $sesudah;
    }
}
