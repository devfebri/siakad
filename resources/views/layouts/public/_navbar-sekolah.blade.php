{{-- Tema "sekolah": bilah info atas + navbar dengan menu turun (dropdown) + pencarian. --}}
@php
    $konten = \App\Support\AksesSekolah::modul('konten_web');
    $menu = array_values(array_filter([
        ['Beranda', route('beranda'), ['/'], []],
        ['Profil', route('profil'), ['profil*'], [
            ['Tentang Kami', route('profil').'#tentangkami', 'info-circle'],
            ['Visi & Misi', route('profil').'#visimisi', 'bullseye'],
            ['Sejarah', route('profil').'#sejarah', 'clock-history'],
            ['Struktur Organisasi', route('profil').'#struktur', 'diagram-3'],
            ['Guru & Tenaga Kependidikan', route('profil').'#guru', 'person-workspace'],
        ]],
        ['Akademik', route('akademik'), ['akademik*'], [
            ['Program Unggulan', route('akademik'), 'stars'],
            $konten ? ['Pengumuman', route('pengumuman'), 'megaphone'] : null,
            $konten ? ['Agenda Sekolah', route('agenda'), 'calendar-event'] : null,
            \App\Support\AksesSekolah::modul('unduhan') ? ['Unduhan', route('unduhan'), 'download'] : null,
        ]],
        $konten ? ['Berita', route('berita'), ['berita*', 'pengumuman*', 'agenda*'], []] : null,
        $konten ? ['Galeri', route('galeri'), ['galeri*'], []] : null,
        \App\Support\AksesSekolah::modul('ppdb') ? ['PPDB', route('ppdb'), ['ppdb*'], [
            ['Daftar Online', route('ppdb'), 'pencil-square'],
            ['Cek Status Pendaftaran', route('ppdb.cek'), 'search'],
        ]] : null,
        ['Kontak', route('kontak'), ['kontak*'], []],
    ]));
    $menu = array_map(fn ($m) => [$m[0], $m[1], $m[2], array_values(array_filter($m[3]))], $menu);

    $sosmed = array_filter([
        'facebook' => config('school.facebook'),
        'instagram' => config('school.instagram'),
        'youtube' => config('school.youtube'),
        'tiktok' => config('school.tiktok'),
    ]);
