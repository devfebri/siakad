{{-- Beranda tema "portal" (gaya situs sekolah kejuruan). Beranda lama ada di beranda.blade.php. --}}
@extends('layouts.public')

@section('description', config('school.hero_deskripsi'))
@if (config('school.hero_gambar'))
    @section('og_image', asset(config('school.hero_gambar')))
@endif

@section('content')
    @php
        $slide = collect();
        if (config('school.hero_gambar')) {
            $slide->push(asset(config('school.hero_gambar')));
        }
        foreach ($galeri->take(3) as $g) {
            $slide->push(asset('storage/gallery/'.$g->foto));
        }
        $wa = config('school.whatsapp') ? 'https://wa.me/'.preg_replace('/\D/', '', config('school.whatsapp')) : null;
        $ppdbAktif = \App\Support\AksesSekolah::modul('ppdb');
        $konten = \App\Support\AksesSekolah::modul('konten_web');
    @endphp

    {{-- ======================================================= HERO --}}
    <section class="bg-night relative isolate overflow-hidden text-white" x-data="{ i: 0, n: {{ max($slide->count(), 1) }}, t: null }" x-init="if (n > 1) t = setInterval(() => i = (i + 1) % n, 6000)">
        <div class="bg-buku pointer-events-none absolute inset-0 -z-10"></div>
        <div class="pointer-events-none absolute -top-32 -left-24 -z-10 size-[28rem] rounded-full bg-primary opacity-60 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-24 bottom-0 -z-10 size-96 rounded-full bg-accent/20 blur-3xl"></div>
        <i class="bi bi-book pointer-events-none absolute top-10 right-[6%] -z-10 rotate-12 text-7xl text-white/10"></i>
        <i class="bi bi-pencil pointer-events-none absolute bottom-28 left-[44%] -z-10 hidden -rotate-12 text-6xl text-white/10 lg:block"></i>

        <div class="mx-auto grid max-w-7xl items-center gap-14 px-4 pt-14 pb-32 sm:px-6 lg:grid-cols-2 lg:px-8 lg:pt-20 lg:pb-36">
            <div class="min-w-0">
                @if ($ppdb['state'] === 'buka' && $ppdbAktif)
                    <a href="{{ route('ppdb') }}" class="mb-6 inline-flex items-center gap-2 rounded-full bg-white/10 py-1.5 pr-4 pl-1.5 text-sm font-semibold text-white no-underline ring-1 ring-accent/60 transition hover:bg-white/20 hover:text-white">
                        <span class="rounded-full bg-accent px-2.5 py-0.5 text-xs font-extrabold text-slate-900">PPDB</span> Pendaftaran {{ $ppdb['tahun_ajaran'] }} dibuka <i class="bi bi-arrow-right"></i>
                    </a>
                @endif
                <p class="animate__animated animate__fadeInDown mb-3 flex items-center gap-3 text-sm font-bold tracking-widest text-accent uppercase"><span class="h-1 w-10 rounded-full bg-accent"></span>Selamat Datang di</p>
                <h1 style="--animate-delay:200ms" class="animate__animated animate__fadeInLeft animate__delay-custom font-display text-4xl leading-[1.1] font-extrabold sm:text-5xl lg:text-6xl">{{ config('school.name') }}</h1>
                <p style="--animate-delay:400ms" class="animate__animated animate__fadeInLeft animate__delay-custom mt-5 max-w-xl font-display text-xl leading-snug font-bold text-accent sm:text-2xl">{{ config('school.hero_judul') }}</p>
                <p class="mt-4 max-w-xl leading-relaxed text-white/75">{{ config('school.hero_deskripsi') }}</p>
                <div style="--animate-delay:600ms" class="animate__animated animate__fadeInUp animate__delay-custom mt-8 flex flex-wrap gap-3">
                    @if ($ppdbAktif)<a href="{{ route('ppdb') }}" class="btn btn-accent btn-lg rounded-full shadow-lg shadow-black/30"><i class="bi bi-pencil-square"></i> Daftar Sekarang</a>@endif
                    <a href="{{ route('profil') }}" class="btn btn-lg rounded-full border-2 border-white/50 text-white hover:border-white hover:bg-white hover:text-slate-900"><i class="bi bi-building"></i> Profil Sekolah</a>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-xl">
                <div class="absolute inset-0 translate-x-2 translate-y-3 rotate-2 rounded-[2rem] bg-accent sm:translate-x-5 sm:translate-y-5"></div>
                <div class="relative aspect-[4/3] overflow-hidden rounded-[2rem] border-4 border-white bg-primary shadow-2xl">
                    @forelse ($slide as $url)
                        <img src="{{ $url }}" alt="Suasana {{ config('school.name') }}" class="absolute inset-0 size-full object-cover transition-opacity duration-1000" :class="i === {{ $loop->index }} ? 'opacity-100' : 'opacity-0'" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                    @empty
                        <div class="bg-buku grid size-full place-items-center text-[9rem] text-accent"><i class="bi bi-mortarboard-fill"></i></div>
                    @endforelse
                    @if ($slide->count() > 1)
                        <div class="absolute inset-x-0 bottom-3 flex justify-center gap-2">
                            @foreach ($slide as $url)
                                <button type="button" @click="i = {{ $loop->index }}; clearInterval(t)" class="h-2.5 cursor-pointer rounded-full border-0 p-0 shadow transition-all" :class="i === {{ $loop->index }} ? 'w-8 bg-accent' : 'w-2.5 bg-white/80'" aria-label="Slide {{ $loop->iteration }}"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if (config('school.akreditasi'))
                    <div class="absolute -bottom-5 -left-2 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-2xl sm:-left-6">
                        <span class="grid size-11 place-items-center rounded-xl bg-primary text-xl text-accent"><i class="bi bi-award-fill"></i></span>
                        <span class="leading-tight"><span class="block text-xs text-slate-500">Akreditasi</span><span class="text-night font-display text-xl font-extrabold">{{ config('school.akreditasi') }}</span></span>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ======================================================= AKSES CEPAT --}}
    @php
        $akses = array_slice(array_values(array_filter([
            ['Portal Sekolah', 'Siswa, guru, orang tua', 'box-arrow-in-right', auth()->check() ? auth()->user()->dashboardUrl() : route('login'), true],
            ['Aplikasi', 'Semua layanan digital', 'grid-fill', route('aplikasi'), true],
            ['PPDB Online', 'Daftar peserta didik baru', 'pencil-square', route('ppdb'), $ppdbAktif],
            ['Pengumuman', 'Info resmi sekolah', 'megaphone-fill', route('pengumuman'), $konten],
            ['Agenda', 'Jadwal kegiatan', 'calendar-event-fill', route('agenda'), $konten],
            ['Unduhan', 'Berkas dan formulir', 'download', route('unduhan'), \App\Support\AksesSekolah::modul('unduhan')],
            ['Akademik', 'Program dan pelajaran', 'journal-bookmark-fill', route('akademik'), true],
            ['Kontak', 'Hubungi sekolah', 'chat-dots-fill', route('kontak'), true],
        ], fn ($a) => $a[4])), 0, 6);
    @endphp
    <nav class="relative z-10 -mt-20 px-4 sm:px-6 lg:px-8" aria-label="Akses cepat">
        <div class="mx-auto flex max-w-7xl flex-wrap justify-center gap-3 sm:gap-4">
            @foreach ($akses as [$label, $ket, $ikon, $url])
                <a href="{{ $url }}" class="group flex w-[calc(50%-0.375rem)] flex-col items-center rounded-2xl border-b-4 border-accent bg-white px-3 py-5 text-center no-underline shadow-xl shadow-slate-900/15 transition duration-200 hover:-translate-y-1.5 hover:bg-accent sm:w-48 lg:w-auto lg:flex-1">
                    <span class="grid size-14 place-items-center rounded-2xl bg-primary text-2xl text-accent transition group-hover:scale-110"><i class="bi bi-{{ $ikon }}"></i></span>
                    <span class="text-night mt-3 font-display text-sm font-extrabold sm:text-base">{{ $label }}</span>
                    <span class="mt-0.5 text-xs text-slate-500 group-hover:text-slate-800">{{ $ket }}</span>
                </a>
            @endforeach
        </div>
    </nav>

    {{-- ======================================================= PENGANTAR + STATISTIK --}}
    <section class="px-4 py-20 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <x-public.judul-portal :eyebrow="config('school.tagline')" :title="config('school.short_name').', Tempat Tumbuh Generasi Hebat'" />
            <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ([
                    ['Siswa Aktif', $stat['siswa'], 'mortarboard-fill'],
                    ['Guru & Tenaga Pendidik', $stat['guru'], 'person-workspace'],
                    ['Prestasi', $stat['prestasi'], 'trophy-fill'],
                    ['Alumni', $stat['alumni'], 'people-fill'],
                ] as [$label, $nilai, $ikon])
                    @php $emas = $loop->even; @endphp
                    <div data-animate="zoomIn" data-delay="{{ $loop->index * 120 }}">
                        <div @class(['relative h-full overflow-hidden rounded-3xl px-4 py-8 text-center shadow-lift', 'bg-primary text-white' => ! $emas, 'bg-accent text-slate-900' => $emas])>
                            <i class="bi bi-{{ $ikon }} pointer-events-none absolute -right-3 -bottom-4 text-8xl opacity-10"></i>
                            <i @class(['bi bi-'.$ikon.' text-3xl', 'text-accent' => ! $emas])></i>
                            <dd class="mt-2 font-display text-4xl font-extrabold sm:text-5xl" @if ($nilai) data-count="{{ $nilai }}" @endif>{{ $nilai ? number_format($nilai, 0, ',', '.') : '-' }}</dd>
                            <dt class="mt-1 text-sm font-semibold opacity-85">{{ $label }}</dt>
                        </div>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ======================================================= PROGRAM UNGGULAN --}}
    @if ($program->isNotEmpty())
        <section class="bg-white py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-public.judul-portal eyebrow="Program" title="Program Unggulan" subtitle="Program yang dirancang agar setiap siswa menemukan dan mengembangkan potensinya." />
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($program as $p)
                        <article data-animate="fadeInUp" data-delay="{{ $loop->index * 120 }}">
                            <div class="group bg-cream relative h-full overflow-hidden rounded-3xl border-2 border-slate-900/5 p-6 transition duration-300 hover:-translate-y-2 hover:border-accent hover:shadow-lift">
                                <span class="pointer-events-none absolute top-3 right-5 font-display text-5xl font-extrabold text-primary/10">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="grid size-16 place-items-center rounded-2xl bg-primary text-3xl text-accent shadow-lg transition group-hover:-rotate-6 group-hover:bg-accent group-hover:text-slate-900"><i class="bi bi-{{ $p->ikon }}"></i></span>
                                <h3 class="text-night mt-5 font-display text-lg font-extrabold">{{ $p->judul }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $p->deskripsi }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-10 text-center"><a href="{{ route('akademik') }}" class="btn btn-primary btn-lg rounded-full">Lihat Semua <i class="bi bi-arrow-right"></i></a></div>
            </div>
        </section>
    @endif

    {{-- ======================================================= SELAYANG PANDANG --}}
    <section class="bg-night relative isolate overflow-hidden py-20 text-white">
        <div class="bg-buku pointer-events-none absolute inset-0 -z-10"></div>
        <div class="mx-auto grid max-w-7xl items-center gap-14 px-4 sm:px-6 lg:grid-cols-5 lg:px-8">
            <div data-animate="fadeInLeft" class="lg:col-span-2">
                <div class="relative mx-auto max-w-sm">
                    <div class="absolute inset-0 -translate-x-3 translate-y-4 rounded-3xl bg-accent"></div>
                    <div class="relative aspect-[4/5] overflow-hidden rounded-3xl border-4 border-white bg-white shadow-2xl">
                        @if (config('school.kepsek_foto'))
                            <img src="{{ asset(config('school.kepsek_foto')) }}" alt="{{ config('school.kepsek_nama') }}" class="size-full object-cover" loading="lazy">
                        @else
                            <div class="grid size-full place-items-center text-primary/25"><i class="bi bi-person-fill text-[9rem]"></i></div>
                        @endif
                    </div>
                </div>
            </div>
            <div data-animate="fadeInRight" class="lg:col-span-3">
                <p class="inline-block rounded-full bg-accent px-4 py-1.5 text-xs font-extrabold tracking-widest text-slate-900 uppercase">Selayang Pandang</p>
                <h2 class="mt-4 font-display text-3xl font-extrabold sm:text-4xl">Sambutan Kepala Sekolah</h2>
                <i class="bi bi-quote mt-4 block text-6xl leading-none text-accent"></i>
                <blockquote class="text-lg leading-relaxed text-white/90 sm:text-xl">{{ config('school.kepsek_sambutan') }}</blockquote>
                <p class="mt-6 font-display text-lg font-extrabold text-accent">{{ config('school.kepsek_nama') ?: 'Kepala Sekolah' }}</p>
                <p class="text-sm text-white/65">{{ config('school.kepsek_jabatan') }}, {{ config('school.name') }}</p>
                <dl class="mt-8 flex flex-wrap gap-3">
                    @foreach (array_filter(['Akreditasi' => config('school.akreditasi'), 'Berdiri sejak' => config('school.tahun_berdiri'), 'NPSN' => config('school.npsn')]) as $label => $nilai)
                        <div class="rounded-2xl bg-white/10 px-5 py-3 ring-1 ring-white/15"><dd class="font-display text-2xl font-extrabold text-accent">{{ $nilai }}</dd><dt class="text-xs text-white/70">{{ $label }}</dt></div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    {{-- ======================================================= BERITA --}}
    @if ($konten)
        <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
            <x-public.judul-portal eyebrow="Berita" title="Berita Terbaru" subtitle="Kabar kegiatan dan prestasi terkini dari sekolah." />
            @if ($berita->isEmpty())
                <p class="card p-10 text-center text-slate-500">Belum ada berita.</p>
            @else
                <div class="grid gap-6 md:grid-cols-3">
                    @foreach ($berita as $b)
                        <div data-animate="fadeInUp" data-delay="{{ $loop->index * 150 }}" class="[&>article]:h-full">@include('public._kartu-berita', ['b' => $b])</div>
                    @endforeach
                </div>
            @endif
            <div class="mt-8 text-center"><a href="{{ route('berita') }}" class="btn btn-primary btn-lg rounded-full">Lihat Semua Berita <i class="bi bi-arrow-right"></i></a></div>

            @if ($pengumuman->isNotEmpty())
                <div data-animate="fadeInUp" class="mt-14 overflow-hidden rounded-3xl bg-white shadow-lift">
                    <div class="flex items-center justify-between bg-primary px-5 py-4 text-white"><h3 class="font-display font-bold"><i class="bi bi-megaphone-fill text-accent"></i> Pengumuman</h3><a href="{{ route('pengumuman') }}" class="text-sm font-semibold text-white no-underline hover:text-accent">Lihat semua</a></div>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($pengumuman as $p)
                            <li class="flex items-baseline justify-between gap-4 px-5 py-3 text-sm"><a href="{{ route('pengumuman') }}" class="font-semibold text-ink no-underline hover:text-primary">{{ $p->pengumuman_judul }}</a><span class="shrink-0 text-xs text-slate-400">{{ ($p->created_at ?? $p->pengumuman_tanggal)?->translatedFormat('d M Y') }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif

    {{-- ======================================================= GALERI --}}
    @if ($konten && $galeri->isNotEmpty())
        <section class="bg-white py-20" x-data="{ foto: null }" @keydown.escape.window="foto = null">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-public.judul-portal eyebrow="Galeri" title="Momen Kegiatan Kami" />
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                    @foreach ($galeri->take(8) as $g)
                        <button type="button" data-animate="zoomIn" data-delay="{{ $loop->index * 80 }}" @click="foto = @js(asset('storage/gallery/'.$g->foto))" class="group relative cursor-zoom-in overflow-hidden rounded-2xl border-0 bg-slate-100 p-0">
                            <img src="{{ asset('storage/gallery/'.$g->foto) }}" alt="Foto kegiatan sekolah" loading="lazy" class="aspect-square size-full object-cover transition duration-500 group-hover:scale-105">
                            <span class="absolute inset-0 bg-primary/0 transition group-hover:bg-primary/30"></span>
                        </button>
                    @endforeach
                </div>
                <div class="mt-8 text-center"><a href="{{ route('galeri') }}" class="btn btn-primary btn-lg rounded-full">Galeri Lengkap <i class="bi bi-arrow-right"></i></a></div>
            </div>
            <div x-cloak x-show="foto" x-transition.opacity class="fixed inset-0 z-50 grid place-items-center bg-slate-900/85 p-4" @click="foto = null" role="dialog" aria-modal="true" aria-label="Pratinjau foto">
                <img :src="foto" alt="" class="max-h-[88vh] max-w-full rounded-lg shadow-lift" @click.stop>
                <button type="button" class="absolute top-4 right-4 grid size-10 place-items-center rounded-full border-0 bg-white/15 text-xl text-white hover:bg-white/25" @click="foto = null" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
            </div>
        </section>
    @endif

    {{-- ======================================================= TESTIMONI --}}
    @if ($testimoni->isNotEmpty())
        <section class="bg-primary py-20">
          <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-public.judul-portal eyebrow="Testimoni" title="Kata Mereka tentang Kami" gelap />
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($testimoni as $t)
                    <figure data-animate="fadeInUp" data-delay="{{ $loop->index * 120 }}" class="flex flex-col rounded-3xl border-t-4 border-accent bg-white p-6 shadow-2xl">
                        <i class="bi bi-quote text-4xl leading-none text-accent"></i>
                        <blockquote class="mt-1 flex-1 text-slate-700">{{ $t->isi }}</blockquote>
                        <figcaption class="mt-5 flex items-center gap-3 border-t border-slate-100 pt-4">
                            @if ($t->foto_url)
                                <img src="{{ $t->foto_url }}" alt="{{ $t->nama }}" loading="lazy" class="size-11 rounded-full object-cover">
                            @else
                                <span class="grid size-11 place-items-center rounded-full bg-primary font-display font-bold text-white">{{ mb_strtoupper(mb_substr($t->nama, 0, 1)) }}</span>
                            @endif
                            <span><span class="block font-display font-bold">{{ $t->nama }}</span><span class="text-xs text-slate-500">{{ $t->peran }}</span></span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
          </div>
        </section>
    @endif

    {{-- ======================================================= AJAKAN BERGABUNG --}}
    <section class="px-4 py-16 sm:px-6 lg:px-8">
        <div data-animate="zoomIn" class="relative mx-auto max-w-7xl overflow-hidden rounded-[2rem] bg-accent px-6 py-14 text-center text-slate-900 shadow-lift">
            <i class="bi bi-mortarboard-fill pointer-events-none absolute -bottom-8 -left-4 -rotate-12 text-[10rem] text-slate-900/10"></i>
            <i class="bi bi-book-half pointer-events-none absolute -top-6 -right-2 rotate-12 text-[9rem] text-slate-900/10"></i>
            <div class="relative">
                <h2 class="text-night font-display text-3xl font-extrabold sm:text-5xl">Raih Mimpimu Bersama Kami</h2>
                <p class="mt-3 font-medium text-slate-800">Bergabunglah dan tumbuh bersama {{ config('school.name') }}.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    @if ($ppdbAktif)<a href="{{ route('ppdb') }}" class="btn btn-primary btn-lg rounded-full shadow-lg"><i class="bi bi-pencil-square"></i> Daftar Sekarang</a>@endif
                    @if ($wa)
                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-lg rounded-full bg-white text-slate-900 shadow-lg hover:bg-slate-900 hover:text-white"><i class="bi bi-whatsapp"></i> Hubungi via WhatsApp</a>
                    @else
                        <a href="{{ route('kontak') }}" class="btn btn-lg rounded-full bg-white text-slate-900 shadow-lg hover:bg-slate-900 hover:text-white"><i class="bi bi-envelope"></i> Hubungi Kami</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ======================================================= KONTAK --}}
    <section class="px-4 pb-16 sm:px-6 lg:px-8">
        <div class="mx-auto grid max-w-7xl gap-4 md:grid-cols-3">
            @foreach ([
                ['geo-alt-fill', 'Alamat', config('school.alamat')],
                ['envelope-fill', 'Email', config('school.email')],
                ['telephone-fill', 'Telepon', config('school.telepon')],
            ] as [$ikon, $label, $nilai])
                <div data-animate="fadeInUp" data-delay="{{ $loop->index * 120 }}" class="flex items-start gap-4 rounded-2xl bg-white p-5 shadow-soft">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-primary text-xl text-accent"><i class="bi bi-{{ $ikon }}"></i></span>
                    <span class="min-w-0"><span class="text-night block font-display font-extrabold">{{ $label }}</span><span class="text-sm break-words text-slate-600">{{ $nilai ?: '-' }}</span></span>
                </div>
            @endforeach
        </div>
    </section>
@endsection
