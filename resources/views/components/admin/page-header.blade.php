@props(['title', 'subtitle' => null, 'back' => null])
<div class="page-hero flex flex-wrap items-center justify-between gap-4">
    <div class="bg-buku pointer-events-none absolute inset-0 -z-10 print:hidden"></div>
    <i class="bi bi-mortarboard-fill pointer-events-none absolute right-6 -bottom-8 -z-10 -rotate-12 text-8xl text-white/10 print:hidden"></i>
    <div class="min-w-0 border-l-4 border-accent pl-4">
        @if ($back)
            <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-1.5 text-sm font-semibold text-accent no-underline hover:text-white print:hidden">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        @endif
        <h1 class="page-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-white/75">{{ $subtitle }}</p>
        @endif
    </div>
    @if (trim((string) $slot) !== '')
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
