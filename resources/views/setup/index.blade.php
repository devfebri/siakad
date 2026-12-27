@extends('layouts.admin')

@section('title', 'Pengaturan Awal')

@php
    $nomor = 0;
    $berikut = collect($langkah)->search(fn($l) => !$l['selesai']);
@endphp

@section('content')
    <x-admin.page-header title="Pengaturan Awal"
        subtitle="Lima langkah agar sekolah Anda siap dipakai. Urutan boleh dilewati, dan setiap langkah bisa diulang kapan saja." />
    <div class="mb-6 card p-5">
        <ol class="grid gap-3 sm:grid-cols-5">
            @foreach ($langkah as $kunci => $l)
                @php $nomor++; @endphp
                <li>
                    <a href="#langkah-{{ $kunci }}"
                        class="flex items-center gap-3 rounded-xl border p-3 no-underline {{ $l['selesai'] ? 'border-emerald-200 bg-emerald-50' : ($kunci === $berikut ? 'border-primary bg-primary-soft' : 'border-slate-100') }}">
                        <span
                            class="grid size-8 shrink-0 place-items-center rounded-full text-sm font-bold {{ $l['selesai'] ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-600' }}">
                            @if ($l['selesai'])
                                <i class="bi bi-check-lg"></i>@else{{ $nomor }}
                            @endif
                        </span>
                        <span class="text-sm font-semibold text-ink">{{ $l['judul'] }}</span>
                    </a>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="space-y-6">
        {{-- 1. Identitas --}}
        <form id="langkah-identitas" data-ajax-form data-method="PUT" novalidate
            action="{{ route('admin/setup.identitas') }}" class="card">
            <div class="card-header">1. Identitas sekolah @if ($langkah['identitas']['selesai'])
                    <span class="badge badge-success">Selesai</span>
                @endif
            </div>
            <div class="grid gap-3 p-5 sm:grid-cols-2">
                <div><label class="label" for="s_nama">Nama sekolah</label><input id="s_nama" name="nama_sekolah"
                        value="{{ \App\Setting::get('nama_sekolah') }}" class="input" maxlength="150" required></div>
                <div><label class="label" for="s_singkat">Nama singkat</label><input id="s_singkat" name="nama_singkat"
                        value="{{ \App\Setting::get('nama_singkat') }}" class="input" maxlength="40" required></div>
                <div><label class="label" for="s_npsn">NPSN <span
                            class="font-normal text-slate-400">(opsional)</span></label><input id="s_npsn" name="npsn"
                        value="{{ \App\Setting::get('npsn') }}" class="input" maxlength="20"></div>
                <div><label class="label" for="s_telp">Telepon <span
                            class="font-normal text-slate-400">(opsional)</span></label><input id="s_telp" name="telepon"
                        value="{{ \App\Setting::get('telepon') }}" class="input" maxlength="40"></div>
                <div class="sm:col-span-2"><label class="label" for="s_alamat">Alamat <span
                            class="font-normal text-slate-400">(opsional)</span></label><input id="s_alamat" name="alamat"
                        value="{{ \App\Setting::get('alamat') }}" class="input" maxlength="500"></div>
                <p class="text-xs text-slate-500 sm:col-span-2">Logo, warna, dan konten beranda diatur di menu <a
                        href="{{ route('admin/pengaturan') }}">Pengaturan</a>.</p>
            </div>
            <div class="flex justify-end border-t border-slate-100 px-5 py-3"><button type="submit"
                    class="btn btn-primary btn-sm"><i class="bi bi-check2"></i> Simpan</button></div>
        </form>

        {{-- 2. Tahun ajaran --}}
        <form id="langkah-akademik" data-ajax-form novalidate action="{{ route('admin/setup.akademik') }}"
            data-method="PUT" class="card">
            <div class="card-header">2. Tahun ajaran & semester @if ($langkah['akademik']['selesai'])
                    <span class="badge badge-success">{{ $akademik['label'] }}</span>
                @endif
            </div>
            <div class="grid gap-3 p-5 sm:grid-cols-3">
                <div><label class="label" for="a_ta">Tahun ajaran</label><input id="a_ta" name="tahun_ajaran"
                        value="{{ $akademik['tahun_ajaran'] }}" class="input" maxlength="9" placeholder="2026/2027"
                        required></div>
                <div><label class="label" for="a_sm">Semester aktif</label><select id="a_sm" name="semester"
                        class="select">
                        @foreach (\App\Semester::JENIS as $j)
                            <option @selected($akademik['semester'] === $j)>{{ $j }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="label" for="a_kkm">KKM (Kriteria Ketuntasan Minimal)</label><input id="a_kkm"
                        type="number" name="kkm" min="0" max="100" value="{{ $akademik['kkm'] }}"
                        class="input" required></div>
                <p class="text-xs text-slate-500 sm:col-span-3">Tanggal semester dan bobot nilai bisa diubah di menu <a
                        href="{{ route('admin/tahun-ajaran') }}">Tahun Ajaran</a>.</p>
            </div>
            <div class="flex justify-end border-t border-slate-100 px-5 py-3"><button type="submit"
                    class="btn btn-primary btn-sm"><i class="bi bi-check2"></i> Simpan & aktifkan</button></div>
        </form>

        {{-- 3. Mapel dan rombel --}}
        <div id="langkah-struktur" class="card" x-data="struktur({ ada: @js($mapelAda), tingkat: @js($tingkatOpsi) })">
            <div class="card-header">3. Mata pelajaran & rombel @if ($langkah['struktur']['selesai'])<span class="badge badge-success">{{ $jumlah['mapel'] }} mapel · {{ $jumlah['rombel'] }} rombel</span>@endif</div>

            @if ($tahunLain->isNotEmpty())
                <form data-ajax-form novalidate action="{{ route('admin/setup.salin-rombel') }}" class="flex flex-wrap items-end gap-3 border-b border-slate-100 bg-primary-soft/50 px-5 py-4">
                    <div class="min-w-48 flex-1">
                        <label class="label" for="salin_ta"><i class="bi bi-clock-history"></i> Pakai data tahun sebelumnya</label>
                        <select id="salin_ta" name="tahun_ajaran_id" class="select">
                            @foreach ($tahunLain as $t)<option value="{{ $t->id }}">TA {{ $t->nama }} ({{ $t->rombel_count }} rombel)</option>@endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-accent btn-sm"><i class="bi bi-files"></i> Salin rombel ke tahun aktif</button>
                    <p class="w-full text-xs text-slate-500">Nama dan tingkat rombel disalin; yang namanya sudah ada dilewati. Mata pelajaran tidak perlu disalin karena dipakai bersama semua tahun ajaran.</p>
                </form>
            @endif

            <form data-ajax-form novalidate action="{{ route('admin/setup.struktur') }}">
                <div class="space-y-6 p-5">
                    {{-- Mata pelajaran --}}
                    <div>
                        <p class="label">Mata pelajaran @if ($jenjang)<span class="font-normal text-slate-400">· saran untuk {{ $jenjang }}</span>@endif</p>
                        <p class="mb-3 text-xs text-slate-500">Klik untuk memilih mata pelajaran yang dipakai sekolah Anda. Yang berwarna hijau sudah ada.</p>
                        @foreach ($standar as $kelompok => $daftar)
                            <div class="mb-3">
                                <div class="mb-1 flex items-center gap-3">
                                    <span class="text-xs font-bold tracking-wider text-slate-500 uppercase">{{ $kelompok }}</span>
                                    <button type="button" class="text-xs font-semibold text-primary" @click="semua(@js($daftar))">Pilih semua</button>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($daftar as $n)
                                        <button type="button" @click="toggle(@js($n))" :disabled="sudah(@js($n))"
                                                class="rounded-full border px-3 py-1 text-sm font-medium transition"
                                                :class="sudah(@js($n)) ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : (pilih(@js($n)) ? 'border-primary bg-primary text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-primary/50')">
                                            <i class="bi" :class="sudah(@js($n)) ? 'bi-check-all' : (pilih(@js($n)) ? 'bi-check2' : 'bi-plus')"></i> {{ $n }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                        <label class="label mt-4" for="st_mapel">Daftar yang akan ditambahkan <span class="font-normal text-slate-400">(satu per baris, boleh diketik atau diubah)</span></label>
                        <textarea id="st_mapel" name="mapel" rows="4" class="textarea" x-model="mapelTeks" placeholder="Pilih di atas, atau ketik nama mata pelajaran lain di sini"></textarea>
                    </div>

                    {{-- Rombel --}}
                    <div>
                        <p class="label">Rombel (kelas) tahun ajaran aktif</p>
                        <p class="mb-3 text-xs text-slate-500">Isi jumlah kelas di tiap tingkat, lalu tekan <strong>Buat daftar kelas</strong>. Tidak perlu mengetik satu per satu.</p>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <div class="flex flex-wrap items-end gap-3">
                                <template x-for="t in tingkat" :key="t">
                                    <div class="w-24">
                                        <label class="label" :for="'jt' + t" x-text="'Tingkat ' + t"></label>
                                        <input :id="'jt' + t" type="number" min="0" max="26" class="input" x-model.number="jumlah[t]" placeholder="0">
                                    </div>
                                </template>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Jumlah kelas per tingkat{{ $adaPeminatan ? ' (per peminatan bila diisi)' : '' }}. Biarkan 0 untuk tingkat yang tidak ada.</p>
                            <div class="mt-3 flex flex-wrap items-end gap-3">
                                <div>
                                    <label class="label" for="gaya">Gaya nama</label>
                                    <select id="gaya" class="select !w-auto" x-model="gaya"><option value="romawi">VII A, VII B</option><option value="angka">7A, 7B</option></select>
                                </div>
                                @if ($adaPeminatan)
                                    <div class="min-w-48 flex-1">
                                        <label class="label" for="pem">Peminatan <span class="font-normal text-slate-400">(opsional, pisahkan koma)</span></label>
                                        <input id="pem" class="input" x-model="peminatan" placeholder="IPA, IPS">
                                    </div>
                                @endif
                                <button type="button" class="btn btn-soft btn-sm" @click="buatRombel()"><i class="bi bi-magic"></i> Buat daftar kelas</button>
                            </div>
                        </div>
                        <label class="label mt-4" for="st_rombel">Daftar kelas yang akan ditambahkan <span class="font-normal text-slate-400">(satu per baris, boleh diubah)</span></label>
                        <textarea id="st_rombel" name="rombel" rows="4" class="textarea" x-model="rombelTeks" placeholder="Hasil &quot;Buat daftar kelas&quot; muncul di sini"></textarea>
                        <p class="mt-1 text-xs text-slate-500"><span x-text="baris(rombelTeks).length"></span> kelas · nama yang sudah ada dilewati. Wali kelas dan anggota rombel diatur di menu Kelas &amp; Jadwal.</p>
                    </div>
                </div>
                <div class="flex justify-end border-t border-slate-100 px-5 py-3"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambahkan</button></div>
            </form>
        </div>

        {{-- 4 & 5. Impor --}}
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach (['guru' => ['4', 'Data guru', 'person-workspace'], 'siswa' => ['5', 'Data siswa', 'mortarboard']] as $kunci => [$no, $judul, $ikon])
                <div id="langkah-{{ $kunci }}" class="card">
                    <div class="card-header">{{ $no }}. {{ $judul }} @if ($langkah[$kunci]['selesai'])
                            <span class="badge badge-success">{{ $jumlah[$kunci] }} data</span>
                        @endif
                    </div>
                    <div class="space-y-3 p-5 text-sm text-slate-600">
                        <p>Impor dari Excel memakai template, atau tambah satu per satu di menu <a
                                href="{{ route('admin/' . $kunci) }}">Data {{ ucfirst($kunci) }}</a>.</p>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('admin/impor.template', $kunci) }}" class="btn btn-outline btn-sm"><i
                                    class="bi bi-download"></i> Unduh template</a>
                            <a href="{{ route('admin/impor') }}" class="btn btn-primary btn-sm"><i
                                    class="bi bi-upload"></i> Impor {{ $kunci }}</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @include('penjadwalan._langkah', [
            'judul' => 'Lanjutan: penjadwalan pelajaran',
            'langkah' => $langkahJadwal,
            'catatan' =>
                'Tidak termasuk lima langkah di atas. Kerjakan setelah guru, siswa, dan rombel siap; urutannya dari atas ke bawah.',
            'nomorAwal' => 1,
        ])

        <div class="card flex flex-wrap items-center justify-between gap-3 p-5">
            <p class="text-sm text-slate-600">
                {{ $selesai ? 'Pengaturan awal sudah ditandai selesai.' : ($tuntas ? 'Semua langkah sudah terisi. Tandai selesai agar pengingat di dashboard hilang.' : 'Anda bisa menandai selesai kapan saja, walau ada langkah yang dilewati.') }}
            </p>
            @unless ($selesai)
                <form data-ajax-form action="{{ route('admin/setup.selesai') }}"><button type="submit"
                        class="btn btn-accent"><i class="bi bi-flag"></i> Tandai selesai</button></form>
            @endunless
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        const ROMAWI = [[12, 'XII'], [11, 'XI'], [10, 'X'], [9, 'IX'], [8, 'VIII'], [7, 'VII'], [6, 'VI'], [5, 'V'], [4, 'IV'], [3, 'III'], [2, 'II'], [1, 'I']];
        Alpine.data('struktur', (cfg) => ({
            mapelTeks: '', rombelTeks: '', gaya: 'romawi', peminatan: '',
            jumlah: Object.fromEntries(cfg.tingkat.map((t) => [t, ''])),

            baris(teks) { return teks.split(/\r?\n/).map((x) => x.trim()).filter(Boolean); },
            sudah(n) { return cfg.ada.includes(n.toLowerCase()); },
            pilih(n) { return this.baris(this.mapelTeks).some((x) => x.toLowerCase() === n.toLowerCase()); },
            toggle(n) {
                const b = this.baris(this.mapelTeks);
                this.mapelTeks = (this.pilih(n) ? b.filter((x) => x.toLowerCase() !== n.toLowerCase()) : [...b, n]).join('\n');
            },
            semua(daftar) {
                const b = this.baris(this.mapelTeks);
                daftar.filter((n) => !this.sudah(n) && !this.pilih(n)).forEach((n) => b.push(n));
                this.mapelTeks = b.join('\n');
            },
            buatRombel() {
                const nama = [];
                const peminatan = this.peminatan.split(',').map((x) => x.trim()).filter(Boolean);
                for (const t of cfg.tingkat) {
                    const n = Math.min(26, Number(this.jumlah[t]) || 0);
                    if (n < 1) continue;
                    const awal = this.gaya === 'romawi' ? ROMAWI.find(([angka]) => angka === t)?.[1] ?? String(t) : String(t);
                    if (peminatan.length) {
                        peminatan.forEach((p) => { for (let i = 1; i <= n; i++) nama.push(`${awal} ${p} ${i}`); });
                    } else {
                        for (let i = 0; i < n; i++) nama.push(this.gaya === 'romawi' ? `${awal} ${String.fromCharCode(65 + i)}` : `${awal}${String.fromCharCode(65 + i)}`);
                    }
                }
                if (!nama.length) { window.toast('Isi jumlah kelas di sedikitnya satu tingkat.', 'error'); return; }
                const ada = new Set(this.baris(this.rombelTeks).map((x) => x.toLowerCase()));
                this.rombelTeks = [...this.baris(this.rombelTeks), ...nama.filter((x) => !ada.has(x.toLowerCase()))].join('\n');
            },
        }));
    });
</script>
@endpush
