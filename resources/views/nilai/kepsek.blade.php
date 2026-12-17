@extends('layouts.admin')

@section('title', 'Validasi Nilai')

@section('content')
    <x-admin.page-header title="Validasi Nilai" subtitle="Setujui nilai, atau kembalikan ke guru dengan catatan. Angka tidak bisa diubah di sini." />

    <div class="card">
        <div class="card-header">Menunggu Validasi ({{ $menunggu->count() }})</div>
        @include('nilai._tabel-lembar', ['role' => 'kepsek', 'lembar' => $menunggu, 'kosong' => 'Tidak ada nilai yang menunggu validasi.'])
    </div>

    <div class="card mt-6">
        <div class="card-header">Sudah Diputuskan · Semester Aktif</div>
        @include('nilai._tabel-lembar', ['role' => 'kepsek', 'lembar' => $selesai, 'kosong' => 'Belum ada.'])
    </div>
@endsection
