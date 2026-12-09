<?php

namespace App\Http\Controllers;

use App\Agenda;
use App\Berita;
use App\Gallery;
use App\Guru;
use App\Kategori;
use App\Mapel;
use App\Pengaturan;
use App\Pengumuman;
use App\ProgramUnggulan;
use App\Kelas;
use App\Siswa;
use App\Support\Akademik;
use App\Support\Ppdb;
use App\Testimoni;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Situs publik: beranda, profil, akademik, berita, pengumuman, agenda, galeri, kontak. */
class SitusController extends Controller
{
    public function beranda(): View
    {
        $tema = config('school.tema_depan');
        $sekolah = $tema === 'sekolah';

        $data = [
            'stat' => [
                'siswa' => Siswa::count(),
                'guru' => Guru::count(),
                'prestasi' => (int) config('school.stat_prestasi'),
                'alumni' => (int) config('school.stat_alumni'),
            ],
            'program' => ProgramUnggulan::where('aktif', true)->orderBy('urutan')->orderBy('id')->limit($sekolah ? 12 : 4)->get(),
            'berita' => Berita::with('kategori')->latest('id')->limit($sekolah ? 6 : 3)->get(),
            'galeri' => Gallery::latest('id')->limit(8)->get(),
            'testimoni' => Testimoni::where('aktif', true)->orderBy('urutan')->orderBy('id')->limit(6)->get(),
            'pengumuman' => Pengumuman::latest('pengumuman_id')->limit($sekolah ? 4 : 3)->get(),
            'ppdb' => Ppdb::status(),
        ];

        if ($sekolah) {
            $taId = Akademik::aktif()['tahun_ajaran_id'];
            $data['stat']['rombel'] = Kelas::when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))->count();
            $data['stat']['program'] = ProgramUnggulan::where('aktif', true)->count();
            $data['agenda'] = $this->agendaMendatang();
            $data['visiMisi'] = Pengaturan::where('slot', 2)->first();
        }

        return view([
            'portal' => 'public.beranda-portal',
            'modern' => 'public.beranda-modern',
            'sekolah' => 'public.beranda-sekolah',
        ][$tema] ?? 'public.beranda', $data);
    }

    /**
     * Agenda terdekat mulai hari ini. agenda_mulai berupa teks bebas, jadi tanggal dibaca di PHP;
     * bila tidak terbaca dipakai agenda_tanggal. Bila tidak ada agenda mendatang, tampilkan 4 terbaru.
     */
    private function agendaMendatang(): \Illuminate\Support\Collection
    {
        $semua = Agenda::latest('agenda_id')->limit(40)->get()->each(function (Agenda $a) {
            try {
                $a->tgl_mulai = filled($a->agenda_mulai) ? Carbon::parse($a->agenda_mulai) : null;
            } catch (\Throwable) {
                $a->tgl_mulai = null;
            }
            $a->tgl_mulai ??= $a->agenda_tanggal ? Carbon::parse($a->agenda_tanggal) : null;
        });

        $mendatang = $semua->filter(fn ($a) => $a->tgl_mulai && $a->tgl_mulai->gte(today()))->sortBy('tgl_mulai')->take(4)->values();

        return $mendatang->isNotEmpty() ? $mendatang : $semua->take(4)->values();
    }

    public function profil(): View
    {
        $sections = config('profil-sekolah');

        return view('public.profil', [
            'sections' => $sections,
            'rows' => Pengaturan::whereIn('slot', array_keys($sections))->get()->keyBy('slot'),
            'guru' => Guru::with(['mapel:id,mapel_nama', 'user:id,email'])->orderBy('nama_guru')->get(),
        ]);
    }

    public function aplikasi(): View
    {
        return view('public.aplikasi', ['aplikasi' => \App\Support\AplikasiSekolah::daftar()]);
    }

    public function akademik(): View
    {
        return view('public.akademik', [
            'program' => ProgramUnggulan::where('aktif', true)->orderBy('urutan')->orderBy('id')->get(),
            'mapel' => Mapel::orderBy('mapel_nama')->get(['id', 'mapel_nama']),
            'agenda' => Agenda::latest('agenda_id')->limit(4)->get(),
            'pengumuman' => Pengumuman::latest('pengumuman_id')->limit(4)->get(),
        ]);
    }

    public function berita(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $kategoriNama = $request->query('kategori');

        $berita = Berita::with('kategori')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('berita_judul', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('berita_isi', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->when($kategoriNama, fn ($query) => $query->whereHas('kategori', fn ($k) => $k->where('kategori_nama', $kategoriNama)))
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('public.berita', [
            'berita' => $berita,
            'kategori' => Kategori::withCount('berita')->orderBy('kategori_nama')->get(),
            'populer' => Berita::with('kategori')->orderByDesc('berita_views')->limit(5)->get(),
            'q' => $q,
            'kategoriAktif' => $kategoriNama,
        ]);
    }

    public function beritaShow(string $slug): View
    {
        $post = Berita::with(['kategori', 'media'])->where('berita_slug', $slug)->firstOrFail();
        $post->increment('berita_views');

        return view('public.berita-show', [
            'post' => $post,
            'terkait' => Berita::with('kategori')->where('kategori_id', $post->kategori_id)->whereKeyNot($post->id)->latest('id')->limit(3)->get(),
            'populer' => Berita::with('kategori')->orderByDesc('berita_views')->limit(5)->get(),
            'kategori' => Kategori::withCount('berita')->orderBy('kategori_nama')->get(),
        ]);
    }

    public function pengumuman(): View
    {
        return view('public.pengumuman', ['data' => Pengumuman::latest('pengumuman_id')->paginate(10)]);
    }

    public function agenda(): View
    {
        return view('public.agenda', ['data' => Agenda::latest('agenda_id')->paginate(10)]);
    }

    public function galeri(): View
    {
        return view('public.galeri', ['data' => Gallery::latest('id')->paginate(24)]);
    }

    public function kontak(): View
    {
        return view('public.kontak');
    }

    // ---------------------------------------------------------------- alamat lama -> alamat baru

    public function alihkanLama(string $tujuan, ?string $jangkar = null): RedirectResponse
    {
        return redirect(url($tujuan).($jangkar ? '#'.$jangkar : ''), 301);
    }
}
