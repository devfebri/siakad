@extends('layouts.admin')

@section('title', 'Penilaian')

@section('content')
    <x-admin.page-header title="Penilaian" :subtitle="$semester ? $semester->label.' · isi bobot dulu, lalu mulai menilai.' : 'Menunggu admin membuka periode penilaian.'" />

    @if (! $semester)
        <p class="card py-12 text-center text-sm text-slate-500"><i class="bi bi-lock text-3xl text-slate-300"></i><br>Penilaian semester belum dibuka.</p>
    @else
        @forelse ($daftar as $d)
            @php
                $l = $d['lembar'];
                $milik = $l && $guru && $l->guru_id === $guru->id;
                $terkunci = $l && ! $l->bisaDiubah();
                $siap = $milik && $l->bobotLengkap();
                $uid = $d['rombel']->id.'-'.$d['mapel']->id;
            @endphp
            <div class="card mb-5">
                <div class="card-header">
                    <span>{{ $d['mapel']->mapel_nama }} · {{ $d['rombel']->nama_kelas }}</span>
                    @if ($l)<span class="badge badge-{{ $l->statusInfo()['badge'] }}">{{ $l->statusInfo()['label'] }}</span>@endif
                </div>
                @if ($l && $l->status === \App\Penilaian::DIKEMBALIKAN)
                    <p class="border-b border-red-100 bg-red-50 px-5 py-3 text-sm text-red-700"><i class="bi bi-arrow-counterclockwise"></i> Dikembalikan: {{ $l->catatan_pengembalian }}</p>
                @endif
                <form data-ajax-form data-method="PUT" novalidate action="{{ route('guru/nilai.bobot') }}" class="p-5"
                      x-data="{ b: @js(collect(\App\Nilai::KOMPONEN)->map(fn ($label, $k) => $l?->{'bobot_'.$k})), get total() { return Object.values(this.b).reduce((a, v) => a + Number(v || 0), 0) } }">
                    @csrf
                    <input type="hidden" name="rombel_id" value="{{ $d['rombel']->id }}">
                    <input type="hidden" name="mapel_id" value="{{ $d['mapel']->id }}">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                        @foreach (\App\Nilai::KOMPONEN as $k => $label)
                            <div data-field>
                                <label class="label" for="b{{ $uid }}{{ $k }}">{{ $label }} (%)</label>
                                <input id="b{{ $uid }}{{ $k }}" type="number" min="0" max="100" name="bobot[{{ $k }}]" x-model="b.{{ $k }}" class="input" @disabled($terkunci)>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm">Total bobot: <strong x-text="total + '%'" :class="total === 100 ? 'text-green-700' : 'text-red-600'"></strong></p>
                        <div class="flex flex-wrap items-center gap-2">
                            @unless ($terkunci)<button type="submit" class="btn btn-outline btn-sm"><i class="bi bi-check2"></i> Simpan Bobot</button>@endunless
                            @if ($siap)
                                <a href="{{ route('guru/nilai.lembar', $l) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil-square"></i> {{ $terkunci ? 'Lihat Nilai' : 'Mulai Menilai' }}</a>
                            @else
                                <button type="button" class="btn btn-primary btn-sm" disabled><i class="bi bi-lock"></i> Mulai Menilai</button>
                            @endif
                        </div>
                    </div>
                    @unless ($siap)
                        <p class="mt-2 text-xs text-slate-500">
                            @if ($l && ! $milik && $l->bobotLengkap()) Terkunci: simpan bobot untuk mengambil alih lembar ini.
                            @else Terkunci: isi bobot kelima komponen dengan total 100%, lalu simpan.
                            @endif
                        </p>
                    @endunless
                </form>
            </div>
        @empty
            <p class="card py-12 text-center text-sm text-slate-500">Belum ada mata pelajaran yang Anda ampu pada semester ini. Hubungi admin.</p>
        @endforelse
    @endif

    @include('nilai._rapor-pilih', ['role' => 'guru'])
@endsection
