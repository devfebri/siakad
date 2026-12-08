@extends('layouts.admin')

@php $role = auth()->user()->panel; @endphp

@section('title', $role === 'guru' ? 'Jadwal Mengajar' : 'Jadwal Pelajaran')

@section('content')
    <x-admin.page-header :title="$role === 'guru' ? 'Jadwal Mengajar' : 'Jadwal Pelajaran'" subtitle="{{ $akademik['label'] }}" />
    @if ($role === 'guru' && $tugas->isNotEmpty())
        <div class="mb-6 grid gap-4 lg:grid-cols-4">
            <div class="card flex items-center gap-4 p-5 lg:col-span-1">
                <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-primary text-2xl text-accent"><i class="bi bi-clock-history"></i></span>
                <span><span class="block font-display text-3xl leading-none font-extrabold">{{ $totalJp }}</span><span class="text-sm font-semibold text-slate-500">JP per minggu</span></span>
            </div>
            <div class="card lg:col-span-3">
                <div class="card-header">Tugas mengajar saya <span class="badge badge-muted">{{ $tugas->count() }} rombel-mapel</span></div>
                <ul class="grid gap-x-6 p-3 text-sm sm:grid-cols-2">
                    @foreach ($tugas as $t)
                        <li class="flex items-center justify-between gap-3 border-b border-slate-100 px-2 py-1.5 last:border-0"><span class="min-w-0 truncate"><span class="font-semibold">{{ $t->mapel?->mapel_nama }}</span> <span class="text-slate-500">· {{ $t->rombel?->nama_kelas }}</span></span><span class="shrink-0 text-xs font-bold text-primary">{{ $t->jp_per_minggu }} JP</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
    <x-admin.jadwal-grid :url="route($role.'/jadwal.grid')" :tampilkan-kelas="$role === 'guru'" :tampilkan-guru="$role === 'siswa'" />
@endsection
