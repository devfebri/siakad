@extends('layouts.public')

@section('title', 'Aplikasi Sekolah')
@section('description', 'Layanan digital '.config('school.name').' dalam satu tempat.')

@section('content')
    <x-public.page-title title="Aplikasi Sekolah" subtitle="Akses semua layanan digital {{ config('school.name') }} dalam satu tempat." crumb="Aplikasi" />

    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($aplikasi as $a)
                @php
                    $emas = $loop->even;
                    $kelas = 'group flex h-full w-full cursor-pointer flex-col items-center rounded-3xl border-0 border-b-4 border-solid border-accent bg-white px-5 py-8 text-center no-underline shadow-lift transition duration-200 hover:-translate-y-2';
                @endphp
                <div data-animate="fadeInUp" data-delay="{{ ($loop->index % 4) * 90 }}">
                    @if ($a['url'])
                        <a href="{{ $a['url'] }}" class="{{ $kelas }}" @if ($a['luar']) target="_blank" rel="noopener noreferrer" @endif>
                    @else
                        <button type="button" data-chat-open class="{{ $kelas }}">
                    @endif
                        <span @class(['grid size-20 place-items-center rounded-3xl text-4xl shadow-lg transition group-hover:-rotate-6 group-hover:scale-105', 'bg-primary text-accent' => ! $emas, 'bg-accent text-slate-900' => $emas])><i class="bi bi-{{ $a['ikon'] }}"></i></span>
                        <span class="text-night mt-5 font-display text-lg leading-snug font-extrabold">{{ $a['nama'] }}</span>
                        @if ($a['ket'])<span class="mt-2 text-sm leading-relaxed text-slate-600">{{ $a['ket'] }}</span>@endif
                        <span class="mt-auto pt-5">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-primary px-5 py-2 text-xs font-bold text-white transition group-hover:bg-accent group-hover:text-slate-900">Buka <i class="bi bi-{{ $a['luar'] ? 'box-arrow-up-right' : 'arrow-right' }}"></i></span>
                        </span>
                    @if ($a['url'])</a>@else</button>@endif
                </div>
            @endforeach
        </div>
    </div>
@endsection
