@extends('layouts.admin')

@section('title', 'Nilai & Rapor')

@section('content')
    <x-admin.page-header title="Nilai & Rapor" subtitle="Buka periode penilaian, pantau statusnya, dan cetak rapor. Nilai diisi oleh guru dan divalidasi Kepala Sekolah." />

    <div class="card">
        <div class="card-header">Periode Penilaian</div>
        <div class="divide-y divide-slate-100">
            @foreach ($daftarSemester as $s)
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                    <div>
                        <span class="font-semibold">{{ $s->label }}</span>
                        @if ($s->aktif)<span class="badge badge-primary ml-1">Semester aktif</span>@endif
                        <span class="badge badge-{{ $s->penilaian_dibuka ? 'success' : 'muted' }} ml-1">{{ $s->penilaian_dibuka ? 'Penilaian dibuka' : 'Penilaian ditutup' }}</span>
                    </div>
                    <form data-ajax-form action="{{ route('admin/nilai.periode', $s) }}">
                        @csrf
                        <input type="hidden" name="buka" value="{{ $s->penilaian_dibuka ? 0 : 1 }}">
                        <button type="submit" class="btn btn-sm {{ $s->penilaian_dibuka ? 'btn-outline' : 'btn-primary' }}">
                            <i class="bi bi-{{ $s->penilaian_dibuka ? 'lock' : 'unlock' }}"></i> {{ $s->penilaian_dibuka ? 'Tutup penilaian' : 'Buka penilaian' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card mt-6">
        <div class="card-header">Status Lembar Nilai · {{ $semesterAktif->label }}</div>
        @include('nilai._tabel-lembar', ['role' => 'admin', 'kosong' => 'Belum ada guru yang mengisi bobot nilai pada semester ini.'])
    </div>

    @include('nilai._rapor-pilih', ['role' => 'admin'])
@endsection
