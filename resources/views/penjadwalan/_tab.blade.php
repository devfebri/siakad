{{-- Penunjuk langkah menyiapkan tahun ajaran (hanya admin). Tanpa query: status lengkap ada di halaman Siapkan Tahun Ajaran. --}}
@if (auth()->user()->panel === 'admin')
    @php
        $langkahTa = \App\Support\LangkahTahunAjaran::stepper();
        $sekarangTa = \App\Support\LangkahTahunAjaran::saatIni();
        $noTa = array_search($sekarangTa, array_column($langkahTa, 'kunci'), true);
        $sebelumTa = $noTa !== false && $noTa > 0 ? $langkahTa[$noTa - 1] : null;
        $sesudahTa = $noTa !== false && $noTa < count($langkahTa) - 1 ? $langkahTa[$noTa + 1] : null;
    @endphp
    <nav class="mb-6 rounded-2xl border border-slate-100 bg-white p-3 shadow-soft" aria-label="Langkah menyiapkan tahun ajaran">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2 px-1">
            <a href="{{ route('admin/persiapan-tahun') }}" class="text-xs font-bold tracking-wide text-slate-500 uppercase no-underline hover:text-primary"><i class="bi bi-list-check"></i> Siapkan Tahun Ajaran @if ($noTa !== false) · Langkah {{ $noTa + 1 }} dari {{ count($langkahTa) }}@endif</a>
            <span class="flex gap-1">
                @if ($sebelumTa)<a href="{{ route($sebelumTa['route'], $sebelumTa['params']) }}" class="btn btn-soft btn-sm no-underline"><i class="bi bi-arrow-left"></i> {{ $sebelumTa['judul'] }}</a>@endif
                @if ($sesudahTa)<a href="{{ route($sesudahTa['route'], $sesudahTa['params']) }}" class="btn btn-primary btn-sm no-underline">{{ $sesudahTa['judul'] }} <i class="bi bi-arrow-right"></i></a>@endif
            </span>
        </div>
        <ol class="flex flex-wrap gap-1">
            @foreach ($langkahTa as $i => $s)
                <li><a href="{{ route($s['route'], $s['params']) }}" @class([
                    'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold no-underline transition',
                    'bg-primary text-white shadow-sm hover:text-white' => $s['kunci'] === $sekarangTa,
                    'text-slate-600 hover:bg-primary-soft hover:text-primary' => $s['kunci'] !== $sekarangTa,
                ])><span class="grid size-5 place-items-center rounded-full bg-black/10 text-[0.7rem]">{{ $i + 1 }}</span>{{ $s['judul'] }}</a></li>
            @endforeach
        </ol>
    </nav>
@endif
