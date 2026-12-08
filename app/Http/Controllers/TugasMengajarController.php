<?php

namespace App\Http\Controllers;

use App\Guru;
use App\GuruMapel;
use App\Kelas;
use App\Semester;
use App\Support\Akademik;
use App\Support\PengaturanAkademik;
use App\Support\Periode;
use App\Support\SekolahAktif;
use App\Support\TugasMengajarService as Tugas;
use App\TugasMengajar;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Pembagian tugas mengajar: guru untuk tiap mapel di tiap rombel, per semester. Admin menulis; kepala sekolah hanya melihat. */
class TugasMengajarController extends Controller
{
    public function index(Request $request): View
    {
        Akademik::semesterAktif();

        $semua = Semester::with('tahunAjaran:id,nama')->orderByDesc('mulai')->get();
        $semester = $semua->firstWhere('id', (int) $request->query('semester')) ?? $semua->firstWhere('aktif', true) ?? $semua->first();

        return view('tugas-mengajar.index', [
            'semua' => $semua,
            'semester' => $semester,
            'data' => $this->muat($semester),
            'tulis' => auth()->user()->panel === 'admin',
        ]);
    }

    /** Seluruh data tabel (dimuat ulang setelah salin atau isi kolom). */
    public function data(Request $request): JsonResponse
    {
        $semester = Semester::findOrFail($request->validate(['semester_id' => ['required', 'integer', SekolahAktif::ada('semester')]])['semester_id']);

        return response()->json($this->muat($semester));
    }

    /** Simpan satu sel: guru dan/atau JP. guru_id kosong = belum ada guru; jp kosong = ikut kurikulum. */
    public function sel(Request $request): JsonResponse
    {
        $data = $request->validate([
            'semester_id' => ['required', 'integer', SekolahAktif::ada('semester')],
            'rombel_id' => ['required', 'integer', SekolahAktif::ada('rombel')],
            'mapel_id' => ['required', 'integer', SekolahAktif::ada('mapel')],
            'guru_id' => ['nullable', 'integer', SekolahAktif::ada('guru')],
            'jp' => ['nullable', 'integer', 'between:1,'.KurikulumController::MAKS_JP],
        ], ['jp.between' => 'JP per minggu harus antara 1 dan '.KurikulumController::MAKS_JP.'.'], ['jp' => 'JP']);

        $semester = Semester::findOrFail($data['semester_id']);
        Periode::pastikanTerbuka($semester);

        $hasil = Tugas::isi($semester, Kelas::findOrFail($data['rombel_id']), (int) $data['mapel_id'], isset($data['guru_id']) ? (int) $data['guru_id'] : null, isset($data['jp']) ? (int) $data['jp'] : null);

        return response()->json($hasil + ['beban' => Tugas::beban($semester)]);
    }

    /** Satu guru untuk satu mapel di beberapa rombel sekaligus. Rombel yang tidak mengajarkan mapel itu dilewati. */
    public function isiKolom(Request $request): JsonResponse
    {
        $data = $request->validate([
            'semester_id' => ['required', 'integer', SekolahAktif::ada('semester')],
            'mapel_id' => ['required', 'integer', SekolahAktif::ada('mapel')],
            'guru_id' => ['required', 'integer', SekolahAktif::ada('guru')],
            'rombel_ids' => ['required', 'array', 'min:1'],
            'rombel_ids.*' => ['integer', SekolahAktif::ada('rombel')],
        ], ['rombel_ids.required' => 'Pilih minimal satu rombel.', 'rombel_ids.min' => 'Pilih minimal satu rombel.'], ['guru_id' => 'guru']);

        $semester = Semester::findOrFail($data['semester_id']);
        Periode::pastikanTerbuka($semester);

        $terisi = 0;
        $dilewati = 0;
        $tidakMengampu = false;
        DB::transaction(function () use ($data, $semester, &$terisi, &$dilewati, &$tidakMengampu) {
            foreach (Kelas::whereIn('id', $data['rombel_ids'])->get() as $rombel) {
                try {
                    $jp = TugasMengajar::where(['semester_id' => $semester->id, 'rombel_id' => $rombel->id, 'mapel_id' => $data['mapel_id']])->value('jp_per_minggu');
                    $hasil = Tugas::isi($semester, $rombel, (int) $data['mapel_id'], (int) $data['guru_id'], $jp ? (int) $jp : null);
                    $tidakMengampu = $tidakMengampu || $hasil['tidak_mengampu'];
                    $terisi++;
                } catch (ValidationException $e) {
                    if (isset($e->errors()['guru_id'])) {
                        throw $e; // mode ketat: seluruh permintaan ditolak
                    }
                    $dilewati++;
                }
            }
        });

        return response()->json([
            'message' => "{$terisi} rombel diisi".($dilewati ? ", {$dilewati} dilewati (mapel tidak diajarkan di tingkatnya)." : '.'),
            'tidak_mengampu' => $tidakMengampu,
        ] + $this->muat($semester));
    }

