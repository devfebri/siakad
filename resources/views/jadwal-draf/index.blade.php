@extends('layouts.admin')

@section('title', 'Susun Jadwal')

@section('content')
    @php
        $p = auth()->user()->panel;
        $tautan = fn ($url, $teks) => $tulis ? '<a href="'.e($url).'">'.e($teks).'</a>' : e($teks);
    @endphp
    @include('penjadwalan._tab')
    <x-admin.page-header title="Susun Jadwal" subtitle="{{ $tulis ? 'Isi jadwal pelajaran per rombel dari daftar tugas mengajar. Ini masih draf: jadwal baru berlaku setelah diterbitkan.' : 'Jadwal pelajaran per rombel dan per guru, beserta kelengkapannya.' }}">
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
    @elseif ($rombel->isEmpty())
        <p class="card py-12 text-center text-sm text-slate-500">Belum ada rombel di tahun ajaran ini. Buat dulu di menu {!! $tautan(route('admin/kelas'), 'Kelas & Jadwal') !!}.</p>
    @elseif (collect($hari)->every(fn ($h) => $h['slots'] === null))
        <div class="card p-8 text-center">
            <i class="bi bi-alarm text-4xl text-slate-300"></i>
            <p class="mt-2 font-semibold">Belum ada jam pelajaran.</p>
            <p class="mt-1 text-sm text-slate-500">Buat dulu template bel dan pasang ke hari sekolah di menu {!! $tautan(route('admin/jam-pelajaran', ['ta' => $semester->tahun_ajaran_id]), 'Jam Pelajaran') !!}.</p>
        </div>
    @else
        <div x-data="susunJadwal(@js([
                'semester' => $semester->id, 'hari' => $hari, 'rombel' => $rombel, 'guru' => $guru, 'tulis' => $tulis, 'tertutup' => $tertutup, 'maksJpHari' => $maksJpHari,
                'tabAwal' => request('tab') === 'terbit' && $tulis ? 'terbit' : 'rombel',
                'url' => [
                    'rombel' => route($p.'/susun-jadwal.rombel'), 'guru' => route($p.'/susun-jadwal.guru'), 'ringkasan' => route($p.'/susun-jadwal.ringkasan'),
                ] + ($tulis ? [
                    'periksa' => route('admin/susun-jadwal.periksa'), 'simpan' => route('admin/susun-jadwal.store'), 'ubah' => url('admin/susun-jadwal/:id'),
                    'ketersediaan' => route('admin/susun-jadwal.ketersediaan'), 'hapusKetersediaan' => url('admin/susun-jadwal/ketersediaan/:id'), 'terbit' => route('admin/susun-jadwal.terbit'), 'dariLama' => route('admin/susun-jadwal.dari-lama'),
                ] : []),
                'tanggalBawaan' => \App\Support\JadwalTerbitService::tanggalBawaan($semester)->toDateString(),
            ]))" @keydown.escape.window="modal.buka = false">

            <template x-if="tertutup"><p class="mb-4 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status"><i class="bi bi-lock-fill"></i> Tahun ajaran ini sudah ditutup (baca-saja).</p></template>

            <nav class="mb-5 flex flex-wrap gap-2" role="tablist" aria-label="Tampilan jadwal">
                <button type="button" role="tab" class="btn btn-sm" :class="tab === 'rombel' ? 'btn-primary' : 'btn-outline'" @click="tab = 'rombel'"><i class="bi bi-door-open"></i> Per rombel</button>
                <button type="button" role="tab" class="btn btn-sm" :class="tab === 'guru' ? 'btn-primary' : 'btn-outline'" @click="tab = 'guru'; if (guruId) muatGuru()"><i class="bi bi-person-workspace"></i> Per guru</button>
                <button type="button" role="tab" class="btn btn-sm" :class="tab === 'ringkasan' ? 'btn-primary' : 'btn-outline'" @click="tab = 'ringkasan'; muatRingkasan()"><i class="bi bi-list-check"></i> Kelengkapan</button>
                @if ($tulis)
                    <button type="button" role="tab" class="btn btn-sm" :class="tab === 'terbit' ? 'btn-accent' : 'btn-outline'" @click="tab = 'terbit'; muatTerbit()"><i class="bi bi-send-check"></i> Terbitkan</button>
                @endif
            </nav>

            {{-- ================================================= per rombel --}}
            <div x-show="tab === 'rombel'">
                <div class="grid gap-6 xl:grid-cols-4">
                    <div class="xl:col-span-3">
                        <div class="card">
                            <div class="card-header flex-wrap gap-2">
                                <span class="flex items-center gap-2">Rombel
                                    <select class="select !w-auto !py-1.5" x-model.number="rombelId" @change="muatRombel()" aria-label="Pilih rombel">
                                        <option value="">- pilih rombel -</option>
                                        <template x-for="r in rombel" :key="r.id"><option :value="r.id" x-text="r.nama"></option></template>
                                    </select>
                                </span>
                                <span class="text-xs font-normal text-slate-500" x-show="rombelId"><span x-text="entries.reduce((j, e) => j + e.jp, 0)"></span> JP terjadwal</span>
                            </div>
                            <p x-show="!rombelId" class="py-14 text-center text-sm text-slate-500"><i class="bi bi-calendar3 text-3xl text-slate-300"></i><br>Pilih rombel untuk mulai menyusun jadwal.</p>
                            <div x-cloak x-show="rombelId" class="overflow-x-auto">
                                <table class="w-full min-w-[44rem] border-collapse text-xs">
                                    <thead><tr class="bg-primary text-white"><template x-for="h in hari" :key="h.no"><th class="min-w-36 px-2 py-2.5 text-left text-xs font-bold tracking-wide uppercase" x-text="h.nama"></th></template></tr></thead>
                                    <tbody>
                                        <template x-for="i in baris" :key="i">
                                            <tr class="align-top">
                                                <template x-for="h in hari" :key="h.no">
                                                    <td class="border border-slate-100 p-1" :class="!h.slots ? 'bg-slate-50' : ''">
                                                        <template x-if="!h.slots && i === 0"><p class="p-2 text-slate-400">Belum ada jam pelajaran untuk hari ini.</p></template>
                                                        <template x-if="h.slots && h.slots[i - 1] && h.slots[i - 1].jenis !== 'pelajaran'">
                                                            <div class="rounded-lg bg-slate-100 px-2 py-1.5 text-center text-slate-500"><span class="font-semibold" x-text="h.slots[i - 1].label"></span> <span x-text="h.slots[i - 1].mulai + '–' + h.slots[i - 1].selesai"></span></div>
                                                        </template>
                                                        <template x-if="h.slots && h.slots[i - 1] && h.slots[i - 1].jenis === 'pelajaran'">
                                                            <div>
                                                                <template x-if="!entriDi(h.no, h.slots[i - 1].jam_ke)">
                                                                    <button type="button" :disabled="!tulis || tertutup" @click="bukaModal(h.no, h.slots[i - 1].jam_ke)" class="flex w-full cursor-pointer items-center justify-between gap-1 rounded-lg border border-dashed border-slate-200 bg-white px-2 py-2 text-left text-slate-400 transition hover:border-primary hover:bg-primary-soft hover:text-primary disabled:cursor-default">
                                                                        <span><span class="font-semibold" x-text="'Jam ' + h.slots[i - 1].jam_ke"></span> <span x-text="h.slots[i - 1].mulai + '–' + h.slots[i - 1].selesai"></span></span>
                                                                        <i class="bi bi-plus-lg" x-show="tulis && !tertutup"></i>
                                                                    </button>
                                                                </template>
                                                                <template x-if="entriDi(h.no, h.slots[i - 1].jam_ke) && entriDi(h.no, h.slots[i - 1].jam_ke).jam_ke_mulai === h.slots[i - 1].jam_ke">
                                                                    <button type="button" @click="bukaModal(h.no, h.slots[i - 1].jam_ke, entriDi(h.no, h.slots[i - 1].jam_ke))" :disabled="!tulis || tertutup" class="w-full cursor-pointer rounded-lg border-0 px-2 py-1.5 text-left transition hover:brightness-95 disabled:cursor-default" :class="warna(entriDi(h.no, h.slots[i - 1].jam_ke).mapel_id)">
                                                                        <span class="block font-bold" x-text="entriDi(h.no, h.slots[i - 1].jam_ke).mapel"></span>
                                                                        <span class="block opacity-80" x-text="entriDi(h.no, h.slots[i - 1].jam_ke).guru || 'belum ada guru'"></span>
                                                                        <span class="mt-0.5 block text-[0.65rem] opacity-70"><span x-text="entriDi(h.no, h.slots[i - 1].jam_ke).mulai + '–' + entriDi(h.no, h.slots[i - 1].jam_ke).selesai"></span> · <span x-text="entriDi(h.no, h.slots[i - 1].jam_ke).jp"></span> JP<span x-show="entriDi(h.no, h.slots[i - 1].jam_ke).ruang"> · <span x-text="entriDi(h.no, h.slots[i - 1].jam_ke).ruang"></span></span></span>
                                                                    </button>
                                                                </template>
                                                                <template x-if="entriDi(h.no, h.slots[i - 1].jam_ke) && entriDi(h.no, h.slots[i - 1].jam_ke).jam_ke_mulai !== h.slots[i - 1].jam_ke">
                                                                    <div class="rounded-lg px-2 py-1.5 text-center text-[0.65rem] opacity-70" :class="warna(entriDi(h.no, h.slots[i - 1].jam_ke).mapel_id)">↳ lanjutan <span x-text="entriDi(h.no, h.slots[i - 1].jam_ke).mapel"></span></div>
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
                        </div>
                    </div>

                    <aside class="xl:col-span-1" x-cloak x-show="rombelId">
                        <div class="card xl:sticky xl:top-20">
                            <div class="card-header">Sisa JP tugas mengajar</div>
                            <ul class="divide-y divide-slate-100 p-2">
                                <template x-for="t in tugas" :key="t.id">
                                    <li class="px-3 py-2.5">
                                        <div class="flex items-start justify-between gap-2">
                                            <span class="min-w-0"><span class="block truncate text-sm font-semibold" x-text="t.mapel"></span><span class="block truncate text-xs" :class="t.guru ? 'text-slate-500' : 'text-amber-700'" x-text="t.guru || 'belum ada guru'"></span></span>
                                            <span class="badge shrink-0" :class="t.sisa === 0 ? 'badge-success' : (t.sisa < 0 ? 'badge-danger' : 'badge-warning')" x-text="t.sisa === 0 ? 'Penuh' : (t.sisa < 0 ? 'Lebih ' + (-t.sisa) : 'Sisa ' + t.sisa)"></span>
                                        </div>
                                        <p class="mt-0.5 text-[0.7rem] text-slate-400"><span x-text="t.terjadwal"></span> dari <span x-text="t.jp"></span> JP terjadwal</p>
                                    </li>
                                </template>
                                <li x-show="tugas.length === 0" class="px-3 py-6 text-center text-sm text-slate-500">Belum ada tugas mengajar untuk rombel ini. Isi dulu di menu {!! $tautan(route('admin/tugas-mengajar', ['semester' => $semester->id]), 'Tugas Mengajar') !!}.</li>
                            </ul>
                        </div>
                    </aside>
                </div>
            </div>

            {{-- ================================================= per guru --}}
            <div x-cloak x-show="tab === 'guru'">
                <div class="grid gap-6 xl:grid-cols-4">
                    <div class="xl:col-span-3">
                        <div class="card">
                            <div class="card-header flex-wrap gap-2">
                                <span class="flex items-center gap-2">Guru
                                    <select class="select !w-auto !py-1.5" x-model.number="guruId" @change="muatGuru()" aria-label="Pilih guru">
                                        <option value="">- pilih guru -</option>
                                        <template x-for="g in guru" :key="g.id"><option :value="g.id" x-text="g.nama_guru"></option></template>
                                    </select>
                                </span>
                                <span class="text-xs font-normal text-slate-500" x-show="guruId">Terjadwal <strong x-text="dataGuru.jp_terjadwal"></strong> dari <strong x-text="dataGuru.jp_ditugaskan"></strong> JP ditugaskan</span>
                            </div>
                            <p x-show="!guruId" class="py-14 text-center text-sm text-slate-500"><i class="bi bi-person-workspace text-3xl text-slate-300"></i><br>Pilih guru untuk melihat jadwal mingguannya di semua rombel.</p>
                            <div x-cloak x-show="guruId" class="overflow-x-auto">
                                <table class="w-full min-w-[44rem] border-collapse text-xs">
                                    <thead><tr class="bg-primary text-white"><template x-for="h in hari" :key="h.no"><th class="min-w-36 px-2 py-2.5 text-left text-xs font-bold tracking-wide uppercase" x-text="h.nama"></th></template></tr></thead>
                                    <tbody>
                                        <template x-for="i in baris" :key="i">
                                            <tr class="align-top">
                                                <template x-for="h in hari" :key="h.no">
                                                    <td class="border border-slate-100 p-1" :class="!h.slots ? 'bg-slate-50' : ''">
                                                        <template x-if="h.slots && h.slots[i - 1] && h.slots[i - 1].jenis !== 'pelajaran'"><div class="rounded-lg bg-slate-100 px-2 py-1.5 text-center text-slate-500" x-text="h.slots[i - 1].label + ' ' + h.slots[i - 1].mulai + '–' + h.slots[i - 1].selesai"></div></template>
                                                        <template x-if="h.slots && h.slots[i - 1] && h.slots[i - 1].jenis === 'pelajaran'">
                                                            <div>
                                                                <template x-if="entriGuruDi(h.no, h.slots[i - 1].jam_ke)">
                                                                    <div class="rounded-lg px-2 py-1.5" :class="warna(entriGuruDi(h.no, h.slots[i - 1].jam_ke).mapel_id)">
                                                                        <template x-if="entriGuruDi(h.no, h.slots[i - 1].jam_ke).jam_ke_mulai === h.slots[i - 1].jam_ke"><span><span class="block font-bold" x-text="entriGuruDi(h.no, h.slots[i - 1].jam_ke).mapel"></span><span class="block opacity-80" x-text="entriGuruDi(h.no, h.slots[i - 1].jam_ke).rombel"></span></span></template>
                                                                        <template x-if="entriGuruDi(h.no, h.slots[i - 1].jam_ke).jam_ke_mulai !== h.slots[i - 1].jam_ke"><span class="block text-center text-[0.65rem] opacity-70">↳ lanjutan</span></template>
                                                                    </div>
                                                                </template>
                                                                <template x-if="!entriGuruDi(h.no, h.slots[i - 1].jam_ke)">
                                                                    <div class="rounded-lg border px-2 py-2" :class="tidakBisa(h.no, h.slots[i - 1]) ? 'border-red-200 text-red-700' : 'border-dashed border-slate-100 text-slate-300'" :style="tidakBisa(h.no, h.slots[i - 1]) ? 'background-image: repeating-linear-gradient(45deg, #fee2e2, #fee2e2 4px, #fff 4px, #fff 8px)' : ''">
                                                                        <span x-text="'Jam ' + h.slots[i - 1].jam_ke"></span> <span x-text="h.slots[i - 1].mulai + '–' + h.slots[i - 1].selesai"></span>
                                                                        <span class="block font-semibold" x-show="tidakBisa(h.no, h.slots[i - 1])">tidak bisa mengajar</span>
                                                                    </div>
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
                        </div>
                    </div>

                    <aside class="xl:col-span-1" x-cloak x-show="guruId">
                        <div class="card xl:sticky xl:top-20">
                            <div class="card-header">Hari/jam tidak bisa mengajar</div>
                            <p class="px-5 pt-3 text-xs text-slate-500">Untuk guru yang juga mengajar di sekolah lain. Tampil sebagai sel bergaris merah dan memberi peringatan saat menyusun jadwal.</p>
                            <ul class="divide-y divide-slate-100 p-2">
                                <template x-for="k in dataGuru.ketersediaan" :key="k.id">
                                    <li class="flex items-start justify-between gap-2 px-3 py-2 text-sm">
                                        <span><span class="font-semibold" x-text="namaHari(k.hari) + ' ' + k.mulai + '–' + k.selesai"></span><span class="block text-xs text-slate-500" x-text="k.keterangan"></span></span>
                                        <button type="button" x-show="tulis && !tertutup" class="btn btn-ghost btn-sm" @click="hapusKetersediaan(k)" aria-label="Hapus"><i class="bi bi-trash text-red-500"></i></button>
                                    </li>
                                </template>
                                <li x-show="dataGuru.ketersediaan.length === 0" class="px-3 py-4 text-center text-sm text-slate-400">Belum ada.</li>
                            </ul>
                            <form x-show="tulis && !tertutup" class="space-y-2 border-t border-slate-100 p-4" @submit.prevent="tambahKetersediaan()">
                                <select class="select !py-1.5" x-model.number="formKet.hari" aria-label="Hari"><template x-for="h in hari" :key="h.no"><option :value="h.no" x-text="h.nama"></option></template></select>
                                <div class="grid grid-cols-2 gap-2"><input type="time" class="input !py-1.5" x-model="formKet.mulai" aria-label="Mulai" required><input type="time" class="input !py-1.5" x-model="formKet.selesai" aria-label="Selesai" required></div>
                                <input class="input !py-1.5" x-model="formKet.keterangan" maxlength="120" placeholder="Keterangan, mis. mengajar di SMPN 2">
                                <button type="submit" class="btn btn-soft btn-sm w-full"><i class="bi bi-plus-lg"></i> Tambah</button>
                            </form>
                        </div>
                    </aside>
                </div>
            </div>

            {{-- ================================================= kelengkapan --}}
            <div x-cloak x-show="tab === 'ringkasan'">
                <p x-show="memuatRingkasan" class="card py-10 text-center text-sm text-slate-500">Memuat...</p>
                <div x-show="!memuatRingkasan && ringkas" class="space-y-5">
                    <template x-if="ringkas && ringkas.bentrok.length > 0">
                        <div class="card">
                            <div class="card-header text-red-700"><span><i class="bi bi-exclamation-octagon-fill"></i> Bentrok (<span x-text="ringkas.bentrok.length"></span>): harus nol sebelum diterbitkan</span></div>
                            <ul class="list-disc space-y-1 p-5 pl-9 text-sm text-red-800"><template x-for="b in ringkas.bentrok" :key="b"><li x-text="b"></li></template></ul>
                        </div>
                    </template>
                    <p class="rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800" x-show="ringkas?.bentrok.length === 0"><i class="bi bi-check-circle-fill"></i> Tidak ada bentrok pada draf.</p>

                    <div class="card">
                        <div class="card-header">Kelengkapan per rombel</div>
                        <div class="overflow-x-auto p-2">
                            <table class="table-clean">
                                <thead><tr><th>Rombel</th><th>JP ditugaskan</th><th>JP terjadwal</th><th>Status</th><th>Yang belum lengkap</th></tr></thead>
                                <tbody>
                                    <template x-for="r in ringkas?.rombel ?? []" :key="r.id">
                                        <tr>
                                            <td class="font-semibold"><button type="button" class="cursor-pointer border-0 bg-transparent p-0 font-semibold text-primary hover:underline" @click="rombelId = r.id; tab = 'rombel'; muatRombel()" x-text="r.nama"></button></td>
                                            <td x-text="r.ditugaskan"></td><td x-text="r.terjadwal"></td>
                                            <td><span class="badge" :class="r.lengkap ? 'badge-success' : 'badge-warning'" x-text="r.lengkap ? 'Lengkap' : 'Belum lengkap'"></span></td>
                                            <td class="text-xs text-slate-600">
                                                <template x-for="s in r.sisa" :key="s.mapel"><span class="mr-2 inline-block"><span class="font-semibold" x-text="s.mapel"></span> <span x-text="s.sisa > 0 ? 'sisa ' + s.sisa + ' JP' : 'lebih ' + (-s.sisa) + ' JP'" :class="s.sisa > 0 ? 'text-amber-700' : 'text-red-700'"></span><span x-show="s.tanpa_guru" class="text-amber-700"> (tanpa guru)</span></span></template>
                                                <span x-show="r.sisa.length === 0" class="text-slate-400">-</span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ================================================= terbitkan --}}
            @if ($tulis)
            <div x-cloak x-show="tab === 'terbit'" class="grid gap-6 lg:grid-cols-3">
                <div class="space-y-5 lg:col-span-2">
                    <div class="card">
                        <div class="card-header">Terbitkan jadwal</div>
                        <div class="space-y-4 p-5">
                            <p class="text-sm text-slate-600">Draf baru berlaku setelah diterbitkan. Baris yang tidak berubah dibiarkan, yang berubah atau hilang <strong>tidak dihapus</strong> (hanya diakhiri sehari sebelum tanggal berlaku), sehingga riwayat presensi dan nilai tetap benar.</p>
                            <div class="max-w-xs">
                                <label for="t-tanggal" class="label">Berlaku mulai tanggal</label>
                                <input id="t-tanggal" type="date" class="input" x-model="terbit.tanggal" @change="muatTerbit()">
                            </div>
                            <p x-show="terbit.memuat" class="text-sm text-slate-500">Memeriksa draf...</p>
                            <template x-if="terbit.rencana">
                                <div class="space-y-3" aria-live="polite">
                                    <p x-show="terbit.rencana.tanggal_salah" class="rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-700"><i class="bi bi-x-octagon-fill"></i> <span x-text="terbit.rencana.tanggal_salah"></span></p>
                                    <p x-show="terbit.rencana.draf_kosong" class="rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-700"><i class="bi bi-x-octagon-fill"></i> Draf masih kosong. Isi dulu di tab Per rombel.</p>
                                    <div x-show="terbit.rencana.bentrok.length > 0" class="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">
                                        <p class="font-semibold"><i class="bi bi-x-octagon-fill"></i> <span x-text="terbit.rencana.bentrok.length"></span> bentrok harus diselesaikan dulu:</p>
                                        <ul class="mt-1 list-disc pl-5"><template x-for="b in terbit.rencana.bentrok.slice(0, 5)" :key="b"><li x-text="b"></li></template></ul>
                                    </div>
                                    <dl class="grid gap-3 sm:grid-cols-3">
                                        <div class="rounded-2xl bg-emerald-50 p-4 text-center"><dd class="font-display text-3xl font-extrabold text-emerald-700" x-text="terbit.rencana.ditambah"></dd><dt class="text-xs font-semibold text-emerald-800">Baris baru</dt></div>
                                        <div class="rounded-2xl bg-amber-50 p-4 text-center"><dd class="font-display text-3xl font-extrabold text-amber-700" x-text="terbit.rencana.diakhiri"></dd><dt class="text-xs font-semibold text-amber-800">Diakhiri (tidak dihapus)</dt></div>
                                        <div class="rounded-2xl bg-slate-100 p-4 text-center"><dd class="font-display text-3xl font-extrabold text-slate-700" x-text="terbit.rencana.tetap"></dd><dt class="text-xs font-semibold text-slate-600">Tetap</dt></div>
                                    </dl>
                                    <div x-show="terbit.rencana.lama_tanpa_draf > 0" class="rounded-xl bg-amber-50 px-3 py-3 text-sm text-amber-900">
                                        <p><i class="bi bi-exclamation-triangle-fill"></i> <strong x-text="terbit.rencana.lama_tanpa_draf"></strong> baris jadwal lama (dibuat sebelum ada Tugas Mengajar) <strong>tidak ada di draf</strong> dan akan diakhiri bila Anda menerbitkan sekarang. Jika jadwal lama masih dipakai, bangun dulu drafnya dari jadwal itu.</p>
                                        <button type="button" class="btn btn-soft btn-sm mt-2" :disabled="terbit.membangun" @click="bangunDariLama()"><i class="bi bi-arrow-repeat"></i> Bangun draf dari jadwal lama</button>
                                    </div>
                                    <div class="space-y-1 text-sm text-slate-600">
                                        <p x-show="terbit.rencana.jp_belum > 0"><i class="bi bi-info-circle text-amber-600"></i> <strong x-text="terbit.rencana.jp_belum"></strong> JP tugas mengajar belum terjadwal<span x-show="terbit.rencana.rombel_belum_lengkap.length"> (<span x-text="terbit.rencana.rombel_belum_lengkap.join(', ')"></span>)</span>. Boleh diterbitkan, informasi saja.</p>
                                        <p x-show="terbit.rencana.blok_tanpa_guru > 0"><i class="bi bi-info-circle text-amber-600"></i> <strong x-text="terbit.rencana.blok_tanpa_guru"></strong> blok belum punya guru.</p>
                                        <p x-show="terbit.rencana.guru_kurang.length"><i class="bi bi-info-circle text-amber-600"></i> Di bawah target JP: <span x-text="terbit.rencana.guru_kurang.slice(0, 6).map((g) => g.nama + ' (' + g.jp + ')').join(', ')"></span><span x-show="terbit.rencana.guru_kurang.length > 6">, dll.</span>. Informasi saja.</p>
                                        <p x-show="terbit.rencana.guru.length"><i class="bi bi-bell text-primary"></i> Guru yang jadwalnya berubah akan diberi tahu: <span x-text="terbit.rencana.guru.join(', ')"></span>.</p>
                                    </div>
                                    <button type="button" class="btn btn-accent btn-lg" :disabled="!terbit.rencana.bisa || terbit.menerbitkan || tertutup" @click="terbitkan()"><i class="bi bi-send-check"></i> <span x-text="terbit.menerbitkan ? 'Menerbitkan...' : 'Terbitkan jadwal'"></span></button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-1">
                    <div class="card">
                        <div class="card-header">Riwayat penerbitan</div>
                        <ul class="divide-y divide-slate-100 p-2">
                            <template x-for="r in terbit.riwayat" :key="r.id">
                                <li class="px-3 py-2.5 text-sm">
                                    <p class="font-semibold">Berlaku mulai <span x-text="r.berlaku_mulai"></span></p>
                                    <p class="text-xs text-slate-500"><span x-text="r.waktu"></span> · <span x-text="r.oleh"></span></p>
                                    <p class="mt-0.5 text-xs text-slate-600">+<span x-text="r.ditambah"></span> baru · <span x-text="r.diakhiri"></span> diakhiri · <span x-text="r.tetap"></span> tetap · <span x-text="r.guru"></span> guru diberi tahu</p>
                                </li>
                            </template>
                            <li x-show="terbit.riwayat.length === 0" class="px-3 py-6 text-center text-sm text-slate-400">Belum pernah diterbitkan.</li>
                        </ul>
                    </div>
                </div>
            </div>
            @endif

            {{-- ================================================= modal isi blok --}}
            <div x-cloak x-show="modal.buka" x-transition.opacity class="fixed inset-0 z-[70] grid place-items-center overflow-y-auto bg-slate-900/50 p-4" @click.self="modal.buka = false" role="dialog" aria-modal="true" aria-label="Isi jadwal">
                <div class="w-full max-w-lg rounded-3xl bg-white p-5 shadow-2xl">
                    <p class="font-display text-lg font-bold" x-text="modal.id ? 'Ubah blok jadwal' : 'Isi jadwal'"></p>
                    <p class="text-sm text-slate-500" x-text="rombel.find((r) => r.id === rombelId)?.nama"></p>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="m-tugas" class="label">Mata pelajaran dan guru</label>
                            <select id="m-tugas" class="select" x-model.number="modal.tugas_id">
                                <option value="">- pilih -</option>
                                <template x-for="t in tugas" :key="t.id"><option :value="t.id" x-text="t.mapel + ' – ' + (t.guru || 'belum ada guru') + ' · ' + (t.sisa > 0 ? 'sisa ' + t.sisa + ' JP' : (t.sisa === 0 ? 'penuh' : 'lebih ' + (-t.sisa) + ' JP'))"></option></template>
                            </select>
                        </div>
                        <div>
                            <label for="m-hari" class="label">Hari</label>
                            <select id="m-hari" class="select" x-model.number="modal.hari" @change="modal.jam_ke_mulai = pertamaPelajaran(modal.hari)">
                                <template x-for="h in hari.filter((x) => x.slots)" :key="h.no"><option :value="h.no" x-text="h.nama"></option></template>
                            </select>
                        </div>
                        <div>
                            <label for="m-mulai" class="label">Mulai jam ke-</label>
                            <select id="m-mulai" class="select" x-model.number="modal.jam_ke_mulai">
                                <template x-for="s in slotPelajaran(modal.hari)" :key="s.jam_ke"><option :value="s.jam_ke" x-text="'Jam ' + s.jam_ke + ' · ' + s.mulai + '–' + s.selesai"></option></template>
                            </select>
                        </div>
                        <div>
                            <label for="m-jumlah" class="label">Jumlah jam berurutan</label>
                            <select id="m-jumlah" class="select" x-model.number="modal.jumlah"><template x-for="n in 6" :key="n"><option :value="n" x-text="n + ' JP'"></option></template></select>
                        </div>
                        <div>
                            <label for="m-ruang" class="label">Ruang <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input id="m-ruang" class="input" x-model="modal.ruang" maxlength="40">
                        </div>
                    </div>

                    <div class="mt-4 space-y-2" aria-live="polite">
                        <template x-for="e in modal.errors" :key="e"><p class="rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-700"><i class="bi bi-x-octagon-fill"></i> <span x-text="e"></span></p></template>
                        <template x-for="w in modal.warnings" :key="w"><p class="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-800"><i class="bi bi-exclamation-triangle-fill"></i> <span x-text="w"></span></p></template>
                        <p x-show="modal.slot && modal.errors.length === 0" class="text-xs text-slate-500">Blok ini <strong x-text="modal.slot?.mulai.slice(0, 5) + '–' + modal.slot?.selesai.slice(0, 5)"></strong> (<span x-text="modal.slot?.jp"></span> JP).</p>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-2">
                        <button type="button" class="btn btn-ghost text-red-600" x-show="modal.id" @click="hapusBlok()"><i class="bi bi-trash"></i> Hapus blok</button>
                        <span x-show="!modal.id"></span>
                        <span class="flex gap-2">
                            <button type="button" class="btn btn-outline" @click="modal.buka = false">Batal</button>
                            <button type="button" class="btn btn-primary" :disabled="!modal.tugas_id || modal.errors.length > 0 || modal.menyimpan" @click="simpanBlok()"><i class="bi bi-check2-circle"></i> Simpan</button>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        const WARNA = ['bg-sky-100 text-sky-900', 'bg-emerald-100 text-emerald-900', 'bg-amber-100 text-amber-900', 'bg-rose-100 text-rose-900', 'bg-violet-100 text-violet-900', 'bg-teal-100 text-teal-900', 'bg-orange-100 text-orange-900', 'bg-lime-100 text-lime-900'];

        Alpine.data('susunJadwal', (cfg) => ({
            semester: cfg.semester, hari: cfg.hari, rombel: cfg.rombel, guru: cfg.guru, tulis: cfg.tulis, tertutup: cfg.tertutup,
            tab: cfg.tabAwal, rombelId: '', guruId: '', entries: [], tugas: [], dataGuru: { entries: [], ketersediaan: [], jp_terjadwal: 0, jp_ditugaskan: 0 },
            ringkas: null, memuatRingkasan: false, terbit: { tanggal: cfg.tanggalBawaan, rencana: null, riwayat: [], memuat: false, menerbitkan: false, membangun: false }, formKet: { hari: cfg.hari[0].no, mulai: '', selesai: '', keterangan: '' },
            modal: { buka: false, id: null, tugas_id: '', hari: 1, jam_ke_mulai: 1, jumlah: 1, ruang: '', errors: [], warnings: [], slot: null, menyimpan: false },
            pemeriksa: null,

            // ------------------------------------------------------ pembantu tampilan
            get baris() { const n = Math.max(0, ...this.hari.map((h) => h.slots?.length ?? 0)); return Array.from({ length: n }, (_, i) => i + 1); },
            warna(mapelId) { return WARNA[(mapelId ?? 0) % WARNA.length]; },
            namaHari(no) { return this.hari.find((h) => h.no === no)?.nama ?? '-'; },
            entriDi(hari, jamKe) { return this.entries.find((e) => e.hari === hari && jamKe >= e.jam_ke_mulai && jamKe <= e.jam_ke_selesai); },
            entriGuruDi(hari, jamKe) { return this.dataGuru.entries.find((e) => e.hari === hari && jamKe >= e.jam_ke_mulai && jamKe <= e.jam_ke_selesai); },
            tidakBisa(hari, slot) { return this.dataGuru.ketersediaan.some((k) => k.hari === hari && k.mulai < slot.selesai && k.selesai > slot.mulai); },
            slotPelajaran(hari) { return (this.hari.find((h) => h.no === hari)?.slots ?? []).filter((s) => s.jenis === 'pelajaran'); },
            pertamaPelajaran(hari) { return this.slotPelajaran(hari)[0]?.jam_ke ?? 1; },

            async panggil(url, badan = null, metode = 'POST') {
                const opsi = { method: metode, headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } };
                if (badan && metode !== 'GET') opsi.body = JSON.stringify(badan);
                const res = await fetch(url, opsi);
                const json = await res.json().catch(() => ({}));
                if (!res.ok) { const e = new Error(json.errors ? Object.values(json.errors).flat()[0] : (json.message || 'Terjadi kesalahan.')); e.errors = json.errors ? Object.values(json.errors).flat() : [e.message]; throw e; }
                return json;
            },

            // ------------------------------------------------------ memuat data
            async muatRombel() {
                if (!this.rombelId) { this.entries = []; this.tugas = []; return; }
                try { const j = await this.panggil(`${cfg.url.rombel}?semester_id=${this.semester}&rombel_id=${this.rombelId}`, null, 'GET'); this.entries = j.entries; this.tugas = j.tugas; }
                catch (e) { window.toast(e.message, 'error'); }
            },
            async muatGuru() {
                if (!this.guruId) return;
                try { this.dataGuru = await this.panggil(`${cfg.url.guru}?semester_id=${this.semester}&guru_id=${this.guruId}`, null, 'GET'); }
                catch (e) { window.toast(e.message, 'error'); }
            },
            async muatRingkasan() {
                this.memuatRingkasan = true;
                try { this.ringkas = await this.panggil(`${cfg.url.ringkasan}?semester_id=${this.semester}`, null, 'GET'); }
                catch (e) { window.toast(e.message, 'error'); } finally { this.memuatRingkasan = false; }
            },

            // ------------------------------------------------------ terbitkan
            async muatTerbit() {
                this.terbit.memuat = true;
                try { const j = await this.panggil(`${cfg.url.terbit}?semester_id=${this.semester}&berlaku_mulai=${this.terbit.tanggal}`, null, 'GET'); this.terbit.rencana = j; this.terbit.riwayat = j.riwayat; }
                catch (e) { window.toast(e.message, 'error'); } finally { this.terbit.memuat = false; }
            },
            async bangunDariLama() {
                this.terbit.membangun = true;
                try { const j = await this.panggil(cfg.url.dariLama, { semester_id: this.semester }); window.toast(j.message); await this.muatTerbit(); if (this.rombelId) await this.muatRombel(); }
                catch (e) { window.toast(e.message, 'error'); } finally { this.terbit.membangun = false; }
            },
            async terbitkan() {
                if (!confirm('Terbitkan jadwal berlaku mulai ' + this.terbit.tanggal + '?')) return;
                this.terbit.menerbitkan = true;
                try { const j = await this.panggil(cfg.url.terbit, { semester_id: this.semester, berlaku_mulai: this.terbit.tanggal }); window.toast(j.message); this.terbit.riwayat = j.riwayat; await this.muatTerbit(); }
                catch (e) { window.toast(e.message, 'error'); } finally { this.terbit.menerbitkan = false; }
            },

            // ------------------------------------------------------ modal isi blok
            bukaModal(hari, jamKe, entri = null) {
                const sisaTugas = this.tugas.find((t) => t.sisa > 0 && t.guru_id) ?? this.tugas.find((t) => t.sisa > 0);
                this.modal = {
                    buka: true, id: entri?.id ?? null, tugas_id: entri?.tugas_id ?? sisaTugas?.id ?? '', hari: entri?.hari ?? hari, jam_ke_mulai: entri?.jam_ke_mulai ?? jamKe,
                    jumlah: entri ? entri.jam_ke_selesai - entri.jam_ke_mulai + 1 : 1, ruang: entri?.ruang ?? '', errors: [], warnings: [], slot: null, menyimpan: false,
                };
                this.$nextTick(() => this.periksa());
            },
            get badanModal() {
                const m = this.modal;
                return { id: m.id, semester_id: this.semester, rombel_id: this.rombelId, tugas_id: m.tugas_id, hari: m.hari, jam_ke_mulai: m.jam_ke_mulai, jam_ke_selesai: m.jam_ke_mulai + m.jumlah - 1, ruang: m.ruang };
            },
            periksa() {
                clearTimeout(this.pemeriksa);
                if (!this.modal.tugas_id) { this.modal.errors = []; this.modal.warnings = []; this.modal.slot = null; return; }
                this.pemeriksa = setTimeout(async () => {
                    try { const j = await this.panggil(cfg.url.periksa, this.badanModal); this.modal.errors = j.errors; this.modal.warnings = j.warnings; this.modal.slot = j.slot; }
                    catch (e) { this.modal.errors = e.errors ?? [e.message]; this.modal.warnings = []; this.modal.slot = null; }
                }, 250);
            },
            async simpanBlok() {
                this.modal.menyimpan = true;
                try {
                    const j = await this.panggil(this.modal.id ? cfg.url.ubah.replace(':id', this.modal.id) : cfg.url.simpan, this.badanModal, this.modal.id ? 'PUT' : 'POST');
                    this.modal.buka = false; window.toast(j.warnings.length ? 'Tersimpan, ada peringatan: ' + j.warnings[0] : j.message, j.warnings.length ? 'warning' : 'success');
                    await this.muatRombel();
                } catch (e) { this.modal.errors = e.errors ?? [e.message]; } finally { this.modal.menyimpan = false; }
            },
            async hapusBlok() {
                if (!confirm('Hapus blok jadwal ini?')) return;
                try { await this.panggil(cfg.url.ubah.replace(':id', this.modal.id), null, 'DELETE'); this.modal.buka = false; window.toast('Blok jadwal dihapus.'); await this.muatRombel(); }
                catch (e) { window.toast(e.message, 'error'); }
            },

            // ------------------------------------------------------ ketersediaan guru
            async tambahKetersediaan() {
                try { await this.panggil(cfg.url.ketersediaan, { semester_id: this.semester, guru_id: this.guruId, ...this.formKet }); this.formKet.keterangan = ''; window.toast('Tersimpan.'); await this.muatGuru(); }
                catch (e) { window.toast(e.message, 'error'); }
            },
            async hapusKetersediaan(k) {
                try { await this.panggil(cfg.url.hapusKetersediaan.replace(':id', k.id), null, 'DELETE'); await this.muatGuru(); }
                catch (e) { window.toast(e.message, 'error'); }
            },

            init() {
                if (this.tab === 'terbit') this.muatTerbit();
                ['modal.tugas_id', 'modal.hari', 'modal.jam_ke_mulai', 'modal.jumlah'].forEach((k) => this.$watch(k, () => { if (this.modal.buka) this.periksa(); }));
            },
        }));
    });
</script>
@endpush
