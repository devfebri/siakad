<?php

namespace App\Http\Controllers;

use App\Mapel;
use App\StrukturKurikulum;
use App\Support\Akademik;
use App\Support\Periode;
use App\Support\SekolahAktif;
use App\TahunAjaran;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Struktur kurikulum: JP per minggu tiap mapel di tiap tingkat, per tahun ajaran. Dasar pembagian tugas mengajar dan jadwal. */
class KurikulumController extends Controller
{
    public const MAKS_JP = 60;

    public function index(Request $request): View
    {
        Akademik::semesterAktif(); // sekolah baru langsung punya tahun ajaran

        $semua = TahunAjaran::orderByDesc('nama')->get(['id', 'nama', 'status']);
        $tahun = $semua->firstWhere('id', (int) $request->query('ta')) ?? $semua->firstWhere('id', Akademik::aktif()['tahun_ajaran_id']) ?? $semua->first();
        $tingkat = $tahun ? StrukturKurikulum::tingkatDi($tahun) : ['tingkat' => [], 'tanpa_tingkat' => 0];

        $nilai = [];
        if ($tahun) {
            foreach (StrukturKurikulum::where('tahun_ajaran_id', $tahun->id)->get(['mapel_id', 'tingkat', 'jp_per_minggu']) as $s) {
                $nilai[$s->mapel_id][$s->tingkat] = $s->jp_per_minggu;
            }
        }

        return view('kurikulum.index', [
            'semua' => $semua,
            'tahun' => $tahun,
            'tingkat' => $tingkat['tingkat'],
            'tanpaTingkat' => $tingkat['tanpa_tingkat'],
            'mapel' => Mapel::orderBy('mapel_nama')->get(['id', 'mapel_nama']),
            'nilai' => $nilai,
            'tertutup' => (bool) $tahun?->isDitutup(),
        ]);
    }

    /** Simpan satu sel. JP kosong atau 0 menghapus isiannya (mapel tidak diajarkan di tingkat itu). */
    public function sel(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', SekolahAktif::ada('tahun_ajaran')],
            'tingkat' => ['required', 'integer', 'between:1,12'],
            'mapel_id' => ['required', 'integer', SekolahAktif::ada('mapel')],
            'jp' => ['nullable', 'integer', 'between:0,'.self::MAKS_JP],
        ], [
            'jp.integer' => 'JP harus berupa angka bulat.',
            'jp.between' => 'JP per minggu harus antara 0 dan '.self::MAKS_JP.'.',
        ], ['jp' => 'JP', 'tingkat' => 'tingkat']);

        $tahun = TahunAjaran::findOrFail($data['tahun_ajaran_id']);
        Periode::pastikanTerbuka($tahun);

        if (! array_key_exists((int) $data['tingkat'], StrukturKurikulum::tingkatDi($tahun)['tingkat'])) {
            throw ValidationException::withMessages(['tingkat' => 'Belum ada rombel tingkat '.$data['tingkat'].' pada tahun ajaran ini.']);
        }

        $kunci = ['tahun_ajaran_id' => $tahun->id, 'tingkat' => (int) $data['tingkat'], 'mapel_id' => (int) $data['mapel_id']];
        $jp = (int) ($data['jp'] ?? 0);

        $jp > 0 ? StrukturKurikulum::updateOrCreate($kunci, ['jp_per_minggu' => $jp]) : StrukturKurikulum::where($kunci)->delete();

        return response()->json([
            'jp' => $jp ?: null,
            'total' => (int) StrukturKurikulum::where('tahun_ajaran_id', $tahun->id)->where('tingkat', $kunci['tingkat'])->sum('jp_per_minggu'),
        ]);
    }

    /**
     * Salin isian tahun ajaran sebelumnya (asal tahun ajaran draf, atau yang terdekat sebelumnya).
     * Hanya mengisi sel yang kosong dan tingkat yang ada di tahun ajaran tujuan; isian yang sudah ada tidak ditimpa.
     */
    public function salin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', SekolahAktif::ada('tahun_ajaran')],
            'dari_id' => ['nullable', 'integer', SekolahAktif::ada('tahun_ajaran')],
        ]);

        $tahun = TahunAjaran::findOrFail($data['tahun_ajaran_id']);
        Periode::pastikanTerbuka($tahun);

        $dari = isset($data['dari_id']) ? TahunAjaran::find($data['dari_id'])
            : ($tahun->dari_tahun_id ? TahunAjaran::find($tahun->dari_tahun_id) : null)
            ?? TahunAjaran::where('id', '!=', $tahun->id)->where('mulai', '<', $tahun->mulai)->orderByDesc('mulai')->first();

        if (! $dari || $dari->id === $tahun->id) {
            throw ValidationException::withMessages(['dari_id' => 'Belum ada tahun ajaran sebelumnya untuk disalin.']);
        }

        $tingkatTujuan = array_keys(StrukturKurikulum::tingkatDi($tahun)['tingkat']);
        $sudah = StrukturKurikulum::where('tahun_ajaran_id', $tahun->id)->get(['tingkat', 'mapel_id'])->map(fn ($s) => $s->tingkat.'-'.$s->mapel_id)->flip();
        $disalin = 0;
        $dilewati = 0;

        foreach (StrukturKurikulum::where('tahun_ajaran_id', $dari->id)->get() as $s) {
            if (! in_array($s->tingkat, $tingkatTujuan, true) || $sudah->has($s->tingkat.'-'.$s->mapel_id)) {
                $dilewati++;

                continue;
            }
            StrukturKurikulum::create(['tahun_ajaran_id' => $tahun->id, 'tingkat' => $s->tingkat, 'mapel_id' => $s->mapel_id, 'jp_per_minggu' => $s->jp_per_minggu]);
            $disalin++;
        }

        return response()->json([
            'message' => "{$disalin} isian disalin dari TA {$dari->nama}".($dilewati ? " ({$dilewati} dilewati: sudah terisi atau tingkatnya belum ada di tahun ajaran ini)." : '.'),
            'disalin' => $disalin,
            'dilewati' => $dilewati,
        ]);
    }
}