    /** Salin dari semester sebelumnya: hanya mengisi sel yang belum ada gurunya. Antar tahun ajaran, rombel dipadankan menurut nama. */
    public function salin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'semester_id' => ['required', 'integer', SekolahAktif::ada('semester')],
            'dari_semester_id' => ['nullable', 'integer', SekolahAktif::ada('semester')],
        ]);

        $semester = Semester::findOrFail($data['semester_id']);
        Periode::pastikanTerbuka($semester);

        $dari = isset($data['dari_semester_id']) ? Semester::find($data['dari_semester_id']) : Tugas::sumberSalinan($semester);
        if (! $dari || $dari->id === $semester->id) {
            throw ValidationException::withMessages(['dari_semester_id' => 'Belum ada semester sebelumnya yang punya pembagian tugas mengajar.']);
        }

        $serumpun = $dari->tahun_ajaran_id === $semester->tahun_ajaran_id;
        $rombelBaru = Kelas::where('tahun_ajaran_id', $semester->tahun_ajaran_id)->get()->keyBy('id');
        $rombelLama = Kelas::where('tahun_ajaran_id', $dari->tahun_ajaran_id)->get()->keyBy('id');
        $menurutNama = $rombelBaru->keyBy(fn (Kelas $k) => mb_strtolower($k->nama_kelas));
        $sudah = TugasMengajar::where('semester_id', $semester->id)->whereNotNull('guru_id')->get()->keyBy(fn ($t) => $t->rombel_id.'-'.$t->mapel_id);

        $disalin = 0;
        $dilewati = 0;
        DB::transaction(function () use ($dari, $semester, $serumpun, $rombelBaru, $rombelLama, $menurutNama, $sudah, &$disalin, &$dilewati) {
            foreach (TugasMengajar::where('semester_id', $dari->id)->whereNotNull('guru_id')->get() as $t) {
                $tujuan = $serumpun ? $rombelBaru->get($t->rombel_id) : $menurutNama->get(mb_strtolower((string) $rombelLama->get($t->rombel_id)?->nama_kelas));
                if (! $tujuan || $sudah->has($tujuan->id.'-'.$t->mapel_id) || ! Guru::whereKey($t->guru_id)->exists()) {
                    $dilewati++;

                    continue;
                }
                try {
                    Tugas::jpBawaan($semester, $tujuan, $t->mapel_id);
                    TugasMengajar::updateOrCreate(['semester_id' => $semester->id, 'rombel_id' => $tujuan->id, 'mapel_id' => $t->mapel_id], ['guru_id' => $t->guru_id, 'jp_per_minggu' => $t->jp_per_minggu]);
                    $disalin++;
                } catch (ValidationException) {
                    $dilewati++; // mapel tidak diajarkan di tingkat itu pada kurikulum semester ini
                }
            }
        });

        return response()->json([
            'message' => "{$disalin} tugas disalin dari {$dari->label}".($dilewati ? " ({$dilewati} dilewati: sudah terisi, rombel tidak ada, atau mapel tidak ada di kurikulum)." : '.'),
        ] + $this->muat($semester));
    }

    /** "Tambahkan mapel ini ke guru": menambah mapel ke daftar yang diampu tanpa mengubah mapel utamanya. */
    public function tambahMapelGuru(Request $request, Guru $guru): JsonResponse
    {
        $mapelId = (int) $request->validate(['mapel_id' => ['required', 'integer', SekolahAktif::ada('mapel')]])['mapel_id'];

        $guru->tetapkanMapel(array_unique([...GuruMapel::where('guru_id', $guru->id)->pluck('mapel_id')->all(), $mapelId]));
        $guru->touch(); // kabari E-Learning (webhook) bahwa data guru berubah

        return response()->json(['message' => "Mapel ditambahkan ke {$guru->nama_guru}.", 'mapel' => GuruMapel::where('guru_id', $guru->id)->pluck('mapel_id')]);
    }

    /** @return array<string, mixed> */
    private function muat(?Semester $semester): array
    {
        if (! $semester) {
            return ['peta' => ['rombel' => [], 'mapel' => [], 'sel' => []], 'guru' => [], 'beban' => []];
        }

        return [
            'peta' => Tugas::peta($semester),
            'guru' => Tugas::daftarGuru(),
            'beban' => Tugas::beban($semester),
            'pengaturan' => [
                'mode' => PengaturanAkademik::modePilihGuru(), 'tampil_beban' => PengaturanAkademik::tampilBeban(),
                'target' => PengaturanAkademik::targetJpMin(), 'batas' => PengaturanAkademik::batasJpMaks(),
            ],
            'tertutup' => (bool) $semester->tahunAjaran?->isDitutup(),
        ];
    }
}
