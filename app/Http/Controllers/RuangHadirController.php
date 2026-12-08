<?php

namespace App\Http\Controllers;

use App\Peran;
use App\Support\RuangHadir;
use Illuminate\Http\RedirectResponse;

/** Menu "Ruang Hadir": meneruskan ke aplikasi presensi sekolah (session dipakai bersama, tanpa login ulang di domain utama). */
class RuangHadirController extends Controller
{
    public function buka(): RedirectResponse
    {
        abort_unless(RuangHadir::tersedia() && auth()->user()->punyaPeran(Peran::ADMIN, Peran::KEPSEK, Peran::GURU, Peran::WALI_KELAS, Peran::SISWA), 404);

        return redirect()->away(RuangHadir::url());
    }
}
