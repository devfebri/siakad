{{-- Beranda tema "sekolah": susunan portal sekolah negeri (statistik, berita, visi misi, video, program, agenda, aplikasi). --}}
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
        $chat = \App\Support\AksesSekolah::modul('konsultasi_online');

        // ID video YouTube dari berbagai bentuk tautan (watch?v=, youtu.be/, embed/, shorts/).
        preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{11})~', (string) config('school.video_profil'), $cocok);
        $videoId = $cocok[1] ?? null;

        $visiMisiIsi = $visiMisi && filled(strip_tags((string) $visiMisi->deskripsi)) ? $visiMisi : null;

        $aplikasi = array_values(array_filter([
            ['Portal SIAKAD', 'Masuk untuk guru, siswa, orang tua, dan staf.', 'grid-1x2-fill', auth()->check() ? auth()->user()->dashboardUrl() : route('login'), true],
            $ppdbAktif ? ['PPDB Online', 'Pendaftaran peserta didik baru secara daring.', 'person-plus-fill', route('ppdb'), true] : null,
            $ppdbAktif ? ['Cek Status PPDB', 'Pantau hasil seleksi pendaftaran.', 'search', route('ppdb.cek'), true] : null,
            \App\Support\Integrasi::alamatElearning() ? ['E-Learning', 'Materi, tugas, dan ujian daring.', 'laptop', route('elearning.buka'), true] : null,
            $konten ? ['Agenda Sekolah', 'Kalender kegiatan dan ujian.', 'calendar3', route('agenda'), true] : null,
            \App\Support\AksesSekolah::modul('unduhan') ? ['Unduhan', 'Formulir, kisi-kisi, dan dokumen.', 'cloud-arrow-down-fill', route('unduhan'), true] : null,
            $chat ? ['Konsultasi Online', 'Tanya langsung ke petugas sekolah.', 'chat-dots-fill', null, false] : null,
        ]));

        $statistik = [
            ['Guru & Tendik', $stat['guru'], 'person-workspace'],
            ['Peserta Didik', $stat['siswa'], 'mortarboard-fill'],
            ['Rombongan Belajar', $stat['rombel'], 'door-open-fill'],
            $stat['prestasi'] ? ['Prestasi', $stat['prestasi'], 'trophy-fill'] : ['Program & Ekskul', $stat['program'], 'stars'],
        ];
    @endphp

    {{-- ======================================================= HERO --}}
    <section class="relative isolate overflow-hidden bg-primary-deep text-white" x-data="{ i: 0, n: {{ max($slide->count(), 1) }}, t: null }" x-init="if (n > 1) t = setInterval(() => i = (i + 1) % n, 6000)">
        <div class="absolute inset-0 -z-10">
            @forelse ($slide as $url)
                <img src="{{ $url }}" alt="" class="absolute inset-0 size-full object-cover transition-opacity duration-1000" :class="i === {{ $loop->index }} ? 'opacity-100' : 'opacity-0'" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif decoding="async">
            @empty
                <div class="absolute inset-0 bg-gradient-to-br from-primary via-primary-dark to-primary-deep"></div>
            @endforelse
            <div class="absolute inset-0 bg-gradient-to-r from-primary-deep via-primary-deep/80 to-primary-deep/30"></div>
            <div class="bg-grid absolute inset-0 opacity-40"></div>
            <div class="absolute -right-32 -bottom-40 size-[28rem] rounded-full bg-accent/20 blur-3xl"></div>
        </div>

        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 pt-16 pb-28 sm:px-6 lg:grid-cols-12 lg:px-8 lg:pt-24 lg:pb-36">
            <div class="lg:col-span-7">
                @if ($ppdb['state'] === 'buka' && $ppdbAktif)
                    <a href="{{ route('ppdb') }}" class="mb-6 inline-flex items-center gap-2 rounded-full bg-white/10 py-1.5 pr-4 pl-1.5 text-sm font-semibold text-white no-underline ring-1 ring-white/25 backdrop-blur transition hover:bg-white/20">
                        <span class="rounded-full bg-accent px-2.5 py-0.5 text-xs font-bold text-ink">PPDB</span> Pendaftaran {{ $ppdb['tahun_ajaran'] }} dibuka <i class="bi bi-arrow-right"></i>
                    </a>
                @endif
                <p class="animate__animated animate__fadeInDown mb-3 inline-flex items-center gap-2 text-sm font-bold tracking-widest text-accent uppercase"><span class="h-0.5 w-8 rounded-full bg-accent"></span>Selamat Datang di</p>
                <h1 style="--animate-delay:150ms" class="animate__animated animate__fadeInUp animate__delay-custom font-display text-4xl leading-[1.08] font-extrabold text-balance sm:text-5xl lg:text-6xl">{{ config('school.name') }}</h1>
                <p style="--animate-delay:300ms" class="animate__animated animate__fadeInUp animate__delay-custom mt-5 max-w-2xl text-lg leading-relaxed text-white/85">{{ config('school.hero_judul') }}</p>
                <div style="--animate-delay:450ms" class="animate__animated animate__fadeInUp animate__delay-custom mt-8 flex flex-wrap gap-3">
                    @if ($ppdbAktif)<a href="{{ route('ppdb') }}" class="btn btn-accent btn-lg"><i class="bi bi-pencil-square"></i> Daftar PPDB</a>@endif
                    <a href="{{ route('profil') }}" class="btn btn-lg border border-white/30 bg-white/10 text-white backdrop-blur hover:bg-white/20"><i class="bi bi-building"></i> Profil Sekolah</a>
                </div>
            </div>

            {{-- akses cepat --}}
            <div class="lg:col-span-5" data-animate="fadeInRight">
                <div class="rounded-3xl border border-white/15 bg-white/10 p-5 backdrop-blur-md sm:p-6">
                    <p class="mb-4 flex items-center gap-2 text-sm font-bold tracking-wide text-white/90 uppercase"><i class="bi bi-lightning-charge-fill text-accent"></i> Akses Cepat</p>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach (array_slice($aplikasi, 0, 4) as [$nama, $ket, $ikon, $url, $tautan])
                            @if ($tautan)
                                <a href="{{ $url }}" class="group flex flex-col gap-3 rounded-2xl bg-white p-4 text-ink no-underline shadow-soft transition hover:-translate-y-0.5 hover:shadow-lift">
                                    <span class="grid size-10 place-items-center rounded-xl bg-primary-soft text-lg text-primary transition group-hover:bg-primary group-hover:text-accent"><i class="bi bi-{{ $ikon }}"></i></span>
                                    <span class="text-sm leading-tight font-bold">{{ $nama }}</span>
                                </a>
                            @else
                                <button type="button" data-chat-open class="group flex cursor-pointer flex-col gap-3 rounded-2xl border-0 bg-white p-4 text-left text-ink shadow-soft transition hover:-translate-y-0.5 hover:shadow-lift">
                                    <span class="grid size-10 place-items-center rounded-xl bg-primary-soft text-lg text-primary transition group-hover:bg-primary group-hover:text-accent"><i class="bi bi-{{ $ikon }}"></i></span>
                                    <span class="text-sm leading-tight font-bold">{{ $nama }}</span>
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        @if ($slide->count() > 1)
            <div class="absolute inset-x-0 bottom-24 flex justify-center gap-2 lg:bottom-28">
                @foreach ($slide as $url)
                    <button type="button" @click="i = {{ $loop->index }}; clearInterval(t)" class="h-2 cursor-pointer rounded-full border-0 p-0 transition-all" :class="i === {{ $loop->index }} ? 'w-8 bg-accent' : 'w-2 bg-white/50'" aria-label="Slide {{ $loop->iteration }}"></button>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ======================================================= STATISTIK (melayang di atas hero) --}}
    <section class="relative z-10 mx-auto -mt-16 max-w-6xl px-4 sm:px-6 lg:px-8">
        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-3xl bg-slate-200/70 shadow-lift ring-1 ring-slate-200/70 lg:grid-cols-4">
            @foreach ($statistik as [$label, $nilai, $ikon])
                <div class="flex items-center gap-4 bg-white px-5 py-6 sm:px-6">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-primary-soft text-2xl text-primary"><i class="bi bi-{{ $ikon }}"></i></span>
                    <div class="min-w-0">
                        <dd class="font-display text-2xl font-extrabold text-ink sm:text-3xl" data-count="{{ (int) $nilai }}">{{ number_format((int) $nilai, 0, ',', '.') }}</dd>
                        <dt class="truncate text-xs font-medium text-slate-500 sm:text-sm">{{ $label }}</dt>
                    </div>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- ======================================================= BERITA & INFORMASI --}}
    @if ($konten)
        <section class="mx-auto max-w-7xl px-4 pt-20 pb-16 sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div><p class="inline-flex items-center gap-2 text-xs font-bold tracking-widest text-accent-dark uppercase"><span class="h-0.5 w-6 rounded-full bg-accent"></span>Berita & Informasi</p><h2 class="mt-2 font-display text-3xl font-extrabold text-ink sm:text-4xl">Kabar Terbaru dari Sekolah</h2></div>
                <a href="{{ route('berita') }}" class="btn btn-outline">Lihat Semua <i class="bi bi-arrow-right"></i></a>
            </div>
            @if ($berita->isEmpty())
                <p class="card p-10 text-center text-slate-500">Belum ada berita.</p>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($berita as $b)
                        <div data-animate="fadeInUp" data-delay="{{ ($loop->index % 3) * 100 }}" class="[&>article]:h-full">@include('public._kartu-berita', ['b' => $b])</div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    {{-- ======================================================= SAMBUTAN KEPALA SEKOLAH --}}
    @if (config('school.kepsek_nama') || config('school.kepsek_foto'))
        <section class="bg-white py-16">
            <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 sm:px-6 md:grid-cols-[auto_1fr] lg:px-8">
                <div data-animate="fadeInLeft" class="relative mx-auto w-56 sm:w-64">
                    <div class="absolute -inset-3 -z-0 rotate-3 rounded-[2rem] bg-accent/25"></div>
                    <div class="relative aspect-[4/5] overflow-hidden rounded-[2rem] bg-primary-soft shadow-lift">
                        @if (config('school.kepsek_foto'))
                            <img src="{{ asset(config('school.kepsek_foto')) }}" alt="{{ config('school.kepsek_nama') }}" class="size-full object-cover" loading="lazy">
                        @else
                            <div class="grid size-full place-items-center text-primary/25"><i class="bi bi-person-fill text-[8rem]"></i></div>
                        @endif
                    </div>
                </div>
                <div data-animate="fadeInRight">
                    <p class="inline-flex items-center gap-2 text-xs font-bold tracking-widest text-accent-dark uppercase"><span class="h-0.5 w-6 rounded-full bg-accent"></span>Sambutan</p>
                    <h2 class="mt-2 font-display text-3xl font-extrabold text-ink">Kepala Sekolah</h2>
                    <blockquote class="relative mt-5 text-lg leading-relaxed text-slate-700"><i class="bi bi-quote absolute -top-3 -left-2 text-5xl text-accent/40"></i><span class="relative">{{ config('school.kepsek_sambutan') }}</span></blockquote>
                    <p class="mt-5 font-display text-lg font-bold text-primary">{{ config('school.kepsek_nama') ?: 'Kepala Sekolah' }}</p>
                    <p class="text-sm text-slate-500">{{ config('school.kepsek_jabatan') }}</p>
                </div>
            </div>
        </section>
    @endif

    {{-- ======================================================= VISI & MISI --}}
    @if ($visiMisiIsi)
        <section class="relative isolate overflow-hidden bg-primary py-20 text-white">
            <div class="bg-grid absolute inset-0 -z-10 opacity-50"></div>
            <div class="absolute -top-24 -left-24 -z-10 size-96 rounded-full bg-accent/20 blur-3xl"></div>
            <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-5 lg:px-8">
                <div data-animate="fadeInLeft" class="lg:col-span-2">
                    <p class="inline-flex items-center gap-2 text-xs font-bold tracking-widest text-accent uppercase"><span class="h-0.5 w-6 rounded-full bg-accent"></span>Arah Kami</p>
                    <h2 class="mt-2 font-display text-3xl font-extrabold sm:text-4xl">{{ $visiMisiIsi->judul ?: 'Visi & Misi' }}</h2>
                    <p class="mt-4 text-lg leading-relaxed text-white/80">{{ config('school.hero_judul') }}</p>
                    <a href="{{ route('profil') }}#visimisi" class="btn mt-6 border border-white/30 bg-white/10 text-white hover:bg-white/20">Selengkapnya <i class="bi bi-arrow-right"></i></a>
                </div>
                <div data-animate="fadeInUp" class="lg:col-span-3" x-data="{ semua: false }">
                    <div class="relative rounded-3xl bg-white p-6 text-ink shadow-lift sm:p-8">
                        <div class="prose-content overflow-hidden transition-[max-height] duration-300 [&_li]:mb-1.5" :class="semua ? 'max-h-none' : 'max-h-96'">{!! \App\Support\Html::clean($visiMisiIsi->deskripsi) !!}</div>
                        <div x-show="!semua" class="pointer-events-none absolute inset-x-6 bottom-16 h-20 bg-gradient-to-t from-white sm:inset-x-8"></div>
                        <button type="button" @click="semua = !semua" class="btn btn-soft btn-sm mt-4" x-text="semua ? 'Tampilkan lebih sedikit' : 'Baca selengkapnya'"></button>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ======================================================= VIDEO PROFIL --}}
    @if ($videoId)
        <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
            <div class="grid items-center gap-10 lg:grid-cols-2">
                <div data-animate="fadeInLeft">
                    <p class="inline-flex items-center gap-2 text-xs font-bold tracking-widest text-accent-dark uppercase"><span class="h-0.5 w-6 rounded-full bg-accent"></span>Video Profil</p>
                    <h2 class="mt-2 font-display text-3xl font-extrabold text-ink sm:text-4xl">Kenali Lebih Dekat {{ config('school.short_name') }}</h2>
                    <p class="mt-4 leading-relaxed text-slate-600">{{ config('school.hero_deskripsi') }}</p>
                    <ul class="mt-6 flex flex-wrap gap-2">
                        @foreach ([['building-check', 'Fasilitas Modern'], ['tree-fill', 'Lingkungan Kondusif'], ['trophy-fill', 'Prestasi Gemilang']] as [$ikon, $label])
                            <li class="inline-flex items-center gap-2 rounded-full bg-primary-soft px-4 py-2 text-sm font-semibold text-primary"><i class="bi bi-{{ $ikon }} text-accent-dark"></i>{{ $label }}</li>
                        @endforeach
                    </ul>
                </div>
                {{-- Pemutar ringan: iframe YouTube baru dimuat saat diklik, supaya halaman tetap cepat. --}}
                <div data-animate="zoomIn" x-data="{ main: false }" class="relative aspect-video overflow-hidden rounded-3xl bg-slate-900 shadow-lift">
                    <template x-if="main">
                        <iframe class="absolute inset-0 size-full" src="https://www.youtube-nocookie.com/embed/{{ $videoId }}?autoplay=1&rel=0" title="Video profil {{ config('school.name') }}" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </template>
                    <button x-show="!main" type="button" @click="main = true" class="group absolute inset-0 cursor-pointer border-0 bg-transparent p-0" aria-label="Putar video profil">
                        <img src="https://i.ytimg.com/vi/{{ $videoId }}/hqdefault.jpg" alt="" loading="lazy" class="size-full object-cover opacity-90 transition duration-500 group-hover:scale-105">
                        <span class="absolute inset-0 bg-gradient-to-t from-slate-900/60 to-transparent"></span>
                        <span class="absolute top-1/2 left-1/2 grid size-20 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-accent text-4xl text-ink shadow-lift transition group-hover:scale-110"><i class="bi bi-play-fill ml-1"></i></span>
                    </button>
                </div>
            </div>
        </section>
    @endif

    {{-- ======================================================= PROGRAM & EKSTRAKURIKULER --}}
    @if ($program->isNotEmpty())
        <section @class(['py-20', 'bg-white' => $videoId, 'bg-surface' => ! $videoId])>
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-public.section eyebrow="Pengembangan Diri" title="Program & Ekstrakurikuler" subtitle="Wadah bagi setiap siswa untuk menemukan bakat, minat, dan prestasinya." />
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($program as $p)
                        <article data-animate="fadeInUp" data-delay="{{ ($loop->index % 4) * 80 }}" class="group rounded-2xl border border-slate-200 bg-white p-5 transition hover:-translate-y-1 hover:border-primary/30 hover:shadow-lift">
                            <span class="grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-primary to-primary-deep text-xl text-accent transition group-hover:rotate-6"><i class="bi bi-{{ $p->ikon }}"></i></span>
                            <h3 class="mt-4 font-display text-base font-bold text-ink">{{ $p->judul }}</h3>
                            @if ($p->deskripsi)<p class="mt-1.5 line-clamp-3 text-sm leading-relaxed text-slate-600">{{ $p->deskripsi }}</p>@endif
                        </article>
                    @endforeach
                </div>
                <div class="mt-8 text-center"><a href="{{ route('akademik') }}" class="btn btn-outline">Lihat Semua Program <i class="bi bi-arrow-right"></i></a></div>
            </div>
        </section>
    @endif

    {{-- ======================================================= AGENDA + PENGUMUMAN --}}
    @if ($konten && ($agenda->isNotEmpty() || $pengumuman->isNotEmpty()))
        <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-5">
                <div class="lg:col-span-3">
                    <div class="mb-6 flex items-end justify-between gap-4">
                        <div><p class="inline-flex items-center gap-2 text-xs font-bold tracking-widest text-accent-dark uppercase"><span class="h-0.5 w-6 rounded-full bg-accent"></span>Kalender</p><h2 class="mt-1 font-display text-2xl font-extrabold text-ink sm:text-3xl">Agenda Mendatang</h2></div>
                        <a href="{{ route('agenda') }}" class="text-sm font-semibold no-underline">Lihat semua <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <div class="space-y-3">
                        @forelse ($agenda as $a)
                            <article data-animate="fadeInUp" data-delay="{{ $loop->index * 80 }}" class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-primary/30 hover:shadow-soft">
                                <div class="grid w-16 shrink-0 overflow-hidden rounded-xl text-center ring-1 ring-primary/15">
                                    <span class="bg-primary py-0.5 text-[0.7rem] font-bold tracking-wide text-white uppercase">{{ $a->tgl_mulai?->translatedFormat('M') ?? '—' }}</span>
                                    <span class="bg-white py-1.5 font-display text-2xl leading-none font-extrabold text-primary">{{ $a->tgl_mulai?->format('d') ?? '•' }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-display text-base leading-snug font-bold text-ink">{{ $a->agenda_nama }}</h3>
                                    <p class="mt-1 flex flex-wrap gap-x-4 gap-y-0.5 text-xs text-slate-500">
                                        @if (filled($a->agenda_selesai) && $a->agenda_selesai !== $a->agenda_mulai)<span><i class="bi bi-calendar-range"></i> s.d. {{ $a->agenda_selesai }}</span>@endif
                                        @if (filled($a->agenda_waktu))<span><i class="bi bi-clock"></i> {{ $a->agenda_waktu }}</span>@endif
                                        @if (filled($a->agenda_tempat))<span><i class="bi bi-geo-alt"></i> {{ $a->agenda_tempat }}</span>@endif
                                    </p>
                                </div>
                            </article>
                        @empty
                            <p class="card p-8 text-center text-sm text-slate-500">Belum ada agenda.</p>
                        @endforelse
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <div class="h-full overflow-hidden rounded-3xl border border-slate-200 bg-white">
                        <div class="flex items-center justify-between bg-gradient-to-r from-primary to-primary-dark px-5 py-4 text-white">
                            <h2 class="font-display text-lg font-bold"><i class="bi bi-megaphone-fill text-accent"></i> Pengumuman</h2>
                            <a href="{{ route('pengumuman') }}" class="text-sm font-semibold text-white/90 no-underline hover:text-accent">Semua</a>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            @forelse ($pengumuman as $p)
                                <li>
                                    <a href="{{ route('pengumuman') }}" class="group block px-5 py-4 no-underline transition hover:bg-primary-soft/60">
                                        <span class="text-xs font-medium text-slate-400"><i class="bi bi-calendar3"></i> {{ ($p->pengumuman_tanggal ?? $p->created_at)?->translatedFormat('d M Y') }}</span>
                                        <span class="mt-1 block leading-snug font-semibold text-ink group-hover:text-primary">{{ $p->pengumuman_judul }}</span>
                                    </a>
                                </li>
                            @empty
                                <li class="px-5 py-10 text-center text-sm text-slate-500">Belum ada pengumuman.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ======================================================= APLIKASI SEKOLAH --}}
    <section class="bg-primary-soft py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-public.section eyebrow="Layanan Digital" title="Aplikasi Sekolah" subtitle="Semua layanan sekolah dalam satu tempat, bisa diakses dari HP maupun komputer." />
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($aplikasi as [$nama, $ket, $ikon, $url, $tautan])
                    @php $kelas = 'group flex w-full items-center gap-4 rounded-2xl border border-white bg-white p-5 text-left no-underline shadow-soft transition hover:-translate-y-1 hover:border-primary/20 hover:shadow-lift'; @endphp
                    @if ($tautan)
                        <a href="{{ $url }}" data-animate="fadeInUp" data-delay="{{ ($loop->index % 3) * 80 }}" class="{{ $kelas }}">
                    @else
                        <button type="button" data-chat-open data-animate="fadeInUp" data-delay="{{ ($loop->index % 3) * 80 }}" class="{{ $kelas }} cursor-pointer">
                    @endif
                        <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-primary text-2xl text-accent transition group-hover:scale-105"><i class="bi bi-{{ $ikon }}"></i></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-base font-bold text-ink">{{ $nama }}</span>
                            <span class="mt-0.5 block text-sm text-slate-500">{{ $ket }}</span>
                        </span>
                        <i class="bi bi-arrow-up-right text-slate-300 transition group-hover:text-primary"></i>
                    @if ($tautan)</a>@else</button>@endif
                @endforeach
            </div>
        </div>
    </section>

    {{-- ======================================================= GALERI --}}
    @if ($konten && $galeri->isNotEmpty())
        <section class="bg-white py-20" x-data="{ foto: null }" @keydown.escape.window="foto = null">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <div><p class="inline-flex items-center gap-2 text-xs font-bold tracking-widest text-accent-dark uppercase"><span class="h-0.5 w-6 rounded-full bg-accent"></span>Galeri</p><h2 class="mt-2 font-display text-3xl font-extrabold text-ink sm:text-4xl">Momen Kegiatan Kami</h2></div>
                    <a href="{{ route('galeri') }}" class="btn btn-outline">Galeri Lengkap <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="grid auto-rows-[9rem] grid-cols-2 gap-3 sm:auto-rows-[11rem] md:grid-cols-4">
                    @foreach ($galeri->take(8) as $g)
                        <button type="button" @click="foto = @js(asset('storage/gallery/'.$g->foto))" @class(['group relative cursor-zoom-in overflow-hidden rounded-2xl border-0 bg-slate-100 p-0', 'col-span-2 row-span-2' => $loop->first])>
                            <img src="{{ asset('storage/gallery/'.$g->foto) }}" alt="Foto kegiatan sekolah" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105">
                            <span class="absolute inset-0 grid place-items-center bg-primary-deep/0 text-2xl text-white opacity-0 transition group-hover:bg-primary-deep/40 group-hover:opacity-100"><i class="bi bi-arrows-fullscreen"></i></span>
                        </button>
                    @endforeach
                </div>
            </div>
            <div x-cloak x-show="foto" x-transition.opacity class="fixed inset-0 z-50 grid place-items-center bg-slate-900/90 p-4" @click="foto = null" role="dialog" aria-modal="true" aria-label="Pratinjau foto">
                <img :src="foto" alt="" class="max-h-[88vh] max-w-full rounded-xl shadow-lift" @click.stop>
                <button type="button" class="absolute top-4 right-4 grid size-11 cursor-pointer place-items-center rounded-full border-0 bg-white/15 text-xl text-white hover:bg-white/25" @click="foto = null" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
            </div>
        </section>
    @endif

    {{-- ======================================================= TESTIMONI --}}
    @if ($testimoni->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
            <x-public.section eyebrow="Testimoni" title="Kata Mereka tentang Kami" />
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($testimoni as $t)
                    <figure data-animate="fadeInUp" data-delay="{{ ($loop->index % 3) * 100 }}" class="flex flex-col rounded-3xl border border-slate-200 bg-white p-6">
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
        </section>
    @endif

    {{-- ======================================================= AJAKAN --}}
    <section class="px-4 pb-20 sm:px-6 lg:px-8">
        <div data-animate="zoomIn" class="relative isolate mx-auto max-w-6xl overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary to-primary-deep px-6 py-14 text-center text-white sm:px-12">
            <div class="bg-grid absolute inset-0 -z-10 opacity-50"></div>
            <div class="absolute -right-20 -bottom-24 -z-10 size-80 rounded-full bg-accent/25 blur-3xl"></div>
            <h2 class="font-display text-3xl font-extrabold sm:text-4xl">Raih Mimpimu Bersama Kami</h2>
            <p class="mx-auto mt-3 max-w-xl text-white/80">Bergabunglah dan tumbuh bersama {{ config('school.name') }}. Kami siap membantu setiap langkahmu.</p>
            <div class="mt-7 flex flex-wrap justify-center gap-3">
                @if ($ppdbAktif)<a href="{{ route('ppdb') }}" class="btn btn-accent btn-lg"><i class="bi bi-pencil-square"></i> Daftar Sekarang</a>@endif
                @if ($wa)
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-lg border border-white/30 bg-white/10 text-white hover:bg-white/20"><i class="bi bi-whatsapp"></i> Hubungi via WhatsApp</a>
                @else
                    <a href="{{ route('kontak') }}" class="btn btn-lg border border-white/30 bg-white/10 text-white hover:bg-white/20"><i class="bi bi-envelope"></i> Hubungi Kami</a>
                @endif
            </div>
        </div>
    </section>
@endsection
