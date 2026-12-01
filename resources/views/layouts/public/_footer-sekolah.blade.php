{{-- Tema "sekolah": footer gelap 4 kolom + peta. --}}
@php
    $sosmed = array_filter([
        'facebook' => config('school.facebook'),
        'instagram' => config('school.instagram'),
        'youtube' => config('school.youtube'),
        'tiktok' => config('school.tiktok'),
    ]);
    $wa = config('school.whatsapp') ? 'https://wa.me/'.preg_replace('/\D/', '', config('school.whatsapp')) : null;
    $tautan = array_filter([
        ['Profil Sekolah', route('profil'), null],
        ['Visi & Misi', route('profil').'#visimisi', null],
        ['Akademik', route('akademik'), null],
        ['Berita', route('berita'), 'konten_web'],
        ['Pengumuman', route('pengumuman'), 'konten_web'],
        ['Agenda', route('agenda'), 'konten_web'],
        ['Galeri', route('galeri'), 'konten_web'],
        ['Unduhan', route('unduhan'), 'unduhan'],
        ['PPDB Online', route('ppdb'), 'ppdb'],
    ], fn ($t) => $t[2] === null || \App\Support\AksesSekolah::modul($t[2]));
@endphp
<footer class="relative overflow-hidden bg-slate-950 text-slate-300">
    <div class="pointer-events-none absolute -top-40 -left-40 size-96 rounded-full bg-primary/30 blur-3xl"></div>
    <div class="relative mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-2 lg:grid-cols-12 lg:px-8">
        <div class="lg:col-span-4">
            <a href="{{ route('beranda') }}" class="flex items-center gap-3 text-white no-underline">
                <span class="grid size-12 place-items-center overflow-hidden rounded-xl bg-white text-2xl text-primary">
                    @if (config('school.logo'))<img src="{{ asset(config('school.logo')) }}" alt="" loading="lazy" class="size-full object-contain p-1">@else<i class="bi bi-mortarboard-fill"></i>@endif
                </span>
                <span class="leading-tight"><span class="block font-display text-lg font-extrabold">{{ config('school.name') }}</span><span class="text-xs text-slate-400">{{ config('school.tagline') }}</span></span>
            </a>
            <p class="mt-5 max-w-sm text-sm leading-relaxed text-slate-400">{{ config('school.hero_deskripsi') }}</p>
            @if ($sosmed)
                <div class="mt-5 flex gap-2">
                    @foreach ($sosmed as $nama => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ucfirst($nama) }}" class="grid size-10 place-items-center rounded-xl bg-white/10 text-white no-underline transition hover:-translate-y-0.5 hover:bg-accent hover:text-ink"><i class="bi bi-{{ $nama }}"></i></a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="lg:col-span-2">
            <h3 class="mb-4 text-sm font-bold tracking-wide text-white uppercase">Tautan</h3>
            <ul class="space-y-2.5 text-sm">
                @foreach ($tautan as [$l, $u])
                    <li><a href="{{ $u }}" class="text-slate-400 no-underline transition hover:text-accent">{{ $l }}</a></li>
                @endforeach
            </ul>
        </div>

        <div class="lg:col-span-3">
            <h3 class="mb-4 text-sm font-bold tracking-wide text-white uppercase">Hubungi Kami</h3>
            <ul class="space-y-3.5 text-sm text-slate-400">
                @if (config('school.alamat'))<li class="flex gap-3"><i class="bi bi-geo-alt-fill mt-0.5 text-accent"></i><span>{{ config('school.alamat') }}</span></li>@endif
                @if (config('school.telepon'))<li class="flex gap-3"><i class="bi bi-telephone-fill text-accent"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', config('school.telepon')) }}" class="text-slate-400 no-underline hover:text-accent">{{ config('school.telepon') }}</a></li>@endif
                @if (config('school.email'))<li class="flex gap-3"><i class="bi bi-envelope-fill text-accent"></i><a href="mailto:{{ config('school.email') }}" class="break-all text-slate-400 no-underline hover:text-accent">{{ config('school.email') }}</a></li>@endif
                @if ($wa)<li class="flex gap-3"><i class="bi bi-whatsapp text-accent"></i><a href="{{ $wa }}" target="_blank" rel="noopener" class="text-slate-400 no-underline hover:text-accent">Chat WhatsApp</a></li>@endif
                @if (config('school.jam_layanan'))<li class="flex gap-3"><i class="bi bi-clock-fill text-accent"></i><span>{{ config('school.jam_layanan') }}</span></li>@endif
            </ul>
        </div>

        <div class="lg:col-span-3">
            <h3 class="mb-4 text-sm font-bold tracking-wide text-white uppercase">Lokasi</h3>
            @if (config('school.peta_embed_url'))
                <iframe src="{{ config('school.peta_embed_url') }}" class="h-44 w-full rounded-xl border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta lokasi sekolah" allowfullscreen></iframe>
            @else
                <div class="grid h-44 place-items-center rounded-xl bg-white/5 text-center text-sm text-slate-500"><span><i class="bi bi-map mb-1 block text-2xl"></i>Peta belum diatur</span></div>
            @endif
        </div>
    </div>
    <div class="relative border-t border-white/10">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-slate-500 sm:flex-row sm:px-6 lg:px-8">
            <span>&copy; {{ date('Y') }} {{ config('school.name') }}. Hak cipta dilindungi.</span>
            <a href="#konten" class="text-slate-500 no-underline hover:text-accent"><i class="bi bi-arrow-up-circle"></i> Kembali ke atas</a>
        </div>
    </div>
</footer>
