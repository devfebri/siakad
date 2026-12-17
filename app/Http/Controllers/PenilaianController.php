<?php

namespace App\Http\Controllers;

use App\Kelas;
use App\Nilai;
use App\Penilaian;
use App\Semester;
use App\Support\Akademik;
use App\Support\LembarNilai;
use App\Support\MapelGuru;
use App\Support\SekolahAktif;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur penilaian: Admin membuka periode; Guru mengisi bobot per mapel, mengisi nilai, mengirim draft, lalu menyimpan
 * permanen; Kepala Sekolah menyetujui atau mengembalikan (tanpa mengubah angka).
 */
class PenilaianController extends Controller
{
    private const BELUM_DIBUKA = 'Penilaian semester belum dibuka.';
    private const BUKAN_PENGAMPU = 'Anda hanya dapat menilai mata pelajaran yang Anda ajar.';

    public function index(): View
    {
        return match (auth()->user()->panel) {
            'guru' => $this->indexGuru(),
            'kepsek' => $this->indexKepsek(),
            default => $this->indexAdmin(),
        };
    }

    private function indexAdmin(): View
    {
        $aktif = Akademik::semesterAktif();

        return view('nilai.index', [
            'semesterAktif' => $aktif,
            'daftarSemester' => Semester::with('tahunAjaran')->orderByDesc('mulai')->get(),
            'lembar' => $this->daftarLembar()->where('semester_id', $aktif->id)->get(),
            'kelas' => Kelas::tahunAktif()->orderBy('nama_kelas')->get(['id', 'nama_kelas']),
        ]);
    }

    private function indexGuru(): View
    {
        $semester = Semester::penilaianBerjalan();
        $guru = auth()->user()->guru;
        $pasangan = $semester && $guru ? LembarNilai::pasanganGuru($guru, $semester) : collect();
        $ada = $semester ? Penilaian::where('semester_id', $semester->id)->get()->keyBy(fn ($p) => $p->rombel_id.'-'.$p->mapel_id) : collect();

        return view('nilai.guru', [
            'semester' => $semester,
            'guru' => $guru,
            'daftar' => $pasangan->map(fn ($p) => $p + ['lembar' => $ada->get($p['rombel']->id.'-'.$p['mapel']->id)]),
            'kelas' => Kelas::tahunAktif()->orderBy('nama_kelas')->get(['id', 'nama_kelas']),
        ]);
    }

    private function indexKepsek(): View
    {
        return view('nilai.kepsek', [
            'menunggu' => $this->daftarLembar()->where('status', Penilaian::PERMANEN)->oldest('disimpan_permanen_at')->get(),
            'selesai' => $this->daftarLembar()->whereIn('status', [Penilaian::DIVALIDASI, Penilaian::DIKEMBALIKAN])
                ->where('semester_id', Akademik::aktif()['semester_id'] ?? 0)->latest('updated_at')->get(),
        ]);
    }

    private function daftarLembar()
    {
        return Penilaian::query()->with(['rombel:id,nama_kelas', 'mapel:id,mapel_nama', 'guru:id,nama_guru', 'semester.tahunAjaran']);
    }

    /** Admin membuka atau menutup periode penilaian satu semester. */
    public function periode(Request $request, Semester $semester): JsonResponse
    {
        $buka = (bool) $request->validate(['buka' => ['required', 'boolean']])['buka'];
        $semester->update(['penilaian_dibuka' => $buka, 'penilaian_diubah_at' => now(), 'penilaian_diubah_oleh' => auth()->id()]);

        return response()->json(['message' => 'Penilaian '.$semester->label.($buka ? ' dibuka.' : ' ditutup.'), 'redirect' => route('admin/nilai')]);
    }