@endphp
<header class="sticky top-0 z-40" x-data="{ cari: false, scrolled: false, buka: null }" @scroll.window.passive="scrolled = window.scrollY > 8" @keydown.escape.window="cari = false; buka = null">
    {{-- ---------------------------------------------------------- bilah info --}}
    <div class="hidden bg-primary-deep text-xs text-white/80 md:block">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2 sm:px-6 lg:px-8">
            <div class="flex min-w-0 flex-wrap items-center gap-x-5 gap-y-1">
                @if (config('school.alamat'))<span class="max-w-md truncate"><i class="bi bi-geo-alt-fill mr-1 text-accent"></i>{{ config('school.alamat') }}</span>@endif
                @if (config('school.telepon'))<a href="tel:{{ preg_replace('/[^0-9+]/', '', config('school.telepon')) }}" class="text-white/80 no-underline hover:text-white"><i class="bi bi-telephone-fill mr-1 text-accent"></i>{{ config('school.telepon') }}</a>@endif
                @if (config('school.email'))<a href="mailto:{{ config('school.email') }}" class="text-white/80 no-underline hover:text-white"><i class="bi bi-envelope-fill mr-1 text-accent"></i>{{ config('school.email') }}</a>@endif
            </div>
            <div class="flex shrink-0 items-center gap-4">
                @foreach ($sosmed as $nama => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ucfirst($nama) }}" class="text-white/75 no-underline transition hover:text-accent"><i class="bi bi-{{ $nama }}"></i></a>
                @endforeach
                @if ($sosmed)<span class="h-4 w-px bg-white/20"></span>@endif
                @auth
                    <a href="{{ auth()->user()->dashboardUrl() }}" class="font-semibold text-white no-underline hover:text-accent"><i class="bi bi-speedometer2"></i> Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="font-semibold text-white no-underline hover:text-accent"><i class="bi bi-box-arrow-in-right"></i> Masuk SIAKAD</a>
                @endauth
            </div>
        </div>
    </div>

    {{-- ---------------------------------------------------------- navbar --}}
    <div class="border-b bg-white/95 backdrop-blur transition-shadow" :class="scrolled ? 'border-slate-200 shadow-soft' : 'border-transparent'">
        <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('beranda') }}" class="flex min-w-0 items-center gap-3 no-underline">
                <span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-xl text-3xl text-primary">
                    @if (config('school.logo'))
                        <img src="{{ asset(config('school.logo')) }}" alt="" width="44" height="44" class="size-full object-contain">
                    @else
                        <i class="bi bi-mortarboard-fill"></i>
                    @endif
                </span>
                <span class="min-w-0 leading-tight">
                    <span class="block truncate font-display text-base font-extrabold text-primary sm:text-lg">{{ config('school.name') }}</span>
                    <span class="hidden truncate text-xs text-slate-500 sm:block">{{ config('school.tagline') }}</span>
                </span>
            </a>

            <nav class="ml-auto hidden items-center gap-0.5 lg:flex" aria-label="Navigasi utama">
                @foreach ($menu as $i => [$label, $url, $match, $anak])
                    @php $aktif = request()->is(...$match); @endphp
                    @if ($anak)
                        <div class="relative" @mouseenter="buka = {{ $i }}" @mouseleave="buka = null" @click.outside="if (buka === {{ $i }}) buka = null">
                            <button type="button" @click="buka = {{ $i }}" @keydown.enter.prevent="buka = buka === {{ $i }} ? null : {{ $i }}" :aria-expanded="buka === {{ $i }}"
                                @class(['flex cursor-pointer items-center gap-1 rounded-lg border-0 bg-transparent px-3 py-2 text-sm font-semibold transition', 'text-primary' => $aktif, 'text-slate-700 hover:bg-primary-soft hover:text-primary' => ! $aktif])>
                                {{ $label }} <i class="bi bi-chevron-down text-[0.65rem] transition" :class="buka === {{ $i }} && 'rotate-180'"></i>
                            </button>
                            <div x-cloak x-show="buka === {{ $i }}" x-transition.origin.top.duration.150ms class="absolute top-full left-0 z-50 pt-2">
                                <div class="w-64 rounded-2xl border border-slate-100 bg-white p-2 shadow-lift">
                                    @foreach ($anak as [$l, $u, $ikon])
                                        <a href="{{ $u }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 no-underline transition hover:bg-primary-soft hover:text-primary">
                                            <span class="grid size-8 place-items-center rounded-lg bg-primary-soft text-primary"><i class="bi bi-{{ $ikon }}"></i></span>{{ $l }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ $url }}" @if ($aktif) aria-current="page" @endif
                           @class(['rounded-lg px-3 py-2 text-sm font-semibold no-underline transition', 'bg-primary-soft text-primary' => $aktif, 'text-slate-700 hover:bg-primary-soft hover:text-primary' => ! $aktif])>{{ $label }}</a>
                    @endif
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-1.5 lg:ml-2">
                @if ($konten)
                    <button type="button" @click="cari = true; $nextTick(() => $refs.q.focus())" class="grid size-10 cursor-pointer place-items-center rounded-xl border-0 bg-transparent text-lg text-slate-600 transition hover:bg-primary-soft hover:text-primary" aria-label="Cari"><i class="bi bi-search"></i></button>
                @endif
                @if (\App\Support\AksesSekolah::modul('ppdb'))
                    <a href="{{ route('ppdb') }}" class="btn btn-accent btn-sm hidden sm:inline-flex"><i class="bi bi-pencil-square"></i> Daftar</a>
                @endif
                <button type="button" class="grid size-10 cursor-pointer place-items-center rounded-xl border-0 bg-primary-soft text-xl text-primary lg:hidden" @click="menu = !menu" :aria-expanded="menu" aria-controls="menu-mobile" aria-label="Menu">
                    <i class="bi" :class="menu ? 'bi-x-lg' : 'bi-list'"></i>
                </button>
            </div>
        </div>

        {{-- ---------------------------------------------------------- menu seluler --}}
        <nav id="menu-mobile" x-cloak x-show="menu" x-transition.origin.top class="max-h-[calc(100vh-4.5rem)] overflow-y-auto border-t border-slate-100 bg-white px-4 py-3 lg:hidden" aria-label="Navigasi seluler">
            @foreach ($menu as $i => [$label, $url, $match, $anak])
                @if ($anak)
                    <div x-data="{ o: false }">
                        <button type="button" @click="o = !o" class="flex w-full cursor-pointer items-center justify-between rounded-lg border-0 bg-transparent px-3 py-2.5 text-left text-sm font-semibold text-slate-700">
                            {{ $label }} <i class="bi bi-chevron-down text-xs transition" :class="o && 'rotate-180'"></i>
                        </button>
                        <div x-show="o" x-transition.duration.150ms class="mb-1 ml-3 border-l-2 border-primary-soft pl-2">
                            @foreach ($anak as [$l, $u, $ikon])
                                <a href="{{ $u }}" @click="menu = false" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-600 no-underline"><i class="bi bi-{{ $ikon }} text-primary"></i> {{ $l }}</a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ $url }}" @class(['block rounded-lg px-3 py-2.5 text-sm font-semibold no-underline', 'bg-primary-soft text-primary' => request()->is(...$match), 'text-slate-700' => ! request()->is(...$match)])>{{ $label }}</a>
                @endif
            @endforeach
            @if (\App\Support\AksesSekolah::modul('konsultasi_online'))<button type="button" data-chat-open class="block w-full cursor-pointer rounded-lg border-0 bg-transparent px-3 py-2.5 text-left text-sm font-semibold text-slate-700" @click="menu = false"><i class="bi bi-chat-dots"></i> Konsultasi Online</button>@endif
            <a href="{{ auth()->check() ? auth()->user()->dashboardUrl() : route('login') }}" class="btn btn-primary btn-block mt-2"><i class="bi bi-box-arrow-in-right"></i> {{ auth()->check() ? 'Dashboard' : 'Masuk SIAKAD' }}</a>
        </nav>
    </div>

    {{-- ---------------------------------------------------------- pencarian --}}
    @if ($konten)
        <div x-cloak x-show="cari" x-transition.opacity.duration.150ms class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm" @click.self="cari = false" role="dialog" aria-modal="true" aria-label="Pencarian">
            <form action="{{ route('berita') }}" method="get" class="mx-auto mt-24 w-[calc(100%-2rem)] max-w-2xl rounded-2xl bg-white p-3 shadow-lift">
                <label for="cari-situs" class="sr-only">Cari berita dan informasi</label>
                <div class="flex items-center gap-3 px-2">
                    <i class="bi bi-search text-xl text-slate-400"></i>
                    <input x-ref="q" id="cari-situs" type="search" name="q" placeholder="Cari berita, pengumuman, kegiatan…" class="w-full border-0 bg-transparent py-3 text-base text-ink outline-none placeholder:text-slate-400" autocomplete="off">
                    <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                </div>
                <p class="border-t border-slate-100 px-2 pt-2 text-xs text-slate-400">Tekan <kbd class="rounded bg-slate-100 px-1.5 py-0.5 font-sans">Enter</kbd> untuk mencari · <kbd class="rounded bg-slate-100 px-1.5 py-0.5 font-sans">Esc</kbd> untuk menutup</p>
            </form>
        </div>
    @endif
</header>
