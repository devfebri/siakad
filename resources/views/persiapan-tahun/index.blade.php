@extends('layouts.admin')

@section('title', 'Siapkan Tahun Ajaran')

@section('content')
    <x-admin.page-header title="Siapkan Tahun Ajaran" subtitle="Ikuti langkahnya dari atas ke bawah. Setiap langkah membuka halaman yang sudah ada dan statusnya diperbarui otomatis." />

    @if (! $target)
        <div class="card p-10 text-center text-slate-500">Belum ada tahun ajaran. Buat dulu di <a href="{{ route('admin/tahun-ajaran') }}">Tahun &amp; Semester</a> atau lewat <a href="{{ route('admin/setup') }}">Pengaturan Awal</a>.</div>
    @else
        @php $wajib = collect($langkah)->where('opsional', false); @endphp
        <div class="card mb-6 p-5">
            <div class="flex flex-wrap items-center gap-3">
                <div class="min-w-0 flex-1">
                    <p class="font-display text-lg font-bold">
                        @if ($baru) {{ $aktif->nama }} → {{ $baru->nama }} <span class="badge badge-warning">Draf</span>
                        @else Tahun ajaran {{ $target->nama }} <span class="badge badge-success">Aktif</span>@endif
                    </p>
                    <p class="text-sm text-slate-600">{{ $baru ? 'Menyiapkan tahun ajaran baru. Yang lama tetap berjalan sampai Anda mengaktifkan yang baru.' : 'Belum ada tahun ajaran baru; langkah di bawah menyiapkan jadwal tahun yang sedang berjalan.' }}</p>
                </div>
                <span class="badge {{ $selesai === $wajib->count() ? 'badge-success' : 'badge-muted' }}">{{ $selesai }}/{{ $wajib->count() }} langkah selesai</span>
            </div>
            <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $wajib->count() ? round($selesai / $wajib->count() * 100) : 0 }}%"></div></div>
        </div>

        <ol class="mb-6 space-y-3">
            @foreach ($langkah as $i => $l)
                @php $sekarang = $l['kunci'] === $berikutnya; @endphp
                <li class="card flex flex-wrap items-center gap-4 p-4 {{ $sekarang ? 'border-accent ring-2 ring-accent/40' : '' }} {{ $l['selesai'] ? 'bg-emerald-50/50' : '' }}">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full text-base font-bold {{ $l['selesai'] ? 'bg-emerald-500 text-white' : ($sekarang ? 'bg-accent text-ink' : 'bg-slate-200 text-slate-600') }}">@if ($l['selesai'])<i class="bi bi-check-lg"></i>@else{{ $i + 1 }}@endif</span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-ink">{{ $l['judul'] }} @if ($l['opsional'])<span class="badge badge-muted">Opsional</span>@elseif ($sekarang)<span class="badge badge-warning">Berikutnya</span>@endif</p>
                        <p class="text-sm text-slate-500">{{ $l['ket'] }}</p>
                    </div>
                    <a href="{{ $l['url'] }}" class="btn {{ $sekarang ? 'btn-accent' : 'btn-soft' }} btn-sm no-underline">{{ $l['tombol'] }} <i class="bi bi-arrow-right"></i></a>
                </li>
            @endforeach
        </ol>

        <div class="card p-5 text-sm text-slate-600">
            <p class="mb-2 font-semibold text-ink">Pengaturan pendukung</p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin/tahun-ajaran') }}" class="btn btn-soft btn-sm no-underline"><i class="bi bi-calendar-check"></i> Tahun &amp; Semester</a>
                <a href="{{ route('admin/kelas') }}" class="btn btn-soft btn-sm no-underline"><i class="bi bi-door-open"></i> Rombel &amp; wali kelas ({{ $rombel }})</a>
                <a href="{{ route('admin/mapel') }}" class="btn btn-soft btn-sm no-underline"><i class="bi bi-journal-bookmark"></i> Mata pelajaran</a>
                <a href="{{ route('admin/guru') }}" class="btn btn-soft btn-sm no-underline"><i class="bi bi-person-workspace"></i> Data guru</a>
            </div>
        </div>
    @endif
@endsection
