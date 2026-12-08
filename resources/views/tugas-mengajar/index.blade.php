@extends('layouts.admin')

@section('title', 'Tugas Mengajar')

@section('content')
    @php $tautan = fn ($url, $teks) => $tulis ? '<a href="'.e($url).'">'.e($teks).'</a>' : e($teks); @endphp
    @include('penjadwalan._tab')
    <x-admin.page-header title="Tugas Mengajar" subtitle="{{ $tulis ? 'Tentukan guru untuk tiap mata pelajaran di tiap rombel. JP diambil dari Kurikulum dan bisa diubah per sel.' : 'Guru untuk tiap mata pelajaran di tiap rombel, beserta beban mengajar tiap guru.' }}">
        <form method="GET" class="flex items-center gap-2">
            <label for="semester" class="sr-only">Semester</label>
            <select id="semester" name="semester" class="select !w-auto" onchange="this.form.submit()">
                @foreach ($semua as $s)
                    <option value="{{ $s->id }}" @selected($semester?->id === $s->id)>TA {{ $s->tahunAjaran?->nama }} · {{ $s->jenis }}{{ $s->aktif ? ' (aktif)' : '' }}</option>
                @endforeach
            </select>
        </form>
    </x-admin.page-header>

    @if (! $semester)
        <p class="card py-12 text-center text-sm text-slate-500">Belum ada semester. Atur dulu di menu {!! $tautan(route('admin/tahun-ajaran'), 'Tahun Ajaran') !!}.</p>
    @elseif (count($data['peta']['sel']) === 0)
        <div class="card p-8 text-center">
            <i class="bi bi-diagram-3 text-4xl text-slate-300"></i>
            <p class="mt-2 font-semibold">Belum ada mata pelajaran yang bisa ditugaskan.</p>
            <p class="mt-1 text-sm text-slate-500">Tabel ini dibentuk dari rombel dan JP di kurikulum. Pastikan TA ini sudah punya rombel dan {!! $tautan(route('admin/kurikulum', ['ta' => $semester->tahun_ajaran_id]), 'Kurikulum') !!} terisi.</p>
        </div>
    @else
        <div x-data="tugasMengajar(@js([
                'semester' => $semester->id, 'data' => $data, 'tulis' => $tulis,
                'url' => $tulis ? ['sel' => route('admin/tugas-mengajar.sel'), 'kolom' => route('admin/tugas-mengajar.kolom'), 'salin' => route('admin/tugas-mengajar.salin'), 'mapelGuru' => url('admin/tugas-mengajar/guru/:id/mapel')] : [],
            ]))" @keydown.escape.window="tutup()">

            <template x-if="data.tertutup"><p class="mb-4 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status"><i class="bi bi-lock-fill"></i> Tahun ajaran ini sudah ditutup (baca-saja).</p></template>

            <div class="grid gap-6 xl:grid-cols-4">
                <div class="xl:col-span-3">
                    <div class="card">
                        <div class="card-header flex-wrap gap-2">
                            <span>Rombel × mata pelajaran
                                <span class="badge ml-1" :class="belumAda > 0 ? 'badge-warning' : 'badge-success'" x-text="belumAda > 0 ? belumAda + ' belum ada guru' : 'Semua terisi'"></span>
                            </span>
@if ($tulis)                            <template x-if="tulis && !data.tertutup">
                                <button type="button" class="btn btn-soft btn-sm" :disabled="menyalin" @click="salinSebelumnya()"><i class="bi bi-copy"></i> Salin dari semester sebelumnya</button>
                            </template>@endif
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-sm">
                                <thead>
                                    <tr class="bg-primary text-white">
                                        <th class="sticky left-0 z-10 bg-primary px-4 py-3 text-left text-xs font-bold tracking-wide uppercase">Rombel</th>
                                        <template x-for="m in data.peta.mapel" :key="m.id">
                                            <th class="min-w-44 px-3 py-3 text-left text-xs font-bold tracking-wide uppercase">
                                                <span x-text="m.nama"></span>
