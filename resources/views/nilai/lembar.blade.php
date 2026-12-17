@extends('layouts.admin')

@section('title', 'Nilai '.($p->mapel?->mapel_nama ?? ''))

@php
    $role = auth()->user()->panel;
    $angka = fn ($v) => $v === null ? '-' : rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
    $bobot = $p->bobot();
    // nilai akhir di bawah KKM semester lembar ini ditandai merah (hanya tampilan)
    $batas = (int) $p->semester->kkm;
    $merah = 'bg-red-100 text-red-700';
@endphp

@section('content')
    <x-admin.page-header :title="($p->mapel?->mapel_nama ?? '-').' · '.($p->rombel?->nama_kelas ?? '-')"
        :subtitle="$p->semester->label.' · Guru: '.($p->guru?->nama_guru ?? '-')" :back="route($role.'/nilai')" />

    <div class="card mb-5 p-5 text-sm">
        <p class="flex flex-wrap items-center gap-2">
            <span class="badge badge-{{ $p->statusInfo()['badge'] }}">{{ $p->statusInfo()['label'] }}</span>
            @foreach (\App\Nilai::KOMPONEN as $k => $label)<span class="text-slate-500">{{ $label }} <strong class="text-ink">{{ $bobot[$k] }}%</strong></span>@endforeach
        </p>
        <ul class="mt-2 space-y-1 text-slate-500">
            @if ($p->dikirim_draft_at)<li>Draft terakhir dikirim ke siswa: {{ $p->dikirim_draft_at->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i') }} WIB</li>@endif
            @if ($p->disimpan_permanen_at)<li>Disimpan permanen: {{ $p->disimpan_permanen_at->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i') }} WIB</li>@endif
            @if ($p->status === \App\Penilaian::DIVALIDASI)<li>Divalidasi: {{ $p->validator?->name ?? 'data lama' }}, {{ $p->divalidasi_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i') }} WIB</li>@endif
            @if ($p->status === \App\Penilaian::DIKEMBALIKAN)<li class="text-red-600">Dikembalikan oleh {{ $p->pengembali?->name ?? '-' }}, {{ $p->dikembalikan_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i') }} WIB: {{ $p->catatan_pengembalian }}</li>@endif
            <li><span class="rounded px-1 {{ $merah }}">Merah</span> = nilai akhir di bawah KKM ({{ $batas }}).</li>
            <li>Kolom Absensi = persentase hadir selama semester dari modul Absensi. Bila belum ada catatan absensi, bobotnya dibagi ke komponen lain.</li>
        </ul>
    </div>

    <div class="card" @if ($bisaIsi) x-data="lembarNilai({ url: @js(route('guru/nilai.simpan', $p)), bobot: @js($bobot), batas: @js($batas), baris: @js($baris) })" @endif>
        <div class="overflow-x-auto p-2">
            <table class="table-clean">
                <thead>
                    <tr><th class="w-12">No</th><th>Siswa</th>@foreach (\App\Nilai::KOMPONEN as $label)<th class="text-center">{{ $label }}</th>@endforeach<th class="text-center">Nilai Akhir</th></tr>
                </thead>
                <tbody>
                    @forelse ($baris as $i => $b)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><span class="block font-semibold">{{ $b['nama'] }}</span><span class="text-xs text-slate-500">{{ $b['nisn'] }}</span></td>
                            <td class="text-center">{{ $angka($b['absensi']) }}</td>
                            @foreach (\App\Nilai::MANUAL as $k)
                                <td class="text-center">
                                    @if ($bisaIsi)
                                        <input type="number" min="0" max="100" step="0.01" x-model="baris[{{ $i }}].{{ $k }}" class="input !w-24 !py-1.5" :class="salah(baris[{{ $i }}].{{ $k }}) ? 'is-invalid' : ''" aria-label="{{ \App\Nilai::KOMPONEN[$k] }} {{ $b['nama'] }}">
                                    @else
                                        {{ $angka($b[$k]) }}
                                    @endif
                                </td>
                            @endforeach
                            <td @class(['text-center font-bold', $merah => ! $bisaIsi && $b['akhir'] !== null && $b['akhir'] < $batas])
                                @if ($bisaIsi) x-text="teksAkhir(baris[{{ $i }}])" :class="rendah(baris[{{ $i }}]) ? '{{ $merah }}' : ''" @endif>{{ $angka($b['akhir']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-500">Belum ada siswa di kelas ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($bisaIsi)
            <div class="card-footer flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-500">Setelah disimpan permanen, nilai tidak bisa diubah kecuali dikembalikan Kepala Sekolah.</p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline" :disabled="sibuk" @click="kirim('simpan')"><i class="bi bi-save"></i> Simpan Sementara</button>
                    <button type="button" class="btn btn-accent" :disabled="sibuk" @click="kirim('draft')"><i class="bi bi-send"></i> Kirim Draft ke Siswa</button>
                    <button type="button" class="btn btn-primary" :disabled="sibuk" @click="kirim('permanen', 'Simpan permanen? Nilai tidak bisa diubah lagi dan dikirim ke Kepala Sekolah.')"><i class="bi bi-lock"></i> Simpan Permanen</button>
                </div>
            </div>
        @elseif ($role === 'guru' && $p->bisaDiubah())
            <div class="card-footer text-sm text-slate-500">Penilaian semester ini sudah ditutup admin, nilai tidak bisa diubah.</div>
        @endif
    </div>

    @if ($role === 'kepsek' && $p->status === \App\Penilaian::PERMANEN)
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <form data-ajax-form action="{{ route('kepsek/nilai.validasi', $p) }}" class="card p-5">
                @csrf
                <p class="mb-3 text-sm text-slate-500">Nilai yang disetujui langsung tampil di rapor siswa dan orang tua.</p>
                <button type="submit" class="btn btn-primary"><i class="bi bi-patch-check"></i> Setujui Nilai</button>
            </form>
            <form data-ajax-form novalidate action="{{ route('kepsek/nilai.kembalikan', $p) }}" class="card p-5">
                @csrf
                <div data-field><label class="label" for="catatan">Catatan pengembalian</label><textarea id="catatan" name="catatan" rows="2" maxlength="500" class="input" required></textarea></div>
                <button type="submit" class="btn btn-outline mt-3"><i class="bi bi-arrow-counterclockwise"></i> Kembalikan ke Guru</button>
            </form>
        </div>
    @endif
@endsection

@if ($bisaIsi)
@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('lembarNilai', (cfg) => ({
            baris: cfg.baris, sibuk: false,
            kosong: (v) => v === null || v === '',
            salah(v) { return !this.kosong(v) && (Number(v) < 0 || Number(v) > 100); },
            akhir(b) {
                let total = 0, bobot = 0;
                for (const [k, w] of Object.entries(cfg.bobot)) {
                    if (!this.kosong(b[k])) { total += Number(b[k]) * w; bobot += w; }
                }
                return bobot ? Math.round(total / bobot * 100) / 100 : null;
            },
            teksAkhir(b) { const n = this.akhir(b); return n === null ? '-' : String(n).replace('.', ','); },
            rendah(b) { const n = this.akhir(b); return n !== null && n < cfg.batas; },
            async kirim(aksi, tanya) {
                if (this.baris.some(b => ['tugas', 'uh', 'uts', 'uas'].some(k => this.salah(b[k])))) { window.toast('Ada nilai di luar 0–100.', 'error'); return; }
                if (tanya && !window.confirm(tanya)) return;
                this.sibuk = true;
                const items = Object.fromEntries(this.baris.map(b => [b.id, Object.fromEntries(['tugas', 'uh', 'uts', 'uas'].map(k => [k, this.kosong(b[k]) ? null : b[k]]))]));
                try {
                    const res = await fetch(cfg.url, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ aksi, items }) });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(json.message || 'Terjadi kesalahan.');
                    try { sessionStorage.setItem('flash-toast', json.message); } catch (e) { /* diabaikan */ }
                    window.location.href = json.redirect;
                } catch (e) { window.toast(e.message, 'error'); this.sibuk = false; }
            },
        }));
    });
</script>
@endpush
@endif
