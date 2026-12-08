@extends('layouts.admin')

@section('title', 'Kurikulum')

@section('content')
    @include('penjadwalan._tab')
    <x-admin.page-header title="Kurikulum" subtitle="Jam pelajaran (JP) per minggu untuk tiap mata pelajaran di tiap tingkat. Ini dasar pembagian tugas mengajar dan jadwal.">
        <form method="GET" class="flex items-center gap-2">
            <label for="ta" class="sr-only">Tahun ajaran</label>
            <select id="ta" name="ta" class="select !w-auto" onchange="this.form.submit()">
                @foreach ($semua as $t)
                    <option value="{{ $t->id }}" @selected($tahun?->id === $t->id)>TA {{ $t->nama }} · {{ \App\TahunAjaran::STATUS[$t->status] ?? $t->status }}</option>
                @endforeach
            </select>
        </form>
    </x-admin.page-header>

    @if (! $tahun)
        <p class="card py-12 text-center text-sm text-slate-500">Belum ada tahun ajaran. Atur dulu di menu <a href="{{ route('admin/tahun-ajaran') }}">Tahun Ajaran</a>.</p>
    @elseif (count($tingkat) === 0)
        <div class="card p-8 text-center">
            <i class="bi bi-door-open text-4xl text-slate-300"></i>
            <p class="mt-2 font-semibold">Belum ada rombel di TA {{ $tahun->nama }}.</p>
            <p class="mt-1 text-sm text-slate-500">Tingkat yang tampil di sini diambil dari rombel. Buat rombel dulu di menu <a href="{{ route('admin/kelas') }}">Kelas & Jadwal</a>.</p>
        </div>
    @elseif ($mapel->isEmpty())
        <p class="card py-12 text-center text-sm text-slate-500">Belum ada mata pelajaran. Tambahkan dulu di menu <a href="{{ route('admin/mapel') }}">Mata Pelajaran</a>.</p>
    @else
        <div x-data="kurikulum({
                sel: @js(route('admin/kurikulum.sel')), salin: @js(route('admin/kurikulum.salin')), tahun: {{ $tahun->id }},
                tingkat: @js(array_keys($tingkat)), nilai: @js((object) $nilai), mapel: @js($mapel->pluck('id')),
                tertutup: @js($tertutup),
            })">
            @if ($tertutup)
                <p class="mb-4 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status"><i class="bi bi-lock-fill"></i> Tahun ajaran ini sudah ditutup (baca-saja). Isiannya tidak bisa diubah.</p>
            @endif
            @if ($tanpaTingkat > 0)
                <p class="mb-4 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
                    <i class="bi bi-exclamation-triangle-fill"></i> {{ $tanpaTingkat }} rombel belum terbaca tingkatnya, sehingga tidak ikut. Awali nama rombel dengan angka atau angka Romawi (mis. "7 A", "VII A").
                </p>
            @endif

            <div class="card">
                <div class="card-header flex-wrap">
                    <span>JP per minggu · TA {{ $tahun->nama }}</span>
                    @unless ($tertutup)
                        <button type="button" class="btn btn-soft btn-sm" :disabled="menyalin" @click="salinSebelumnya()"><i class="bi bi-copy"></i> Salin dari tahun ajaran sebelumnya</button>
                    @endunless
                </div>
                <div class="overflow-x-auto p-2">
                    <table class="table-clean">
                        <thead>
                            <tr>
                                <th>Mata pelajaran</th>
                                @foreach ($tingkat as $angka => $jumlah)
                                    <th class="text-center">Tingkat {{ $angka }}<span class="block text-[0.65rem] font-normal opacity-75">{{ $jumlah }} rombel</span></th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mapel as $m)
                                <tr>
                                    <td class="font-semibold">{{ $m->mapel_nama }}</td>
                                    @foreach ($tingkat as $angka => $jumlah)
                                        <td class="text-center">
                                            <div class="inline-flex items-center gap-1.5">
                                                <input type="number" min="0" max="{{ \App\Http\Controllers\KurikulumController::MAKS_JP }}" inputmode="numeric" class="input !w-16 !px-2 !py-1.5 text-center"
                                                       aria-label="JP {{ $m->mapel_nama }} tingkat {{ $angka }}" placeholder="-" @disabled($tertutup)
                                                       x-model="nilai[{{ $m->id }}][{{ $angka }}]" @change="simpan({{ $m->id }}, {{ $angka }})">
                                                <span class="w-4 text-sm" aria-live="polite">
                                                    <i x-cloak x-show="status['{{ $m->id }}-{{ $angka }}'] === 'simpan'" class="bi bi-arrow-repeat animate-spin text-slate-400"></i>
                                                    <i x-cloak x-show="status['{{ $m->id }}-{{ $angka }}'] === 'ok'" class="bi bi-check-circle-fill text-emerald-500" title="Tersimpan"></i>
                                                    <i x-cloak x-show="status['{{ $m->id }}-{{ $angka }}'] === 'galat'" class="bi bi-x-circle-fill text-red-500" title="Gagal disimpan"></i>
                                                </span>
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-accent-soft font-bold">
                                <td class="px-4 py-3">Total JP per minggu</td>
                                @foreach ($tingkat as $angka => $jumlah)
                                    <td class="px-4 py-3 text-center font-display text-lg text-primary" x-text="total({{ $angka }})"></td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">Kosongkan atau isi 0 bila mapel tidak diajarkan di tingkat itu. Perubahan tersimpan otomatis. Durasi 1 JP: {{ \App\Support\PengaturanAkademik::durasiJp() }} menit (ubah di <a href="{{ route('admin/pengaturan', ['tab' => 'penjadwalan']) }}">Pengaturan &rsaquo; Akademik</a>).</p>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('kurikulum', (cfg) => ({
            nilai: cfg.nilai, status: {}, menyalin: false,
            init() {
                // setiap sel punya tempat, supaya x-model tidak gagal pada mapel yang belum punya isian
                cfg.mapel.forEach((m) => { this.nilai[m] ??= {}; });
            },
            total(tingkat) { return cfg.mapel.reduce((jumlah, m) => jumlah + (parseInt(this.nilai[m]?.[tingkat]) || 0), 0); },
            async panggil(url, badan) {
                const res = await fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(badan) });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(json.errors ? Object.values(json.errors)[0][0] : (json.message || 'Terjadi kesalahan.'));
                return json;
            },
            async simpan(mapel, tingkat) {
                const kunci = `${mapel}-${tingkat}`;
                this.status[kunci] = 'simpan';
                try {
                    const j = await this.panggil(cfg.sel, { tahun_ajaran_id: cfg.tahun, tingkat, mapel_id: mapel, jp: this.nilai[mapel][tingkat] === '' ? null : this.nilai[mapel][tingkat] });
                    this.nilai[mapel][tingkat] = j.jp;
                    this.status[kunci] = 'ok';
                    setTimeout(() => { if (this.status[kunci] === 'ok') this.status[kunci] = ''; }, 2000);
                } catch (e) { this.status[kunci] = 'galat'; window.toast(e.message, 'error'); }
            },
            async salinSebelumnya() {
                this.menyalin = true;
                try {
                    const j = await this.panggil(cfg.salin, { tahun_ajaran_id: cfg.tahun });
                    window.toast(j.message);
                    if (j.disalin > 0) setTimeout(() => location.reload(), 900);
                } catch (e) { window.toast(e.message, 'error'); } finally { this.menyalin = false; }
            },
        }));
    });
</script>
@endpush
