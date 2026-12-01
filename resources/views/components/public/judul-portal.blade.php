{{-- Judul bagian untuk tema portal. "gelap" dipakai di atas latar warna sekolah. --}}
@props(['eyebrow', 'title', 'subtitle' => null, 'gelap' => false])
<div data-animate="fadeInUp" class="mx-auto mb-12 max-w-2xl text-center">
    <p class="mb-3 inline-flex items-center gap-2 rounded-full bg-accent px-4 py-1.5 text-xs font-extrabold tracking-widest text-slate-900 uppercase"><i class="bi bi-mortarboard-fill"></i>{{ $eyebrow }}</p>
    <h2 @class(['font-display text-3xl font-extrabold sm:text-4xl', 'text-white' => $gelap, 'text-night' => ! $gelap])>{{ $title }}</h2>
    @if ($subtitle)<p @class(['mt-3', 'text-white/75' => $gelap, 'text-slate-600' => ! $gelap])>{{ $subtitle }}</p>@endif
</div>