    /** Guru menyimpan bobot nilai akhir satu mapel di satu rombel. */
    public function bobot(Request $request): JsonResponse
    {
        $semester = Semester::penilaianBerjalan();
        abort_unless($semester, 403, self::BELUM_DIBUKA);

        $komponen = array_keys(Nilai::KOMPONEN);
        $aturan = [
            'rombel_id' => ['required', 'integer', SekolahAktif::ada('rombel')],
            'mapel_id' => ['required', 'integer', SekolahAktif::ada('mapel')],
            'bobot' => ['required', 'array'],
        ];
        $atribut = [];
        foreach ($komponen as $k) {
            $aturan["bobot.$k"] = ['required', 'integer', 'between:0,100'];
            $atribut["bobot.$k"] = 'bobot '.Nilai::KOMPONEN[$k];
        }
        $data = $request->validate($aturan, [], $atribut);

        $guru = auth()->user()->guru;
        $rombel = Kelas::findOrFail($data['rombel_id']);
        abort_unless(
            $guru && $rombel->tahun_ajaran_id === $semester->tahun_ajaran_id && MapelGuru::boleh($guru, (int) $data['mapel_id'], $semester, $rombel->id),
            403, self::BUKAN_PENGAMPU,
        );

        $total = array_sum(array_map(fn ($k) => (int) $data['bobot'][$k], $komponen));
        if ($total !== 100) {
            throw ValidationException::withMessages(['bobot.absensi' => "Total bobot harus 100% (sekarang {$total}%)."]);
        }

        DB::transaction(function () use ($data, $komponen, $semester, $guru) {
            $p = Penilaian::firstOrNew(['semester_id' => $semester->id, 'rombel_id' => $data['rombel_id'], 'mapel_id' => $data['mapel_id']]);
            // lembar milik guru lain hanya boleh diambil alih bila ia sudah tidak mengajar di situ
            abort_if(
                $p->guru_id && $p->guru_id !== $guru->id && $p->guru && MapelGuru::boleh($p->guru, $p->mapel_id, $semester, $p->rombel_id),
                403, 'Lembar nilai ini dipegang guru lain.',
            );
            abort_if($p->exists && ! $p->bisaDiubah(), 409, 'Nilai sudah disimpan permanen, bobot tidak bisa diubah.');

            $p->guru_id = $guru->id;
            foreach ($komponen as $k) {
                $p->{"bobot_$k"} = (int) $data['bobot'][$k];
            }
            $p->save();
        });

        return response()->json(['message' => 'Bobot disimpan. Anda bisa mulai menilai.', 'redirect' => route('guru/nilai')]);
    }

    /** Lembar nilai satu mapel-rombel: guru mengisi, admin dan kepala sekolah hanya melihat. */
    public function lembar(Penilaian $penilaian): View|RedirectResponse
    {
        $panel = auth()->user()->panel;
        if ($panel === 'guru') {
            $this->pastikanPemilik($penilaian);
            if (! $penilaian->bobotLengkap()) {
                return redirect()->route('guru/nilai')->with('toast_error', 'Lengkapi bobot nilai (total 100%) sebelum mulai menilai.');
            }
        }
        $penilaian->load('rombel', 'mapel', 'guru', 'semester.tahunAjaran', 'validator', 'pengembali');

        return view('nilai.lembar', [
            'p' => $penilaian,
            'baris' => LembarNilai::baris($penilaian),
            'bisaIsi' => $panel === 'guru' && $penilaian->bisaDiubah() && $penilaian->semester->penilaian_dibuka,
        ]);
    }

    /** Guru menyimpan isian, sekaligus (bila diminta) mengirim draft atau menyimpan permanen. */
    public function simpan(Request $request, Penilaian $penilaian): JsonResponse
    {
        $this->pastikanPemilik($penilaian);
        abort_unless($penilaian->semester->penilaian_dibuka, 403, self::BELUM_DIBUKA);

        $aturan = ['aksi' => ['required', 'in:simpan,draft,permanen'], 'items' => ['present', 'array'], 'items.*' => ['array']];
        $pesan = [];
        foreach (Nilai::MANUAL as $k) {
            $aturan["items.*.$k"] = ['nullable', 'numeric', 'between:0,100'];
            $pesan["items.*.$k.between"] = 'Nilai harus antara 0 dan 100.';
        }
        $data = $request->validate($aturan, $pesan);

        $hasil = DB::transaction(function () use ($penilaian, $data) {
            $p = Penilaian::whereKey($penilaian->id)->lockForUpdate()->firstOrFail();
            abort_unless($p->bisaDiubah(), 409, 'Nilai sudah disimpan permanen dan tidak bisa diubah.');
            abort_unless($p->bobotLengkap(), 422, 'Bobot nilai belum lengkap (total harus 100%).');

            $this->tulisNilai($p, $data['items']);

            return match ($data['aksi']) {
                'draft' => $this->kirimDraft($p),
                'permanen' => $this->simpanPermanen($p),
                default => 'Nilai disimpan.',
            };
        });

        return response()->json(['message' => $hasil, 'redirect' => route('guru/nilai.lembar', $penilaian)]);
    }

    public function validasi(Penilaian $penilaian): JsonResponse
    {
        $this->putuskan($penilaian, ['status' => Penilaian::DIVALIDASI, 'divalidasi_oleh' => auth()->id(), 'divalidasi_at' => now()]);

        return response()->json(['message' => 'Nilai divalidasi.', 'redirect' => route('kepsek/nilai')]);
    }

    public function kembalikan(Request $request, Penilaian $penilaian): JsonResponse
    {
        $data = $request->validate(['catatan' => ['required', 'string', 'max:500']], [], ['catatan' => 'catatan pengembalian']);
        $this->putuskan($penilaian, [
            'status' => Penilaian::DIKEMBALIKAN, 'dikembalikan_oleh' => auth()->id(), 'dikembalikan_at' => now(), 'catatan_pengembalian' => $data['catatan'],
        ]);

        return response()->json(['message' => 'Nilai dikembalikan ke guru.', 'redirect' => route('kepsek/nilai')]);
    }

