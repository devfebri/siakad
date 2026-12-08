<?php

namespace App;

use App\Support\Tingkat;
use Illuminate\Database\Eloquent\Model;

/** JP per minggu satu mapel pada satu tingkat di satu tahun ajaran. Tidak ada baris = mapel tidak diajarkan di tingkat itu. */
class StrukturKurikulum extends Model
{
    use \App\Concerns\BelongsToSekolah;

    protected $table = 'struktur_kurikulum';
    protected $fillable = ['tahun_ajaran_id', 'tingkat', 'mapel_id', 'jp_per_minggu'];
    protected $casts = ['tingkat' => 'integer', 'jp_per_minggu' => 'integer'];

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    /**
     * Tingkat yang ada pada rombel tahun ajaran itu (kolom tingkat, atau dibaca dari nama rombel).
     *
     * @return array{tingkat: array<int, int>, tanpa_tingkat: int} jumlah rombel per tingkat (urut), dan rombel yang tingkatnya tak terbaca
     */
    public static function tingkatDi(TahunAjaran $tahun): array
    {
        $jumlah = [];
        $tanpa = 0;

        foreach (Kelas::where('tahun_ajaran_id', $tahun->id)->get(['nama_kelas', 'tingkat']) as $rombel) {
            $angka = Tingkat::angka($rombel->tingkat, $rombel->nama_kelas);
            $angka ? $jumlah[$angka] = ($jumlah[$angka] ?? 0) + 1 : $tanpa++;
        }
        ksort($jumlah);

        return ['tingkat' => $jumlah, 'tanpa_tingkat' => $tanpa];
    }

    /** JP tiap mapel pada tingkat tertentu: mapel_id => jp. @return array<int, int> */
    public static function untukTingkat(int $tahunAjaranId, int $tingkat): array
    {
        return static::where('tahun_ajaran_id', $tahunAjaranId)->where('tingkat', $tingkat)->pluck('jp_per_minggu', 'mapel_id')->all();
    }
}
