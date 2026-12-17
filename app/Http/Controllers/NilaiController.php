<?php

namespace App\Http\Controllers;

use App\Support\SekolahAktif;
use App\Penilaian;
use App\Siswa;
use App\Semester;
use App\Support\Akademik;
use App\TahunAjaran;
use App\Support\Rapor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Rapor siswa. Hanya memuat nilai yang sudah divalidasi; pengisian nilai ada di PenilaianController. */
class NilaiController extends Controller
{
    /** Daftar siswa satu kelas (untuk memilih rapor). */
    public function daftarSiswa(Request $request): JsonResponse
    {
        $kelasId = (int) $request->validate(['kelas_id' => ['required', 'integer', SekolahAktif::ada('rombel')]])['kelas_id'];

        return response()->json(['siswa' => Siswa::where('kelas_id', $kelasId)->orderBy('nama_siswa')->get(['id', 'nisn', 'nama_siswa'])
            ->map(fn (Siswa $s) => ['id' => $s->id, 'nama' => $s->nama_siswa.' · '.$s->nisn])]);
    }

    /** Rapor siswa (admin/guru memilih siswa). */
    public function rapor(Request $request, Siswa $siswa): View
    {
        return $this->tampilkanRapor($request, $siswa->loadMissing('kelas', 'user'));
    }

    /** Rapor milik siswa yang login, beserta draft nilai yang dikirim gurunya. */
    public function raporSaya(Request $request): View
    {
        $siswa = auth()->user()->siswa;
        abort_unless($siswa, 404);

        return $this->tampilkanRapor($request, $siswa->loadMissing('kelas', 'user'), true);
    }

    public function tampilkanRapor(Request $request, Siswa $siswa, bool $denganDraft = false): View
    {
        $akademik = Akademik::aktif();
        $tahun = $request->query('tahun_ajaran', $akademik['tahun_ajaran']);
        $jenis = $request->query('semester', $akademik['semester']);
        abort_unless(preg_match('/^\d{4}\/\d{4}$/', (string) $tahun) && in_array($jenis, Semester::JENIS, true), 404);

        // semester yang belum ada di tabel (mis. periode aktif otomatis) tampil sebagai rapor kosong
        $semester = Semester::cari($tahun, $jenis) ?? new Semester(['jenis' => $jenis, 'kkm' => $akademik['kkm']]);
        $semester->setRelation('tahunAjaran', $semester->tahunAjaran ?? new TahunAjaran(['nama' => $tahun]));

        return view('nilai.rapor', [
            'siswa' => $siswa,
            'rapor' => Rapor::susun($siswa, $semester),
            'pilihanTahun' => Rapor::pilihanTahun(),
            'draft' => $denganDraft && $semester->exists ? $this->draft($siswa, $semester) : collect(),
        ]);
    }

    /** Draft yang sudah dikirim kepada siswa ini dan belum divalidasi. */
    private function draft(Siswa $siswa, Semester $semester)
    {
        return Penilaian::with('mapel:id,mapel_nama', 'guru:id,nama_guru')->where('semester_id', $semester->id)
            ->whereNotNull('dikirim_draft_at')->where('status', '!=', Penilaian::DIVALIDASI)->get()
            ->filter(fn (Penilaian $p) => isset($p->draft_data[$siswa->id]))
            ->map(fn (Penilaian $p) => [
                'mapel' => $p->mapel?->mapel_nama ?? '-', 'guru' => $p->guru?->nama_guru ?? '-',
                'dikirim' => $p->dikirim_draft_at, 'nilai' => $p->draft_data[$siswa->id],
            ])->sortBy('mapel')->values();
    }
}
