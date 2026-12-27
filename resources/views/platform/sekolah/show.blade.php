@extends('layouts.admin')

@section('title', $sekolah->nama)

@php
    $badgeSewa = $sekolah->tanpa_batas
        ? ['Tanpa batas', 'primary']
        : ['aktif' => ['Aktif', 'success'], 'tenggang' => ['Masa tenggang', 'warning'], 'baca_saja' => ['Baca-saja', 'danger'], 'belum_ada' => ['Belum berlangganan', 'danger']][$statusSewa];
@endphp

@section('content')
    <x-admin.page-header :title="$sekolah->nama" :subtitle="$sekolah->jenjang.' · NPSN '.($sekolah->npsn ?: '-').' · '.$sekolah->subdomain" :back="route('platform/sekolah')">
        <span class="badge badge-{{ $sekolah->isAktif() ? 'success' : 'muted' }} text-sm">{{ \App\Sekolah::STATUS[$sekolah->status] }}</span>
        <span class="badge badge-{{ $badgeSewa[1] }} text-sm">{{ $badgeSewa[0] }}</span>
    </x-admin.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-admin.stat-card label="Siswa" :value="$jumlah['siswa']" icon="mortarboard" color="primary" />
        <x-admin.stat-card label="Guru" :value="$jumlah['guru']" icon="person-workspace" color="accent" />
        <x-admin.stat-card label="Akun pengguna" :value="$jumlah['pengguna']" icon="people" color="emerald" />
    </div>

    <div class="card mb-6">
        <div class="card-header">Akun Admin Sekolah</div>
        <div class="divide-y divide-slate-100">
            @forelse ($daftarAdmin as $a)
                <form data-ajax-form data-method="PUT" data-reset novalidate action="{{ route('platform/sekolah.admin.password', [$sekolah, $a->id]) }}"
                      class="grid items-end gap-3 px-5 py-4 sm:grid-cols-3" x-data="{ lihat: false, baru: '' }">
                    @csrf
                    <div class="min-w-0"><p class="truncate font-semibold">{{ $a->name }}</p><p class="truncate text-xs text-slate-500">{{ $a->username }} · {{ $a->email }}</p></div>
                    <div data-field>
                        <label class="label" for="pw{{ $a->id }}">Password baru (min. 8 karakter)</label>
                        <div class="flex gap-2">
                            <input id="pw{{ $a->id }}" name="password" :type="lihat ? 'text' : 'password'" x-model="baru" class="input" minlength="8" maxlength="100" autocomplete="new-password" required>
                            <button type="button" class="btn btn-outline btn-sm" @click="lihat = !lihat" :aria-label="lihat ? 'Sembunyikan password' : 'Tampilkan password'"><i class="bi" :class="lihat ? 'bi-eye-slash' : 'bi-eye'"></i></button>
                            <button type="button" class="btn btn-outline btn-sm" title="Buat password acak"
                                    @click="const k = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'; baru = Array.from(crypto.getRandomValues(new Uint32Array(12)), (n) => k[n % k.length]).join(''); lihat = true"><i class="bi bi-shuffle"></i></button>
                        </div>
                    </div>
                    <div class="text-right"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-key"></i> Ubah Password</button></div>
                </form>
            @empty
                <p class="px-5 py-6 text-sm text-slate-500">Sekolah ini belum punya akun admin.</p>
            @endforelse
        </div>
        <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">Catat password baru sebelum menyimpan, lalu sampaikan ke admin sekolah. Perubahan ini tercatat di Log Aktivitas.</p>
    </div>

    <div class="mb-6 grid gap-6 lg:grid-cols-3">
        <div class="card p-5 lg:col-span-2">
            <h2 class="font-display text-lg font-bold">Langganan saat ini</h2>
            @if ($terkini)
                <p class="mt-2 text-sm text-slate-600"><strong>{{ $terkini->paket?->nama }}</strong> · {{ $terkini->durasi_bulan }} bulan · {{ $terkini->mulai->translatedFormat('d M Y') }} – <strong>{{ $terkini->berakhir->translatedFormat('d M Y') }}</strong></p>
            @else
                <p class="mt-2 text-sm text-slate-500">Belum ada langganan. Buat invoice lalu konfirmasi pembayaran untuk mengaktifkan.</p>
            @endif
            <p class="mt-3 text-sm text-slate-500">Admin sekolah: <strong>{{ $admin?->username ?? '-' }}</strong> {{ $admin ? '('.$admin->email.')' : '' }}</p>
            <p class="mt-1 text-sm text-slate-500">Alamat: <a href="{{ $sekolah->url('/') }}" target="_blank" rel="noopener">{{ $sekolah->domainAktif() ?: $sekolah->subdomain }}</a></p>
        </div>

        <div class="card space-y-3 p-5" x-data="{ galat: '' }">
            <h2 class="font-display text-lg font-bold">Tindakan</h2>
            <form method="POST" action="{{ route('platform/sekolah.masuk', $sekolah) }}" target="_blank">
                @csrf
                <button type="submit" class="btn btn-accent btn-block" @disabled(! $admin || ! $sekolah->isAktif())><i class="bi bi-box-arrow-in-right"></i> Masuk sebagai Admin</button>
            </form>
            <button type="button" class="btn btn-outline btn-block" data-status="{{ $sekolah->isAktif() ? 'nonaktif' : 'aktif' }}"
                    @click="
                        const baru = $el.dataset.status;
                        const r = await fetch(@js(route('platform/sekolah.status', $sekolah)), { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ status: baru }) });
                        if (r.ok) { window.toast((await r.json()).message); setTimeout(() => location.reload(), 600); } else { window.toast('Gagal mengubah status.', 'error'); }">
                <i class="bi bi-power"></i> {{ $sekolah->isAktif() ? 'Nonaktifkan sekolah' : 'Aktifkan sekolah' }}
            </button>
        </div>
    </div>

    <div class="mb-6 card p-5">
        <h2 class="font-display text-lg font-bold">Domain kustom</h2>
        @if ($instruksiDomain)
            <p class="mt-2 text-sm">
                <strong>{{ $instruksiDomain['domain'] }}</strong>
                @if ($sekolah->domainAktif())<span class="badge badge-success">Terverifikasi</span>@else<span class="badge badge-warning">Menunggu verifikasi</span>@endif
            </p>
            @php
                $d = $instruksiDomain;
                $rekaman = array_values(array_filter([
                    ['TXT', '_siakad-verifikasi', $d['txt_nilai'], 'Bukti domain milik sekolah'],
                    $d['a_target'] ? ['A', '@', $d['a_target'], 'Membuka '.$d['domain']] : null,
                    $d['cname_target'] ? ['CNAME', 'www', $d['cname_target'], 'Membuka www.'.$d['domain']] : null,
                ]));
            @endphp
            <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900">
                <i class="bi bi-info-circle"></i> Yang diatur adalah DNS <strong>{{ $d['domain'] }}</strong> (domain sekolah), <strong>bukan</strong> domain utama {{ config('sekolah.domain_utama') ?: 'platform' }}. File website tidak perlu disalin.
            </div>

            <h3 class="mt-4 font-semibold">Langkah A · Di panel DNS {{ $d['domain'] }} <span class="font-normal text-slate-500">(tempat domain sekolah dibeli)</span></h3>
            <div class="mt-2 overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full min-w-[36rem] text-left text-sm">
                    <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase"><tr><th class="px-3 py-2">Jenis</th><th class="px-3 py-2">Nama / Host</th><th class="px-3 py-2">Isi / Nilai</th><th class="px-3 py-2">Gunanya</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rekaman as [$jenis, $host, $nilai, $guna])
                            <tr>
                                <td class="px-3 py-2 font-bold">{{ $jenis }}</td>
                                <td class="px-3 py-2 font-mono text-xs">{{ $host }}</td>
                                <td class="px-3 py-2"><span class="inline-flex items-center gap-2"><code class="break-all font-mono text-xs">{{ $nilai }}</code><button type="button" class="btn btn-soft btn-sm" title="Salin" onclick="navigator.clipboard.writeText(@js($nilai)).then(() => window.toast('Disalin.'))"><i class="bi bi-copy"></i></button></span></td>
                                <td class="px-3 py-2 text-slate-500">{{ $guna }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if (! $d['a_target'] && ! $d['cname_target'])
                <p class="mt-2 text-xs text-amber-700"><i class="bi bi-exclamation-triangle"></i> Tujuan A/CNAME belum diatur. Isi <code>SEKOLAH_SERVER_IP</code> (IP hosting) di file <code>.env</code> server.</p>
            @elseif (! $d['a_target'])
                <p class="mt-2 text-xs text-amber-700"><i class="bi bi-exclamation-triangle"></i> Rekaman A untuk <code>@</code> belum tampil. Isi <code>SEKOLAH_SERVER_IP</code> di <code>.env</code> server agar {{ $d['domain'] }} (tanpa www) bisa dibuka.</p>
            @endif
            <p class="mt-2 text-xs text-slate-500">Kolom Host cukup <code>_siakad-verifikasi</code>, <code>@</code>, atau <code>www</code>. Bila panel meminta nama lengkap, tulis <code>{{ $d['txt_host'] }}</code>. Hapus dulu rekaman A/CNAME lama untuk <code>@</code> dan <code>www</code>.</p>

            <h3 class="mt-4 font-semibold">Langkah B · Di hosting {{ config('sekolah.domain_utama') ?: 'server' }} <span class="font-normal text-slate-500">(bila memakai cPanel)</span></h3>
            <ol class="mt-1 list-decimal space-y-1 pl-5 text-sm text-slate-600">
                <li><strong>Domains → Create A New Domain</strong>: isi <code>{{ $d['domain'] }}</code>, Document Root diarahkan ke folder <code>public</code> aplikasi yang sama.</li>
                <li><strong>SSL/TLS Status → Run AutoSSL</strong> setelah DNS mengarah, agar https aktif.</li>
            </ol>

            <h3 class="mt-4 font-semibold">Langkah C · Di sini</h3>
            <p class="text-sm text-slate-600">Tunggu DNS menyebar (5 menit sampai beberapa jam), lalu tekan <strong>Cek DNS</strong>.</p>
            @if ($hasilCekDomain)
                <p class="mt-3 rounded-xl p-3 text-sm {{ $hasilCekDomain['terverifikasi'] ? 'bg-emerald-50 text-emerald-900' : 'bg-amber-50 text-amber-900' }}">{{ $hasilCekDomain['pesan'] }}</p>
            @endif
            <div class="mt-4 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('platform/sekolah.domain.periksa', $sekolah) }}">@csrf<button class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Cek DNS</button></form>
                @unless ($sekolah->domainAktif())
                    <form method="POST" action="{{ route('platform/sekolah.domain.manual', $sekolah) }}" onsubmit="return confirm('Tandai terverifikasi tanpa cek DNS? Pastikan Anda yakin domain ini milik sekolah.')">@csrf<button class="btn btn-outline btn-sm">Tandai terverifikasi</button></form>
                @endunless
                <form method="POST" action="{{ route('platform/sekolah.domain.hapus', $sekolah) }}" onsubmit="return confirm('Hapus domain kustom sekolah ini?')">@csrf @method('DELETE')<button class="btn btn-soft btn-sm">Hapus domain</button></form>
            </div>
        @else
            <p class="mt-2 text-sm text-slate-500">Belum ada. Isi lewat tombol <em>Ubah</em> di daftar sekolah; instruksi DNS lalu tampil di sini. Domain hanya diatur dari panel Super Admin.</p>
        @endif
    </div>

    <div class="mb-6 card">
        <div class="card-header">Buat Invoice</div>
        <form data-ajax-form novalidate action="{{ route('platform/sekolah.invoice', $sekolah) }}" class="grid gap-3 p-5 sm:grid-cols-4">
            <div>
                <label class="label" for="inv_paket">Paket</label>
                <select id="inv_paket" name="paket_id" class="select" required>@foreach ($paket as $p)<option value="{{ $p->id }}">{{ $p->nama }}</option>@endforeach</select>
            </div>
            <div>
                <label class="label" for="inv_durasi">Durasi</label>
                <select id="inv_durasi" name="durasi_bulan" class="select" required>@foreach (\App\Paket::DURASI as $d)<option value="{{ $d }}">{{ $d }} bulan</option>@endforeach</select>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="inv_cat">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                <input id="inv_cat" name="catatan" class="input" maxlength="300">
            </div>
            <div class="sm:col-span-4 flex justify-end"><button type="submit" class="btn btn-primary"><i class="bi bi-receipt"></i> Buat Invoice</button></div>
        </form>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card overflow-x-auto">
            <div class="card-header">Riwayat Langganan</div>
            <table class="table-clean">
                <thead><tr><th>Paket</th><th>Periode</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($langganan as $l)
                        <tr><td>{{ $l->paket?->nama }} · {{ $l->durasi_bulan }} bln</td><td class="text-slate-600">{{ $l->mulai->translatedFormat('d M Y') }} – {{ $l->berakhir->translatedFormat('d M Y') }}</td><td><span class="badge badge-{{ $l->status === 'aktif' ? 'success' : 'muted' }}">{{ $l->status }}</span></td></tr>
                    @empty
                        <tr><td colspan="3" class="py-8 text-center text-slate-500">Belum ada langganan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card overflow-x-auto">
            <div class="card-header">Invoice</div>
            <table class="table-clean">
                <thead><tr><th>Nomor</th><th>Jumlah</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($invoice as $i)
                        <tr><td>{{ $i->nomor }}<br><span class="text-xs text-slate-500">{{ $i->paket?->nama }} · {{ $i->durasi_bulan }} bln</span></td><td>Rp {{ number_format($i->jumlah, 0, ',', '.') }}</td><td><span class="badge badge-{{ \App\Invoice::WARNA[$i->status] }}">{{ \App\Invoice::STATUS[$i->status] }}</span></td></tr>
                    @empty
                        <tr><td colspan="3" class="py-8 text-center text-slate-500">Belum ada invoice.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
