<?php

namespace App\Http\Controllers;

use App\Jadwal;
use App\JadwalDraf;
use App\JamPelajaranTemplate;
use App\Semester;
use App\Support\Akademik;
use App\Support\JamPelajaranService as Jam;
use App\Support\PengaturanAkademik;
use App\Support\Periode;
use App\Support\SekolahAktif;
use App\TahunAjaran;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Template jam pelajaran (bel) per tahun ajaran, dan hari-hari yang memakainya. */
class JamPelajaranController extends Controller
{
    public function index(Request $request): View
    {
        Akademik::semesterAktif();

        $semua = TahunAjaran::orderByDesc('nama')->get(['id', 'nama', 'status']);
        $tahun = $semua->firstWhere('id', (int) $request->query('ta')) ?? $semua->firstWhere('id', Akademik::aktif()['tahun_ajaran_id']) ?? $semua->first();

        return view('jam-pelajaran.index', [
            'semua' => $semua,
            'tahun' => $tahun,
            'templates' => $tahun ? $this->templates($tahun) : [],
            'hari' => array_intersect_key(Jadwal::HARI, array_flip(PengaturanAkademik::hariSekolah())),
            'bawaan' => ['jam_masuk' => PengaturanAkademik::jamMasuk(), 'durasi' => PengaturanAkademik::durasiJp()],
            'tertutup' => (bool) $tahun?->isDitutup(),
        ]);
    }

    /** Pratinjau slot hasil "Buat otomatis": belum disimpan, admin masih bisa mengeditnya. */
    public function otomatis(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jam_masuk' => ['required', 'date_format:H:i'],
            'durasi' => ['required', 'integer', 'between:20,120'],
            'jumlah_jam' => ['required', 'integer', 'between:1,'.Jam::MAKS_JAM],
            'istirahat' => ['nullable', 'array', 'max:4'],
            'istirahat.*.setelah' => ['required_with:istirahat', 'integer', 'min:1'],
            'istirahat.*.menit' => ['required_with:istirahat', 'integer', 'between:0,120'],
            'kegiatan_menit' => ['nullable', 'integer', 'between:0,120'],
            'kegiatan_label' => ['nullable', 'string', 'max:60'],
        ], [], ['jam_masuk' => 'jam masuk', 'durasi' => 'durasi JP', 'jumlah_jam' => 'jumlah jam']);

        return response()->json(['slots' => Jam::otomatis($data)]);
    }

    public function store(Request $request): JsonResponse
    {
        [$tahun, $nama, $hari, $slots] = $this->validated($request);
        Periode::pastikanTerbuka($tahun);
        $this->pastikanHariBebas($tahun, $hari, null);

        $template = Jam::simpan(null, $tahun->id, $nama, $hari, $slots);

        return response()->json(['message' => "Template {$template->nama} dibuat.", 'templates' => $this->templates($tahun)], 201);
    }

    public function update(Request $request, JamPelajaranTemplate $template): JsonResponse
    {
        $tahun = $template->tahunAjaran;
        Periode::pastikanTerbuka($tahun);
        [, $nama, $hari, $slots] = $this->validated($request, $tahun);
        $this->pastikanHariBebas($tahun, $hari, $template->id);

        DB::transaction(function () use ($template, $tahun, $nama, $hari, $slots) {
            $hariLama = $template->hariUrut();
            Jam::simpan($template, $tahun->id, $nama, $hari, $slots);
            Jam::selaraskanDraf($template->refresh(), $hariLama);
        });

        return response()->json(['message' => "Template {$template->nama} disimpan.", 'templates' => $this->templates($tahun)]);
    }

    public function destroy(JamPelajaranTemplate $template): JsonResponse
    {
        $tahun = $template->tahunAjaran;
        Periode::pastikanTerbuka($tahun);

        $dipakai = JadwalDraf::whereIn('semester_id', Semester::where('tahun_ajaran_id', $tahun->id)->pluck('id'))->whereIn('hari', $template->hariUrut())->count();
        if ($dipakai) {
            return response()->json(['message' => "Tidak dapat dihapus: {$dipakai} blok draf jadwal memakai jam pada hari template ini. Hapus atau pindahkan drafnya dulu."], 409);
        }

        DB::transaction(function () use ($template) {
            $template->slots()->delete();
            $template->delete();
        });

        return response()->json(['message' => 'Template dihapus.', 'templates' => $this->templates($tahun)]);
    }

    /** Salin template dari tahun ajaran sebelumnya (asal tahun ajaran draf, atau yang terdekat sebelumnya). */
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

        if (! $dari || $dari->id === $tahun->id || ! JamPelajaranTemplate::where('tahun_ajaran_id', $dari->id)->exists()) {
            throw ValidationException::withMessages(['dari_id' => 'Belum ada template jam pelajaran di tahun ajaran sebelumnya.']);
        }

        $hasil = Jam::salin($tahun, $dari);

        return response()->json([
            'message' => "{$hasil['disalin']} template disalin dari TA {$dari->nama}".($hasil['dilewati'] ? " ({$hasil['dilewati']} dilewati karena harinya sudah dipakai template lain)." : '.'),
            'templates' => $this->templates($tahun),
        ]);
    }

    /** @return array{0: TahunAjaran, 1: string, 2: array<int, int>, 3: array<int, array<string, mixed>>} */
    private function validated(Request $request, ?TahunAjaran $tahun = null): array
    {
        $data = $request->validate([
            'tahun_ajaran_id' => $tahun ? ['nullable'] : ['required', 'integer', SekolahAktif::ada('tahun_ajaran')],
            'nama' => ['required', 'string', 'max:60'],
            'hari' => ['required', 'array', 'min:1'],
            'hari.*' => ['integer', 'distinct', 'in:'.implode(',', PengaturanAkademik::hariSekolah())],
            'slots' => ['required', 'array', 'min:1'],
        ], [
            'hari.required' => 'Pilih minimal satu hari untuk template ini.',
            'hari.min' => 'Pilih minimal satu hari untuk template ini.',
            'hari.*.in' => 'Hari di luar hari sekolah (atur di Pengaturan > Akademik).',
            'slots.required' => 'Isi minimal satu baris jam pelajaran.',
        ], ['nama' => 'nama template']);

        return [$tahun ?? TahunAjaran::findOrFail($data['tahun_ajaran_id']), trim($data['nama']), array_map('intval', $data['hari']), $data['slots']];
    }

    private function pastikanHariBebas(TahunAjaran $tahun, array $hari, ?int $kecuali): void
    {
        $terpakai = Jam::hariTerpakai($tahun->id, $kecuali);
        foreach ($hari as $h) {
            if (isset($terpakai[$h])) {
                throw ValidationException::withMessages(['hari' => (Jadwal::HARI[$h] ?? "Hari {$h}")." sudah dipakai template \"{$terpakai[$h]}\". Satu hari hanya boleh memakai satu template."]);
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function templates(TahunAjaran $tahun): array
    {
        return JamPelajaranTemplate::where('tahun_ajaran_id', $tahun->id)->with('slots')->orderBy('id')->get()
            ->map(fn (JamPelajaranTemplate $t) => ['id' => $t->id, 'nama' => $t->nama, 'hari' => $t->hariUrut(), 'slots' => $t->slots->map->untukJson()->all()])->all();
    }
}
