{{-- Daftar langkah menyiapkan jadwal: status, keterangan, dan tautan ke halamannya. Variabel: $judul, $langkah, $catatan?, $nomorAwal? --}}
@if (! empty($langkah))
    <div class="card mb-6">
        <div class="card-header flex-wrap gap-2"><span>{{ $judul }}</span> <span class="badge {{ collect($langkah)->every('selesai') ? 'badge-success' : 'badge-muted' }}">{{ collect($langkah)->where('selesai', true)->count() }}/{{ count($langkah) }} selesai</span></div>
        <ol class="grid gap-2 p-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($langkah as $i => $l)
                <li>
                    <a href="{{ $l['url'] }}" class="flex items-start gap-3 rounded-xl border p-3 no-underline transition {{ $l['selesai'] ? 'border-emerald-200 bg-emerald-50' : 'border-slate-100 hover:border-primary/40 hover:bg-primary-soft' }}">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full text-sm font-bold {{ $l['selesai'] ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-600' }}">@if ($l['selesai'])<i class="bi bi-check-lg"></i>@else{{ $i + ($nomorAwal ?? 1) }}@endif</span>
                        <span class="min-w-0"><span class="block font-semibold text-ink">{{ $l['judul'] }}</span><span class="block text-xs text-slate-500">{{ $l['ket'] }}</span></span>
                    </a>
                </li>
            @endforeach
        </ol>
        @isset($catatan)<p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">{{ $catatan }}</p>@endisset
    </div>
@endif
