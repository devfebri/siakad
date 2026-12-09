@extends('layouts.public')

@section('title', $post->berita_judul)
@section('description', \Illuminate\Support\Str::limit(strip_tags($post->berita_isi), 160))
@section('og_image', $post->gambar_url)

@php $tanggal = $post->created_at ?? $post->berita_tanggal; @endphp

@section('content')
    <x-public.page-title :title="$post->berita_judul" crumb="Berita" />

    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-4 lg:px-8">
        <article class="lg:col-span-3">
            <div class="card overflow-hidden">
                <img src="{{ $post->gambar_url }}" alt="{{ $post->berita_judul }}" class="max-h-[28rem] w-full object-cover" fetchpriority="high">
                <div class="p-6 sm:p-10">
                    <p class="mb-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-500">
                        @if ($post->kategori)<a href="{{ route('berita', ['kategori' => $post->kategori->kategori_nama]) }}" class="badge badge-accent no-underline">{{ $post->kategori->kategori_nama }}</a>@endif
                        <span><i class="bi bi-calendar3"></i> {{ $tanggal?->translatedFormat('d F Y') }}</span>
                        <span><i class="bi bi-person"></i> {{ $post->author }}</span>
                        <span><i class="bi bi-eye"></i> {{ number_format($post->berita_views, 0, ',', '.') }} dibaca</span>
                    </p>
                    <div class="prose-content text-base">{!! \App\Support\Html::clean($post->berita_isi) !!}</div>

                    @php
                        $fotoList = $post->media->where('jenis', 'foto')->values();
                        $videoList = $post->media->where('jenis', 'video')->values();
                    @endphp

                    @if ($videoList->isNotEmpty())
                        <section class="mt-10" aria-label="Video">
                            <h2 class="mb-4 flex items-center gap-2 font-display text-xl font-extrabold"><i class="bi bi-play-circle-fill text-accent"></i> Video</h2>
                            <div class="grid gap-5 {{ $videoList->count() > 1 ? 'sm:grid-cols-2' : '' }}">
                                @foreach ($videoList as $v)
                                    <div class="overflow-hidden rounded-2xl bg-slate-900 shadow-soft">
                                        @if ($v->embed)
                                            <iframe src="{{ $v->embed }}" title="Video {{ $loop->iteration }} — {{ $post->berita_judul }}" loading="lazy" class="aspect-video w-full" allow="accelerometer; autoplay; clipboard-write; encrypted-media; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                        @elseif ($v->file_url)
                                            <video controls preload="metadata" playsinline class="aspect-video w-full bg-black"><source src="{{ $v->file_url }}">Peramban Anda tidak mendukung pemutar video.</video>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if ($fotoList->isNotEmpty())
                        <section class="mt-10" aria-label="Galeri foto"
                                 x-data="{ buka: null, foto: @js($fotoList->map(fn ($f) => $f->file_url)->all()), maju(n) { this.buka = (this.buka + n + this.foto.length) % this.foto.length } }"
                                 @keydown.escape.window="buka = null" @keydown.arrow-right.window="buka !== null && maju(1)" @keydown.arrow-left.window="buka !== null && maju(-1)">
                            <h2 class="mb-4 flex items-center gap-2 font-display text-xl font-extrabold"><i class="bi bi-images text-accent"></i> Galeri Foto <span class="badge badge-muted">{{ $fotoList->count() }}</span></h2>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach ($fotoList as $i => $f)
                                    <button type="button" @click="buka = {{ $i }}" class="group relative overflow-hidden rounded-xl bg-slate-100 {{ $loop->first && $fotoList->count() > 2 ? 'col-span-2 row-span-2' : '' }}" aria-label="Perbesar foto {{ $loop->iteration }}">
                                        <img src="{{ $f->file_url }}" alt="Foto {{ $loop->iteration }} — {{ $post->berita_judul }}" loading="lazy" class="aspect-square size-full object-cover transition duration-500 group-hover:scale-105">
                                        <span class="absolute inset-0 grid place-items-center bg-black/0 text-2xl text-white opacity-0 transition group-hover:bg-black/30 group-hover:opacity-100"><i class="bi bi-zoom-in"></i></span>
                                    </button>
                                @endforeach
                            </div>

                            <div x-cloak x-show="buka !== null" x-transition.opacity class="fixed inset-0 z-[100] grid place-items-center bg-black/90 p-4" role="dialog" aria-modal="true" aria-label="Pratinjau foto" @click.self="buka = null">
                                <button type="button" class="absolute top-4 right-4 grid size-11 place-items-center rounded-full bg-white/10 text-xl text-white hover:bg-white/25" @click="buka = null" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
                                <button type="button" x-show="foto.length > 1" class="absolute left-3 grid size-11 place-items-center rounded-full bg-white/10 text-xl text-white hover:bg-white/25" @click="maju(-1)" aria-label="Foto sebelumnya"><i class="bi bi-chevron-left"></i></button>
                                <img :src="buka !== null ? foto[buka] : ''" alt="" class="max-h-[88vh] max-w-full rounded-lg object-contain">
                                <button type="button" x-show="foto.length > 1" class="absolute right-3 grid size-11 place-items-center rounded-full bg-white/10 text-xl text-white hover:bg-white/25" @click="maju(1)" aria-label="Foto berikutnya"><i class="bi bi-chevron-right"></i></button>
                                <p class="absolute bottom-4 rounded-full bg-white/10 px-3 py-1 text-sm text-white" x-text="(buka + 1) + ' / ' + foto.length"></p>
                            </div>
                        </section>
                    @endif

                    <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6">
                        <span class="text-sm font-semibold text-slate-500">Bagikan:</span>
                        <a href="https://wa.me/?text={{ urlencode($post->berita_judul.' '.url()->current()) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm"><i class="bi bi-facebook"></i> Facebook</a>
                    </div>
                </div>
            </div>

            @if ($terkait->isNotEmpty())
                <h2 class="mt-12 mb-5 font-display text-2xl font-extrabold">Berita Terkait</h2>
                <div class="grid gap-6 sm:grid-cols-3">
                    @foreach ($terkait as $b)@include('public._kartu-berita', ['b' => $b])@endforeach
                </div>
            @endif
        </article>

        <aside class="space-y-6">
            <div class="card p-4">
                <h3 class="mb-3 font-display font-bold">Kategori</h3>
                <ul class="space-y-1">
                    @foreach ($kategori as $k)
                        <li><a href="{{ route('berita', ['kategori' => $k->kategori_nama]) }}" class="flex items-center justify-between rounded-lg px-3 py-2 text-sm text-slate-600 no-underline hover:bg-primary-soft">{{ $k->kategori_nama }} <span class="badge badge-muted">{{ $k->berita_count }}</span></a></li>
                    @endforeach
                </ul>
            </div>
            <div class="card p-4">
                <h3 class="mb-3 font-display font-bold">Terpopuler</h3>
                <ol class="space-y-3">
                    @foreach ($populer as $b)
                        <li class="flex gap-3"><span class="font-display text-xl font-extrabold text-accent">{{ $loop->iteration }}</span><a href="{{ route('berita.show', $b->berita_slug) }}" class="line-clamp-2 text-sm font-semibold text-ink no-underline hover:text-primary">{{ $b->berita_judul }}</a></li>
                    @endforeach
                </ol>
            </div>
        </aside>
    </div>
@endsection
