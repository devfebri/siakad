<?php

namespace App\Http\Controllers;

use App\Semester;
use App\Support\JadwalLama;
use App\Support\JadwalTerbitService as Terbit;
use App\Support\Periode;
use App\Support\SekolahAktif;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Penerbitan draf jadwal: pratinjau perubahan, menerbitkan dengan tanggal berlaku, dan riwayat. */
class JadwalTerbitController extends Controller
{
    /** Pratinjau: bentrok, JP belum terjadwal, guru di bawah target, dan jumlah baris yang ditambah/diakhiri/tetap. */
    public function rencana(Request $request): JsonResponse
    {
        [$semester, $mulai] = $this->parameter($request);

        return response()->json(Terbit::rencana($semester, $mulai) + ['riwayat' => Terbit::riwayat($semester)]);
    }

    public function terbitkan(Request $request): JsonResponse
    {
        [$semester, $mulai] = $this->parameter($request);

        $log = Terbit::terbitkan($semester, $mulai, auth()->id());

        return response()->json([
            'message' => "Jadwal diterbitkan, berlaku mulai {$mulai->translatedFormat('d F Y')}: {$log->ringkasan['ditambah']} baris baru, {$log->ringkasan['diakhiri']} diakhiri, {$log->ringkasan['tetap']} tetap.",
            'riwayat' => Terbit::riwayat($semester),
        ], 201);
    }

    /** Jadwal yang dibuat sebelum ada Tugas Mengajar dijadikan tugas mengajar dan draf. Aman diulang. */
    public function dariJadwalLama(Request $request): JsonResponse
    {
        $semester = Semester::findOrFail($request->validate(['semester_id' => ['required', 'integer', SekolahAktif::ada('semester')]])['semester_id']);
        Periode::pastikanTerbuka($semester);

        $hasil = JadwalLama::bangun($semester);

        return response()->json([
            'message' => "{$hasil['tugas']} tugas mengajar dan {$hasil['draf']} blok draf dibuat dari jadwal lama".($hasil['dilewati'] ? " ({$hasil['dilewati']} baris dilewati karena satu rombel-mapel punya lebih dari satu guru)." : '.'),
        ] + $hasil);
    }

    /** @return array{0: Semester, 1: Carbon} */
    private function parameter(Request $request): array
    {
        $data = $request->validate([
            'semester_id' => ['required', 'integer', SekolahAktif::ada('semester')],
            'berlaku_mulai' => ['nullable', 'date_format:Y-m-d'],
        ], ['berlaku_mulai.date_format' => 'Tanggal berlaku harus berformat tahun-bulan-hari.'], ['berlaku_mulai' => 'tanggal berlaku']);

        $semester = Semester::findOrFail($data['semester_id']);

        return [$semester, isset($data['berlaku_mulai']) ? Carbon::createFromFormat('Y-m-d', $data['berlaku_mulai'])->startOfDay() : Terbit::tanggalBawaan($semester)];
    }
}
