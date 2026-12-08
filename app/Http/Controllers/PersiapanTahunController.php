<?php

namespace App\Http\Controllers;

use App\Support\LangkahTahunAjaran;
use Illuminate\Contracts\View\View;

/** Satu pintu menyiapkan tahun ajaran baru: langkah berurutan beserta statusnya. Halaman tiap langkah memakai halaman yang sudah ada. */
class PersiapanTahunController extends Controller
{
    public function index(): View
    {
        return view('persiapan-tahun.index', LangkahTahunAjaran::ringkasan());
    }
}
