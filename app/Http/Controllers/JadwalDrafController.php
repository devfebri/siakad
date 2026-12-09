<?php

namespace App\Http\Controllers;

use App\Guru;
use App\Jadwal;
use App\JadwalDraf;
use App\KetersediaanGuru;
use App\Kelas;
use App\Semester;
use App\Support\Akademik;
use App\Support\CekBentrokJadwal as Cek;
use App\Support\JadwalDrafService as Draf;
use App\Support\PengaturanAkademik;
use App\Support\Periode;
use App\Support\SekolahAktif;
use App\Support\TugasMengajarService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Menyusun draf jadwal secara manual (per rombel dan per guru) dengan pemeriksaan bentrok. Draf baru berlaku setelah diterbitkan. */
class JadwalDrafController extends Controller
{
    public function index(Request $request): View
    {
        Akademik::semesterAktif();

        $semua = Semester::with('tahunAjaran:id,nama')->orderByDesc('mulai')->get();
        $semester = $semua->firstWhere('id', (int) $request->query('semester')) ?? $semua->firstWhere('aktif', true) ?? $semua->first();

        return view('jadwal-draf.index', [
            'semua' => $semua,
            'semester' => $semester,
            'rombel' => $semester ? Kelas::where('tahun_ajaran_id', $semester->tahun_ajaran_id)->orderBy('nama_kelas')->get(['id', 'nama_kelas'])->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama_kelas]) : collect(),
            'guru' => Guru::orderBy('nama_guru')->get(['id', 'nama_guru']),
            'hari' => $semester ? Draf::hariDanSlot($semester) : [],
            'tulis' => auth()->user()->panel === 'admin',
            'tertutup' => (bool) $semester?->tahunAjaran?->isDitutup(),
            'maksJpHari' => PengaturanAkademik::maksJpPerHari(),
        ]);
    }

    public function rombel(Request $request): JsonResponse
    {
        [$semester, $rombelId] = $this->parameter($request, 'rombel_id', 'rombel');

        return response()->json([
            'entries' => Draf::untukRombel($semester, $rombelId)->map(fn ($d) => Draf::bentuk($d))->all(),
            'tugas' => Draf::tugasRombel($semester, $rombelId),
        ]);
    }

    public function guru(Request $request): JsonResponse
    {
        [$semester, $guruId] = $this->parameter($request, 'guru_id', 'guru');
        $entries = Draf::untukGuru($semester, $guruId);
        $beban = collect(TugasMengajarService::beban($semester))->firstWhere('guru_id', $guruId);

        return response()->json([
            'entries' => $entries->map(fn ($d) => Draf::bentuk($d))->all(),
            'ketersediaan' => Draf::ketersediaan($semester, $guruId)->map(fn ($k) => $this->bentukKetersediaan($k))->all(),
            'jp_terjadwal' => (int) $entries->sum('jp'),
            'jp_ditugaskan' => $beban['jp'] ?? 0,
        ]);
    }

    public function ringkasan(Request $request): JsonResponse
    {
        $semester = Semester::findOrFail($request->validate(['semester_id' => ['required', 'integer', SekolahAktif::ada('semester')]])['semester_id']);

        return response()->json(Draf::ringkasan($semester));
    }

    /** Pemeriksaan langsung sebelum menyimpan: kesalahan (menolak) dan peringatan (hanya memberi tahu). */
    public function periksa(Request $request): JsonResponse
    {
        [$semester, $data] = $this->validated($request);

        return response()->json(Cek::periksaDraf($semester, $data, $data['id'] ?? null));
    }

    public function store(Request $request): JsonResponse
    {
        [$semester, $data] = $this->validated($request);
        Periode::pastikanTerbuka($semester);

        return $this->simpan($semester, $data, new JadwalDraf(), 201);
    }

    /** Ubah isi blok, termasuk memindahkannya ke hari atau jam lain. */
    public function update(Request $request, JadwalDraf $draf): JsonResponse
    {
        [$semester, $data] = $this->validated($request, $draf->semester_id);
        Periode::pastikanTerbuka($semester);
        abort_unless($draf->semester_id === $semester->id, 404);

        return $this->simpan($semester, ['id' => $draf->id] + $data, $draf);
    }

    public function destroy(JadwalDraf $draf): JsonResponse
    {
        Periode::pastikanTerbuka($draf->semester);
        $draf->delete();

        return response()->json(['message' => 'Blok jadwal dihapus.']);
    }

    // ---------------------------------------------------------------- ketersediaan guru

    public function simpanKetersediaan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'semester_id' => ['required', 'integer', SekolahAktif::ada('semester')],
            'guru_id' => ['required', 'integer', SekolahAktif::ada('guru')],
            'hari' => ['required', 'integer', 'in:'.implode(',', array_keys(Jadwal::HARI))],
            'mulai' => ['required', 'date_format:H:i'],
            'selesai' => ['required', 'date_format:H:i', 'after:mulai'],
            'keterangan' => ['nullable', 'string', 'max:120'],
        ], ['selesai.after' => 'Jam selesai harus setelah jam mulai.', 'hari.in' => 'Pilih hari yang valid.'], ['guru_id' => 'guru']);

        $semester = Semester::findOrFail($data['semester_id']);
        Periode::pastikanTerbuka($semester);

        $k = KetersediaanGuru::create(['mulai' => Cek::detik($data['mulai']), 'selesai' => Cek::detik($data['selesai'])] + $data);

        return response()->json(['message' => 'Ketersediaan guru disimpan.', 'item' => $this->bentukKetersediaan($k)], 201);
    }

    public function hapusKetersediaan(KetersediaanGuru $ketersediaan): JsonResponse
    {
        Periode::pastikanTerbuka($ketersediaan->semester_id ? Semester::find($ketersediaan->semester_id) : null);
        $ketersediaan->delete();

        return response()->json(['message' => 'Dihapus.']);
    }

    // ---------------------------------------------------------------- pembantu

    /** @return array{0: Semester, 1: int} */
    private function parameter(Request $request, string $kunci, string $tabel): array
    {
        $data = $request->validate(['semester_id' => ['required', 'integer', SekolahAktif::ada('semester')], $kunci => ['required', 'integer', SekolahAktif::ada($tabel)]]);

        return [Semester::findOrFail($data['semester_id']), (int) $data[$kunci]];
    }

    /** @return array{0: Semester, 1: array<string, mixed>} */
    private function validated(Request $request, ?int $semesterTetap = null): array
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'semester_id' => $semesterTetap ? ['nullable'] : ['required', 'integer', SekolahAktif::ada('semester')],
            'rombel_id' => ['required', 'integer', SekolahAktif::ada('rombel')],
            'tugas_id' => ['required', 'integer', SekolahAktif::ada('tugas_mengajar')],
            'hari' => ['required', 'integer', 'between:1,7'],
            'jam_ke_mulai' => ['required', 'integer', 'min:1'],
            'jam_ke_selesai' => ['required', 'integer', 'min:1'],
            'ruang' => ['nullable', 'string', 'max:40'],
        ], [], ['jam_ke_mulai' => 'jam mulai', 'jam_ke_selesai' => 'jam selesai']);

        $semester = Semester::findOrFail($semesterTetap ?? $data['semester_id']);

        return [$semester, $data];
    }

    /** @param array<string, mixed> $data */
    private function simpan(Semester $semester, array $data, JadwalDraf $draf, int $status = 200): JsonResponse
    {
        $hasil = Cek::periksaDraf($semester, $data, $draf->exists ? $draf->id : null);
        if ($hasil['errors']) {
            throw ValidationException::withMessages(['jam_ke_mulai' => $hasil['errors']]);
        }

        $draf->fill([
            'semester_id' => $semester->id, 'rombel_id' => $data['rombel_id'], 'tugas_mengajar_id' => $data['tugas_id'], 'hari' => $data['hari'],
            'jam_ke_mulai' => $data['jam_ke_mulai'], 'jam_ke_selesai' => $data['jam_ke_selesai'], 'jp' => $hasil['slot']['jp'],
            'jam_mulai' => $hasil['slot']['mulai'], 'jam_selesai' => $hasil['slot']['selesai'], 'ruang' => filled($data['ruang'] ?? null) ? trim($data['ruang']) : null,
        ])->save();

        return response()->json(['message' => 'Blok jadwal disimpan.', 'warnings' => $hasil['warnings'], 'id' => $draf->id], $status);
    }

    /** @return array<string, mixed> */
    private function bentukKetersediaan(KetersediaanGuru $k): array
    {
        return ['id' => $k->id, 'hari' => $k->hari, 'mulai' => $k->mulai_hm, 'selesai' => $k->selesai_hm, 'keterangan' => $k->keterangan];
    }
}