    /** Nilai kosong menghapus. Kolom yang tidak dikirim tidak disentuh. Siswa di luar lembar diabaikan. */
    private function tulisNilai(Penilaian $p, array $items): void
    {
        $sah = LembarNilai::siswa($p)->keyBy('id');

        foreach ($items as $siswaId => $isian) {
            if (! $sah->has((int) $siswaId)) {
                continue;
            }

            foreach (Nilai::MANUAL as $jenis) {
                if (! array_key_exists($jenis, $isian)) {
                    continue;
                }

                $kunci = ['siswa_id' => (int) $siswaId, 'mapel_id' => $p->mapel_id, 'jenis' => $jenis, 'semester_id' => $p->semester_id];
                $lama = Nilai::where($kunci)->first();
                $this->pastikanTidakTerkunci($p, $lama, $sah[(int) $siswaId]->nama_siswa);

                if ($isian[$jenis] === null || $isian[$jenis] === '') {
                    $lama?->delete();
                } else {
                    Nilai::updateOrCreate($kunci, ['kelas_id' => $p->rombel_id, 'nilai' => $isian[$jenis], 'dicatat_oleh' => auth()->id()]);
                }
            }
        }
    }

    /** Siswa pindahan: nilainya di rombel lama yang sudah permanen/divalidasi tidak boleh tertimpa. */
    private function pastikanTidakTerkunci(Penilaian $p, ?Nilai $lama, string $nama): void
    {
        if (! $lama || $lama->kelas_id === $p->rombel_id) {
            return;
        }

        $terkunci = Penilaian::where('semester_id', $p->semester_id)->where('mapel_id', $p->mapel_id)->where('rombel_id', $lama->kelas_id)
            ->whereIn('status', [Penilaian::PERMANEN, Penilaian::DIVALIDASI])->exists();
        abort_if($terkunci, 409, "Nilai {$nama} di rombel sebelumnya sudah dikunci. Hubungi Kepala Sekolah.");
    }

    /** Salinan isi lembar saat ini untuk dilihat siswa (tidak ikut berubah bila guru mengedit lagi). */
    private function kirimDraft(Penilaian $p): string
    {
        $baris = LembarNilai::baris($p);
        abort_if(
            $baris->every(fn ($b) => collect(Nilai::MANUAL)->every(fn ($k) => $b[$k] === null)),
            422, 'Belum ada nilai untuk dikirim.',
        );

        $p->update([
            'dikirim_draft_at' => now(),
            'draft_data' => $baris->mapWithKeys(fn ($b) => [$b['id'] => collect($b)->except(['id', 'nisn', 'nama'])->all()])->all(),
        ]);

        return 'Draft nilai dikirim ke siswa.';
    }

    private function simpanPermanen(Penilaian $p): string
    {
        $baris = LembarNilai::baris($p);
        abort_if($baris->isEmpty(), 422, 'Belum ada siswa di rombel ini.');

        $bobot = $p->bobot();
        $wajib = array_values(array_filter(Nilai::MANUAL, fn ($k) => $bobot[$k] > 0));
        $kurang = $baris->filter(fn ($b) => $b['akhir'] === null || collect($wajib)->contains(fn ($k) => $b[$k] === null));
        abort_if($kurang->isNotEmpty(), 422, 'Nilai belum lengkap untuk '.$kurang->count().' siswa (mis. '.($kurang->first()['nama'] ?? '-').').');

        // salin nilai absensi seperti keadaannya saat disimpan
        LembarNilai::nilaiQuery($p)->where('jenis', 'absensi')->delete();
        foreach ($baris->whereNotNull('absensi') as $b) {
            Nilai::updateOrCreate(
                ['siswa_id' => $b['id'], 'mapel_id' => $p->mapel_id, 'jenis' => 'absensi', 'semester_id' => $p->semester_id],
                ['kelas_id' => $p->rombel_id, 'nilai' => $b['absensi'], 'dicatat_oleh' => auth()->id()],
            );
        }

        $p->update(['status' => Penilaian::PERMANEN, 'disimpan_permanen_at' => now()]);

        return 'Nilai disimpan permanen dan menunggu validasi Kepala Sekolah.';
    }

    /** Hanya lembar yang menunggu validasi; syarat status di kueri mencegah dua keputusan bersamaan. */
    private function putuskan(Penilaian $p, array $ubah): void
    {
        $berubah = Penilaian::whereKey($p->id)->where('status', Penilaian::PERMANEN)->update($ubah);
        abort_unless($berubah, 409, 'Nilai ini tidak sedang menunggu validasi.');
    }

    private function pastikanPemilik(Penilaian $p): void
    {
        $guru = auth()->user()->guru;
        abort_unless($guru && $p->guru_id === $guru->id && MapelGuru::boleh($guru, $p->mapel_id, $p->semester, $p->rombel_id), 403, self::BUKAN_PENGAMPU);
    }
}
