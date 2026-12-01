@props(['label', 'value', 'icon', 'color' => 'primary', 'href' => null, 'hint' => null])
@php
    // [latar kartu, kotak ikon, teks label]
    $tones = [
        'primary' => ['bg-primary text-white', 'bg-white/15 text-accent', 'text-white/85'],
        'accent' => ['bg-accent text-slate-900', 'bg-slate-900/10 text-slate-900', 'text-slate-800'],
        'emerald' => ['bg-emerald-700 text-white', 'bg-white/15 text-white', 'text-white/90'],
        'sky' => ['bg-sky-700 text-white', 'bg-white/15 text-white', 'text-white/90'],
        'rose' => ['bg-rose-700 text-white', 'bg-white/15 text-white', 'text-white/90'],
        'violet' => ['bg-violet-700 text-white', 'bg-white/15 text-white', 'text-white/90'],
    ];
    [$latar, $kotak, $teks] = $tones[$color] ?? $tones['primary'];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['card-lift group relative flex items-center gap-4 overflow-hidden rounded-2xl p-5 no-underline shadow-soft', $latar, 'cursor-pointer' => $href]) }}>
    <i class="bi bi-{{ $icon }} pointer-events-none absolute -right-3 -bottom-5 text-8xl opacity-10"></i>
    <span class="grid size-12 shrink-0 place-items-center rounded-2xl text-2xl {{ $kotak }}">
        <i class="bi bi-{{ $icon }}"></i>
    </span>
    <span class="relative min-w-0">
        <span class="block font-display text-2xl leading-none font-extrabold">{{ is_numeric($value) ? number_format($value, 0, ',', '.') : $value }}</span>
        <span class="mt-1 block truncate text-sm font-semibold {{ $teks }}">{{ $label }}</span>
        @if ($hint)<span class="block text-xs {{ $teks }}">{{ $hint }}</span>@endif
    </span>
</{{ $tag }}>