@if ($tulis)                                                <button type="button" x-show="tulis && !data.tertutup" class="ml-1 cursor-pointer rounded border-0 bg-white/15 px-1.5 py-0.5 text-[0.65rem] font-semibold text-white normal-case hover:bg-white/30" title="Isi satu guru untuk beberapa rombel sekaligus" @click="bukaKolom(m)">Isi kolom</button>@endif
                                            </th>
                                        </template>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in data.peta.rombel" :key="r.id">
                                        <tr class="border-b border-slate-100 align-top">
                                            <th class="sticky left-0 z-10 bg-white px-4 py-3 text-left font-semibold whitespace-nowrap" x-text="r.nama"></th>
                                            <template x-for="m in data.peta.mapel" :key="m.id">
                                                <td class="px-3 py-2">
                                                    <template x-if="!sel(r.id, m.id)"><span class="text-slate-300" title="Tidak diajarkan di tingkat ini">—</span></template>
                                                    <template x-if="sel(r.id, m.id)">
                                                        <div class="space-y-1">
                                                            <button type="button" :disabled="!tulis || data.tertutup" @click="bukaPicker(r, m)"
                                                                    class="flex w-full cursor-pointer items-center justify-between gap-1 rounded-lg border px-2.5 py-1.5 text-left text-xs font-semibold transition disabled:cursor-default"
                                                                    :class="sel(r.id, m.id).guru_id ? (tidakMengampu(sel(r.id, m.id), m.id) ? 'border-amber-300 bg-amber-50 text-amber-900' : 'border-slate-200 bg-white text-slate-800 hover:border-primary') : 'border-dashed border-amber-400 bg-amber-50 text-amber-700 hover:bg-amber-100'">
                                                                <span class="truncate" x-text="sel(r.id, m.id).guru_id ? namaGuru(sel(r.id, m.id).guru_id) : 'belum ada guru'"></span>
                                                                <i class="bi bi-chevron-down shrink-0 text-[0.65rem] opacity-60"></i>
                                                            </button>
                                                            <div class="flex items-center gap-1.5">
                                                                <input type="number" min="1" max="60" class="input !w-14 !px-1.5 !py-1 text-center text-xs" :value="sel(r.id, m.id).jp" :disabled="!tulis || data.tertutup"
                                                                       :aria-label="'JP ' + m.nama + ' ' + r.nama" @change="ubahJp(r, m, $event.target.value)">
                                                                <span class="text-[0.7rem] text-slate-500">JP</span>
                                                                <span class="w-4 text-xs" aria-live="polite">
                                                                    <i x-cloak x-show="status[r.id + '-' + m.id] === 'simpan'" class="bi bi-arrow-repeat animate-spin text-slate-400"></i>
                                                                    <i x-cloak x-show="status[r.id + '-' + m.id] === 'ok'" class="bi bi-check-circle-fill text-emerald-500" title="Tersimpan"></i>
                                                                    <i x-cloak x-show="status[r.id + '-' + m.id] === 'galat'" class="bi bi-x-circle-fill text-red-500" title="Gagal disimpan"></i>
                                                                </span>
                                                                <span x-show="sel(r.id, m.id).jp !== sel(r.id, m.id).jp_bawaan" class="badge badge-muted !px-1.5 !py-0 text-[0.6rem]" title="Berbeda dari kurikulum">kur. <span x-text="sel(r.id, m.id).jp_bawaan"></span></span>
                                                            </div>
                                                            <template x-if="sel(r.id, m.id).guru_id && tidakMengampu(sel(r.id, m.id), m.id)">
                                                                <p class="text-[0.7rem] leading-snug text-amber-800"><i class="bi bi-exclamation-triangle-fill"></i> Tidak mengampu mapel ini.
                                                                    @if ($tulis)<button type="button" x-show="tulis && !data.tertutup" class="cursor-pointer border-0 bg-transparent p-0 font-bold text-primary underline" @click="tambahMapel(sel(r.id, m.id).guru_id, m.id)">Tambahkan mapel ini ke guru</button>@endif
                                                                </p>
                                                            </template>
                                                        </div>
                                                    </template>
                                                </td>
                                            </template>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">{{ $tulis ? 'Perubahan tersimpan otomatis.' : 'Hanya untuk dilihat.' }} Guru dan mapel yang diampu diatur di {!! $tautan(route('admin/guru'), 'Data Guru') !!}; mapel dan JP per tingkat di {!! $tautan(route('admin/kurikulum', ['ta' => $semester->tahun_ajaran_id]), 'Kurikulum') !!}.</p>
                    </div>
                </div>

                {{-- Beban mengajar guru --}}
                <aside class="xl:col-span-1" x-show="data.pengaturan.tampil_beban" aria-label="Beban mengajar guru">
                    <div class="card xl:sticky xl:top-20">
                        <div class="card-header">Beban mengajar guru</div>
                        <p class="px-5 pt-3 text-xs text-slate-500">Target <strong x-text="data.pengaturan.target"></strong> – batas <strong x-text="data.pengaturan.batas"></strong> JP per minggu. Hanya informasi, tidak memblokir.</p>
                        <ul class="max-h-[32rem] divide-y divide-slate-100 overflow-y-auto p-2">
                            <template x-for="b in beban" :key="b.guru_id">
                                <li class="px-3 py-2.5">
                                    <button type="button" class="flex w-full cursor-pointer items-center justify-between gap-2 border-0 bg-transparent p-0 text-left" @click="buka[b.guru_id] = !buka[b.guru_id]">
                                        <span class="min-w-0 flex-1 truncate text-sm font-semibold" x-text="b.nama"></span>
                                        <span class="badge shrink-0" :class="kelasBeban(b)" x-text="b.jp + ' JP'"></span>
                                    </button>
                                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full" :class="warnaBar(b)" :style="'width:' + Math.min(100, b.jp / data.pengaturan.batas * 100) + '%'"></div></div>
                                    <p class="mt-1 text-[0.7rem] text-slate-500" x-show="b.jp > 0">Terjadwal <span x-text="b.terjadwal"></span> dari <span x-text="b.jp"></span> JP</p>
                                    <p class="mt-1 text-[0.7rem]" :class="b.status === 'lebih' ? 'text-red-700' : (b.jp === 0 ? 'text-slate-400' : (b.status === 'kurang' ? 'text-amber-700' : 'text-emerald-700'))"
                                       x-text="b.jp === 0 ? 'Belum ada tugas' : (b.status === 'lebih' ? 'Melebihi batas ' + data.pengaturan.batas + ' JP' : (b.status === 'kurang' ? 'Kurang ' + (data.pengaturan.target - b.jp) + ' JP dari target' : 'Sesuai target'))"></p>
                                    <div x-cloak x-show="buka[b.guru_id]" class="mt-2 space-y-1 rounded-xl bg-slate-50 p-2.5 text-xs text-slate-600">
                                        <p><span class="font-semibold">Mapel:</span> <span x-text="b.mapel.join(', ') || '-'"></span></p>
                                        <p><span class="font-semibold">Rombel:</span> <span x-text="b.rombel.join(', ') || '-'"></span></p>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </aside>
            </div>

            @if ($tulis)
            {{-- Pemilih guru (satu untuk semua sel) --}}
            <div x-cloak x-show="picker" x-transition.opacity class="fixed inset-0 z-[70] grid place-items-center bg-slate-900/50 p-4" @click.self="tutup()" role="dialog" aria-modal="true" aria-label="Pilih guru">
                <div class="flex max-h-[85vh] w-full max-w-md flex-col overflow-hidden rounded-3xl bg-white shadow-2xl">
                    <div class="border-b border-slate-100 p-4">
                        <p class="font-display font-bold" x-text="picker ? picker.mapel.nama + ' · ' + picker.rombel.nama : ''"></p>
                        <input type="search" x-ref="cari" x-model="q" placeholder="Cari nama guru..." class="input mt-2" autocomplete="off">
                    </div>
                    <div class="flex-1 overflow-y-auto p-2">
                        <button type="button" class="flex w-full cursor-pointer items-center gap-2 rounded-xl border-0 bg-transparent px-3 py-2 text-left text-sm text-slate-500 hover:bg-slate-50" @click="pilih(null)"><i class="bi bi-x-circle"></i> Kosongkan (belum ada guru)</button>
                        <template x-for="grup in pilihan" :key="grup.judul">
                            <div x-show="grup.guru.length > 0">
                                <p x-show="grup.judul" class="px-3 pt-3 pb-1 text-[0.7rem] font-bold tracking-wide text-slate-400 uppercase" x-text="grup.judul"></p>
                                <template x-for="g in grup.guru" :key="g.id">
                                    <button type="button" class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl border-0 bg-transparent px-3 py-2 text-left text-sm hover:bg-primary-soft" @click="pilih(g.id)">
                                        <span class="min-w-0"><span class="block truncate font-semibold" x-text="g.nama"></span><span x-show="grup.peringatan" class="block text-[0.7rem] text-amber-700">Tidak mengampu mapel ini</span></span>
                                        <span class="badge shrink-0" :class="kelasBeban(bebanDari(g.id))" x-text="bebanDari(g.id).jp + ' JP'"></span>
                                    </button>
                                </template>
                            </div>
                        </template>
                        <p x-show="pilihan.every((g) => g.guru.length === 0)" class="px-3 py-6 text-center text-sm text-slate-500">Tidak ada guru yang cocok.</p>
                    </div>
                </div>
            </div>

            {{-- Isi satu kolom --}}
            <div x-cloak x-show="kolom" x-transition.opacity class="fixed inset-0 z-[70] grid place-items-center bg-slate-900/50 p-4" @click.self="tutup()" role="dialog" aria-modal="true" aria-label="Isi satu kolom">
                <template x-if="kolom"><div class="w-full max-w-md rounded-3xl bg-white p-5 shadow-2xl">
                    <p class="font-display text-lg font-bold">Isi satu kolom: <span x-text="kolom?.mapel.nama"></span></p>
                    <p class="mt-1 text-sm text-slate-500">Satu guru untuk mapel ini di rombel yang dicentang.</p>
                    <label for="kolom-guru" class="label mt-4">Guru</label>
                    <select id="kolom-guru" x-model.number="kolom.guru" class="select">
                        <option value="">- pilih guru -</option>
                        <template x-for="grup in pilihanKolom" :key="grup.judul"><optgroup :label="grup.judul || 'Semua guru'"><template x-for="g in grup.guru" :key="g.id"><option :value="g.id" x-text="g.nama"></option></template></optgroup></template>
                    </select>
                    <p class="label mt-4">Rombel</p>
                    <div class="grid max-h-48 grid-cols-2 gap-1 overflow-y-auto">
                        <template x-for="r in kolom.rombel" :key="r.id">
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1 text-sm hover:bg-slate-50"><input type="checkbox" class="check" :value="r.id" x-model.number="kolom.dipilih"> <span x-text="r.nama"></span></label>
                        </template>
                    </div>
                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" class="btn btn-outline" @click="tutup()">Batal</button>
                        <button type="button" class="btn btn-primary" :disabled="!kolom.guru || kolom.dipilih.length === 0 || menyimpanKolom" @click="simpanKolom()">Isi <span x-text="kolom.dipilih.length"></span> rombel</button>
                    </div>
                </div></template>
            </div>
            @endif
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('tugasMengajar', (cfg) => ({
            semester: cfg.semester, tulis: cfg.tulis, data: cfg.data, beban: cfg.data.beban,
            status: {}, buka: {}, picker: null, q: '', kolom: null, menyalin: false, menyimpanKolom: false,

            // ---------------------------------------------------------- pembantu
            get indeks() { const peta = {}; this.data.peta.sel.forEach((s) => { peta[s.r + '-' + s.m] = s; }); return peta; },
            sel(r, m) { return this.indeks[r + '-' + m]; },
            get belumAda() { return this.data.peta.sel.filter((s) => !s.guru_id).length; },
            guru(id) { return this.data.guru.find((g) => g.id === id); },
            namaGuru(id) { return this.guru(id)?.nama ?? '-'; },
            tidakMengampu(s, mapelId) { return this.data.pengaturan.mode === 'sesuai_mapel' && !(this.guru(s.guru_id)?.mapel ?? []).includes(mapelId); },
            bebanDari(id) { return this.beban.find((b) => b.guru_id === id) ?? { guru_id: id, jp: 0, status: 'kurang', mapel: [], rombel: [] }; },
            kelasBeban(b) { return b.jp === 0 ? 'badge-muted' : ({ lebih: 'badge-danger', kurang: 'badge-warning', sesuai: 'badge-success' })[b.status]; },
            warnaBar(b) { return b.jp === 0 ? 'bg-slate-200' : ({ lebih: 'bg-red-500', kurang: 'bg-amber-400', sesuai: 'bg-emerald-500' })[b.status]; },

            /** Kelompok guru untuk pemilih, menurut pilihan sekolah: sesuai_mapel | ketat | bebas. */
            kelompok(mapelId, q) {
                const cocok = (g) => g.nama.toLowerCase().includes(q.trim().toLowerCase());
                const semua = this.data.guru.filter(cocok);
                const mode = this.data.pengaturan.mode;
                if (mode === 'bebas') return [{ judul: '', guru: semua }];
                const pengampu = semua.filter((g) => g.mapel.includes(mapelId));
                const grup = [{ judul: 'Guru pengampu mapel ini', guru: pengampu }];
                if (mode === 'sesuai_mapel') grup.push({ judul: 'Guru lain', peringatan: true, guru: semua.filter((g) => !g.mapel.includes(mapelId)) });
                return grup;
            },
            get pilihan() { return this.picker ? this.kelompok(this.picker.mapel.id, this.q) : []; },
            get pilihanKolom() { return this.kolom ? this.kelompok(this.kolom.mapel.id, '') : []; },
            tutup() { this.picker = null; this.kolom = null; },

            async panggil(url, badan, metode = 'POST') {
                const res = await fetch(url, { method: metode, headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(badan) });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(json.errors ? Object.values(json.errors)[0][0] : (json.message || 'Terjadi kesalahan.'));
                return json;
            },

            // ---------------------------------------------------------- satu sel
            bukaPicker(r, m) { this.q = ''; this.picker = { rombel: r, mapel: m }; this.$nextTick(() => this.$refs.cari?.focus()); },
            pilih(guruId) { const { rombel, mapel } = this.picker; this.picker = null; this.simpan(rombel, mapel, guruId, this.sel(rombel.id, mapel.id).jp); },
            ubahJp(r, m, nilai) { this.simpan(r, m, this.sel(r.id, m.id).guru_id, nilai === '' ? null : parseInt(nilai)); },
            async simpan(r, m, guruId, jp) {
                const kunci = r.id + '-' + m.id, s = this.sel(r.id, m.id), lama = { guru_id: s.guru_id, jp: s.jp };
                this.status[kunci] = 'simpan';
                try {
                    const j = await this.panggil(cfg.url.sel, { semester_id: this.semester, rombel_id: r.id, mapel_id: m.id, guru_id: guruId, jp });
                    s.guru_id = j.guru_id; s.jp = j.jp; this.beban = j.beban; this.status[kunci] = 'ok';
                    setTimeout(() => { if (this.status[kunci] === 'ok') this.status[kunci] = ''; }, 2000);
                } catch (e) { Object.assign(s, lama); this.status[kunci] = 'galat'; window.toast(e.message, 'error'); }
            },
            async tambahMapel(guruId, mapelId) {
                try {
                    const j = await this.panggil(cfg.url.mapelGuru.replace(':id', guruId), { mapel_id: mapelId });
                    this.guru(guruId).mapel = j.mapel.map(Number); window.toast(j.message);
                } catch (e) { window.toast(e.message, 'error'); }
            },

            // ---------------------------------------------------------- massal
            bukaKolom(m) { this.kolom = { mapel: m, guru: '', rombel: this.data.peta.rombel.filter((r) => this.sel(r.id, m.id)), dipilih: this.data.peta.rombel.filter((r) => this.sel(r.id, m.id) && !this.sel(r.id, m.id).guru_id).map((r) => r.id) }; },
            async simpanKolom() {
                this.menyimpanKolom = true;
                try {
                    const j = await this.panggil(cfg.url.kolom, { semester_id: this.semester, mapel_id: this.kolom.mapel.id, guru_id: this.kolom.guru, rombel_ids: this.kolom.dipilih });
                    this.muatUlang(j); this.kolom = null; window.toast(j.message);
                } catch (e) { window.toast(e.message, 'error'); } finally { this.menyimpanKolom = false; }
            },
            async salinSebelumnya() {
                this.menyalin = true;
                try { const j = await this.panggil(cfg.url.salin, { semester_id: this.semester }); this.muatUlang(j); window.toast(j.message); }
                catch (e) { window.toast(e.message, 'error'); } finally { this.menyalin = false; }
            },
            muatUlang(j) { this.data = { ...this.data, peta: j.peta, guru: j.guru, beban: j.beban }; this.beban = j.beban; },
        }));
    });
</script>
@endpush
