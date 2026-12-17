@extends('layouts.admin')

@section('title', 'Jam Pelajaran')

@section('content')
    @include('penjadwalan._tab')
    <x-admin.page-header title="Jam Pelajaran" subtitle="Atur bel sekolah: jam pelajaran ke-n, istirahat, dan kegiatan. Satu template dipasang ke hari-hari tertentu (mis. Jumat lebih pendek).">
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
    @else
        <div x-data="jamPelajaran(@js([
                'tahun' => $tahun->id, 'templates' => $templates, 'hari' => $hari, 'bawaan' => $bawaan, 'tertutup' => $tertutup,
                'url' => ['otomatis' => route('admin/jam-pelajaran.otomatis'), 'salin' => route('admin/jam-pelajaran.salin'), 'simpan' => route('admin/jam-pelajaran.store'), 'ubah' => url('admin/jam-pelajaran/:id')],
            ]))">
            @if ($tertutup)
                <p class="mb-4 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status"><i class="bi bi-lock-fill"></i> Tahun ajaran ini sudah ditutup (baca-saja).</p>
            @endif

            <div class="grid gap-6 lg:grid-cols-3">
                {{-- Daftar template --}}
                <div class="lg:col-span-1">
                    <div class="card">
                        <div class="card-header flex-wrap gap-2">
                            <span>Template · TA {{ $tahun->nama }}</span>
                            <button type="button" class="btn btn-primary btn-sm" x-show="!tertutup" @click="baru()"><i class="bi bi-plus-lg"></i> Template baru</button>
                        </div>
                        <ul class="divide-y divide-slate-100 p-2">
                            <template x-for="t in templates" :key="t.id">
                                <li>
                                    <button type="button" class="flex w-full cursor-pointer items-start justify-between gap-3 rounded-xl border-0 px-3 py-3 text-left transition" :class="form.id === t.id ? 'bg-primary-soft' : 'bg-transparent hover:bg-slate-50'" @click="ubah(t)">
                                        <span class="min-w-0">
                                            <span class="block font-semibold" x-text="t.nama"></span>
                                            <span class="mt-1 flex flex-wrap gap-1"><template x-for="h in t.hari" :key="h"><span class="badge badge-primary" x-text="hari[h]"></span></template></span>
                                        </span>
                                        <span class="shrink-0 text-xs text-slate-500"><span x-text="t.slots.filter(s => s.jenis === 'pelajaran').length"></span> JP</span>
                                    </button>
                                </li>
                            </template>
                            <li x-show="templates.length === 0" class="px-3 py-8 text-center text-sm text-slate-500">Belum ada template. Buat yang pertama, atau salin dari tahun lalu.</li>
                        </ul>
                        <div class="border-t border-slate-100 p-3" x-show="!tertutup">
                            <button type="button" class="btn btn-soft btn-sm w-full" :disabled="menyalin" @click="salin()"><i class="bi bi-copy"></i> Salin dari tahun ajaran sebelumnya</button>
                        </div>
                    </div>
                    <p class="mt-3 px-1 text-xs text-slate-500">Hari yang belum dipasang ke template tidak bisa diisi jadwal. Template boleh dipasang ke hari mana pun, Senin sampai Minggu. Durasi 1 JP: <strong>{{ $bawaan['durasi'] }} menit</strong> (ubah di <a href="{{ route('admin/pengaturan', ['tab' => 'penjadwalan']) }}">Pengaturan &rsaquo; Akademik</a>).</p>
                </div>

                {{-- Editor --}}
                <div class="lg:col-span-2">
                    <template x-if="!aktif"><p class="card py-16 text-center text-sm text-slate-500"><i class="bi bi-alarm text-3xl text-slate-300"></i><br>Pilih template di kiri, atau buat yang baru.</p></template>

                    <template x-if="aktif">
                        <form class="card" @submit.prevent="simpan()" novalidate>
                            <div class="card-header"><span x-text="form.id ? 'Ubah template' : 'Template baru'"></span></div>
                            <div class="space-y-5 p-5">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="jp-nama" class="label">Nama template</label>
                                        <input id="jp-nama" class="input" x-model="form.nama" maxlength="60" placeholder="Mis. Normal, Jumat pendek, Senin upacara" :disabled="tertutup">
                                    </div>
                                    <div>
                                        <p class="label">Dipakai pada hari</p>
                                        <div class="flex flex-wrap gap-2">
                                            <template x-for="(nama, no) in hari" :key="no">
                                                <label class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-sm" :class="terpakai[no] ? 'cursor-not-allowed border-slate-100 bg-slate-50 text-slate-400' : 'cursor-pointer border-slate-200 bg-white'" :title="terpakai[no] ? 'Dipakai template ' + terpakai[no] : ''">
                                                    <input type="checkbox" class="check" :value="Number(no)" x-model.number="form.hari" :disabled="!!terpakai[no] || tertutup"> <span x-text="nama"></span>
                                                </label>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                {{-- Buat otomatis --}}
                                <details class="rounded-2xl border border-slate-200 bg-slate-50 p-4" x-show="!tertutup">
                                    <summary class="cursor-pointer text-sm font-bold text-primary"><i class="bi bi-magic"></i> Buat otomatis: isi semua jam sekaligus</summary>
                                    <p class="mt-2 text-xs text-slate-500">Isi aturan sehari sekolah di bawah ini, lalu tekan <strong>Buat baris jam</strong>. Jam mulai dan selesai tiap baris dihitung sendiri.</p>

                                    <p class="mt-4 mb-2 text-xs font-extrabold tracking-wider text-slate-500 uppercase">1. Pelajaran</p>
                                    <div class="grid gap-3 sm:grid-cols-3">
                                        <div><label class="label" for="o-masuk">Sekolah masuk pukul</label><input id="o-masuk" type="time" class="input" x-model="oto.jam_masuk"></div>
                                        <div><label class="label" for="o-durasi">1 jam pelajaran (menit)</label><input id="o-durasi" type="number" min="20" max="120" class="input" x-model.number="oto.durasi"></div>
                                        <div><label class="label" for="o-jumlah">Berapa jam pelajaran sehari</label><input id="o-jumlah" type="number" min="1" max="14" class="input" x-model.number="oto.jumlah_jam"></div>
                                    </div>

                                    <p class="mt-4 mb-2 text-xs font-extrabold tracking-wider text-slate-500 uppercase">2. Upacara atau kegiatan sebelum pelajaran</p>
                                    <div class="grid gap-3 sm:grid-cols-3">
                                        <div><label class="label" for="o-keg">Lamanya (menit)</label><input id="o-keg" type="number" min="0" max="120" class="input" x-model.number="oto.kegiatan_menit"><p class="mt-1 text-xs text-slate-500">Isi 0 bila tidak ada.</p></div>
                                        <p class="self-center text-xs text-slate-500 sm:col-span-2"><i class="bi bi-info-circle"></i> Upacara hanya hari Senin? Buat dua template: satu dengan upacara lalu pasang ke <strong>Senin</strong> saja, satu lagi diisi 0 lalu pasang ke <strong>hari lainnya</strong>.</p>
                                    </div>

                                    <p class="mt-4 mb-2 text-xs font-extrabold tracking-wider text-slate-500 uppercase">3. Istirahat</p>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <template x-for="(i, n) in oto.istirahat" :key="n">
                                            <div class="rounded-xl border border-slate-200 bg-white p-3">
                                                <p class="mb-2 text-sm font-bold">Istirahat ke-<span x-text="n + 1"></span></p>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div><label class="label" :for="'o-ist-s' + n">Sesudah pelajaran ke</label><input :id="'o-ist-s' + n" type="number" min="1" class="input" x-model.number="i.setelah"></div>
                                                    <div><label class="label" :for="'o-ist-m' + n">Lamanya (menit)</label><input :id="'o-ist-m' + n" type="number" min="0" max="120" class="input" x-model.number="i.menit"></div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">Isi lamanya 0 bila istirahat itu tidak ada.</p>

                                    <p class="mt-4 rounded-xl bg-primary-soft px-3 py-2 text-sm" x-show="perkiraanPulang" role="status">Dengan isian ini: masuk <strong x-text="oto.jam_masuk"></strong>, selesai <strong x-text="perkiraanPulang"></strong>.</p>
                                    <button type="button" class="btn btn-primary btn-sm mt-3" :disabled="membuat" @click="buatOtomatis()"><i class="bi bi-lightning-charge"></i> Buat baris jam</button>
                                    <span class="ml-2 text-xs text-slate-500">Baris yang sudah ada di bawah akan diganti. Hasilnya masih bisa diedit.</span>
                                </details>

                                {{-- Baris jam --}}
                                <div>
                                    <p class="label">Baris jam</p>
                                    <div class="overflow-x-auto rounded-2xl border border-slate-100">
                                        <table class="w-full border-collapse text-sm">
                                            <thead><tr class="bg-slate-50 text-left text-xs font-bold tracking-wide text-slate-500 uppercase"><th class="px-3 py-2">Jenis</th><th class="px-3 py-2">Jam ke</th><th class="px-3 py-2">Label</th><th class="px-3 py-2">Mulai</th><th class="px-3 py-2">Selesai</th><th class="px-3 py-2"></th></tr></thead>
                                            <tbody>
                                                <template x-for="(s, n) in form.slots" :key="n">
                                                    <tr class="border-t border-slate-100" :class="s.jenis !== 'pelajaran' ? 'bg-slate-50' : ''">
                                                        <td class="min-w-40 px-2 py-1.5"><select class="select !py-1.5" x-model="s.jenis" :disabled="tertutup"><option value="pelajaran">Pelajaran</option><option value="istirahat">Istirahat</option><option value="kegiatan">Upacara / kegiatan</option></select></td>
                                                        <td class="px-3 py-1.5 font-display font-bold text-primary" x-text="jamKe(n) ?? '-'"></td>
                                                        <td class="px-2 py-1.5"><input class="input !py-1.5" x-model="s.label" maxlength="60" :placeholder="s.jenis === 'pelajaran' ? 'Jam ke-' + jamKe(n) : ''" :disabled="tertutup"></td>
                                                        <td class="px-2 py-1.5"><input type="time" class="input !py-1.5" x-model="s.mulai" @change="isiSelesai(s)" :class="galatBaris[n] ? 'is-invalid' : ''" :disabled="tertutup"></td>
                                                        <td class="px-2 py-1.5"><input type="time" class="input !py-1.5" x-model="s.selesai" @change="s.otomatis = false" :class="galatBaris[n] ? 'is-invalid' : ''" :disabled="tertutup"></td>
                                                        <td class="px-2 py-1.5 text-right"><button type="button" class="btn btn-ghost btn-sm" x-show="!tertutup" @click="form.slots.splice(n, 1)" aria-label="Hapus baris"><i class="bi bi-trash text-red-500"></i></button></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-2 flex flex-wrap gap-2" x-show="!tertutup">
                                        <button type="button" class="btn btn-outline btn-sm" @click="tambahBaris()"><i class="bi bi-plus-lg"></i> Tambah baris</button>
                                        <button type="button" class="btn btn-ghost btn-sm" @click="urutkan()"><i class="bi bi-sort-down"></i> Urutkan menurut jam mulai</button>
                                    </div>
                                    <p x-show="galat" x-cloak class="field-error mt-2" x-text="galat" role="alert"></p>
                                </div>
                            </div>
                            <div class="card-footer flex flex-wrap items-center justify-between gap-2" x-show="!tertutup">
                                <button type="button" class="btn btn-ghost text-red-600" x-show="form.id" @click="hapus()"><i class="bi bi-trash"></i> Hapus template</button>
                                <span x-show="!form.id"></span>
                                <button type="submit" class="btn btn-primary" :disabled="menyimpan"><i class="bi bi-check2-circle"></i> <span x-text="menyimpan ? 'Menyimpan...' : 'Simpan template'"></span></button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('jamPelajaran', (cfg) => ({
            templates: cfg.templates, hari: cfg.hari, tertutup: cfg.tertutup,
            aktif: false, form: { id: null, nama: '', hari: [], slots: [] }, galat: '', galatBaris: {},
            oto: { jam_masuk: cfg.bawaan.jam_masuk, durasi: cfg.bawaan.durasi, jumlah_jam: 8, kegiatan_menit: 0, istirahat: [{ setelah: 3, menit: 15 }, { setelah: 6, menit: 30 }] },
            menyimpan: false, membuat: false, menyalin: false,

            // perkiraan jam selesai dari isian otomatis (aturan yang sama dengan server); kosong bila isian belum lengkap
            get perkiraanPulang() {
                const o = this.oto, jumlah = Number(o.jumlah_jam), durasi = Number(o.durasi);
                if (!o.jam_masuk || !(jumlah > 0) || !(durasi > 0)) return '';
                const istirahat = {};
                o.istirahat.forEach((i) => { if (i.menit > 0 && i.setelah >= 1 && i.setelah < jumlah) istirahat[i.setelah] = Number(i.menit); });
                const [jam, menit] = o.jam_masuk.split(':').map(Number);
                const total = jam * 60 + menit + (Number(o.kegiatan_menit) || 0) + jumlah * durasi + Object.values(istirahat).reduce((a, m) => a + m, 0);
                return total < 24 * 60 ? [Math.floor(total / 60), total % 60].map((v) => String(v).padStart(2, '0')).join(':') : '';
            },

            get terpakai() { const p = {}; this.templates.filter((t) => t.id !== this.form.id).forEach((t) => t.hari.forEach((h) => { p[h] = t.nama; })); return p; },
            jamKe(n) { if (this.form.slots[n]?.jenis !== 'pelajaran') return null; return this.form.slots.slice(0, n + 1).filter((s) => s.jenis === 'pelajaran').length; },

            baru() { this.aktif = true; this.galat = ''; this.galatBaris = {}; this.form = { id: null, nama: '', hari: [], slots: [] }; },
            ubah(t) { this.aktif = true; this.galat = ''; this.galatBaris = {}; this.form = JSON.parse(JSON.stringify({ id: t.id, nama: t.nama, hari: t.hari, slots: t.slots.map(({ jenis, label, mulai, selesai }) => ({ jenis, label, mulai, selesai })) })); },
            tambahBaris() {
                const akhir = this.form.slots[this.form.slots.length - 1];
                const baris = { jenis: 'pelajaran', label: '', mulai: akhir?.selesai || cfg.bawaan.jam_masuk, selesai: '' };
                this.isiSelesai(baris);
                this.form.slots.push(baris);
            },
            // Selesai = Mulai + 1 JP untuk baris pelajaran; berhenti mengikuti begitu admin mengisi Selesai sendiri.
            isiSelesai(s) {
                if (s.jenis !== 'pelajaran' || !s.mulai || (s.selesai && !s.otomatis && s.selesai > s.mulai)) return;
                const [jam, menit] = s.mulai.split(':').map(Number);
                const total = jam * 60 + menit + (Number(this.oto.durasi) || cfg.bawaan.durasi);
                if (total >= 24 * 60) return;
                s.selesai = [Math.floor(total / 60), total % 60].map((v) => String(v).padStart(2, '0')).join(':');
                s.otomatis = true;
            },
            urutkan() { this.form.slots.sort((a, b) => (a.mulai || '').localeCompare(b.mulai || '')); },

            async panggil(url, badan, metode = 'POST') {
                const res = await fetch(url, { method: metode, headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: metode === 'DELETE' ? undefined : JSON.stringify(badan) });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) { const e = new Error(json.errors ? Object.values(json.errors)[0][0] : (json.message || 'Terjadi kesalahan.')); e.errors = json.errors || {}; throw e; }
                return json;
            },
            tampilkanGalat(e) {
                this.galat = e.message; this.galatBaris = {};
                Object.keys(e.errors || {}).forEach((k) => { const m = k.match(/^slots\.(\d+)\./); if (m) this.galatBaris[m[1]] = true; });
            },

            async buatOtomatis() {
                this.membuat = true; this.galat = '';
                try { const j = await this.panggil(cfg.url.otomatis, this.oto); this.form.slots = j.slots; }
                catch (e) { this.tampilkanGalat(e); window.toast(e.message, 'error'); } finally { this.membuat = false; }
            },
            async simpan() {
                this.menyimpan = true; this.galat = ''; this.galatBaris = {};
                const badan = { tahun_ajaran_id: cfg.tahun, nama: this.form.nama, hari: this.form.hari, slots: this.form.slots };
                try {
                    const j = await this.panggil(this.form.id ? cfg.url.ubah.replace(':id', this.form.id) : cfg.url.simpan, badan, this.form.id ? 'PUT' : 'POST');
                    this.templates = j.templates; window.toast(j.message);
                    const dipilih = this.form.id ? this.templates.find((t) => t.id === this.form.id) : this.templates[this.templates.length - 1];
                    if (dipilih) this.ubah(dipilih);
                } catch (e) { this.tampilkanGalat(e); window.toast(e.message, 'error'); } finally { this.menyimpan = false; }
            },
            async hapus() {
                if (!confirm('Hapus template ini?')) return;
                try { const j = await this.panggil(cfg.url.ubah.replace(':id', this.form.id), {}, 'DELETE'); this.templates = j.templates; this.aktif = false; window.toast(j.message); }
                catch (e) { window.toast(e.message, 'error'); }
            },
            async salin() {
                this.menyalin = true;
                try { const j = await this.panggil(cfg.url.salin, { tahun_ajaran_id: cfg.tahun }); this.templates = j.templates; window.toast(j.message); }
                catch (e) { window.toast(e.message, 'error'); } finally { this.menyalin = false; }
            },
        }));
    });
</script>
@endpush
