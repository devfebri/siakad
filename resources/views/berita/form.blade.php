@extends('layouts.admin')

@php
    $role = auth()->user()->panel;
    $editing = (bool) $berita;
    $mediaAda = $editing ? $berita->media->map(fn ($m) => [
        'id' => $m->id, 'jenis' => $m->jenis, 'url' => $m->file_url, 'poster' => $m->poster, 'tautan' => $m->url,
    ])->values() : collect();
@endphp

@section('title', $editing ? 'Ubah Berita' : 'Tulis Berita')

@section('content')
    <x-admin.page-header :title="$editing ? 'Ubah Berita' : 'Tulis Berita'" subtitle="Tambahkan foto dan video agar berita lebih hidup. Berita tayang di halaman berita situs sekolah." :back="route($role.'/berita')" />

    <form data-ajax-form enctype="multipart/form-data"
          action="{{ $editing ? url($role.'/berita/'.$berita->id) : route($role.'/berita.store') }}"
          @if ($editing) data-method="PUT" @endif novalidate
          x-data="mediaBerita(@js($mediaAda))" class="grid gap-6 lg:grid-cols-3">
        @csrf

        {{-- Kiri: judul dan isi --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="card">
                <div class="space-y-5 p-5">
                    <x-admin.field name="berita_judul" label="Judul" maxlength="100" value="{{ $berita?->berita_judul }}" class="[&_input]:text-lg [&_input]:font-bold" required />
                    <div data-field>
                        <label class="label" id="isi-label">Isi Berita</label>
                        <input type="hidden" id="berita_isi" name="berita_isi" value="{{ $berita?->berita_isi }}">
                        <div data-editor="berita_isi" aria-labelledby="isi-label"></div>
                    </div>
                </div>
            </div>

            {{-- Galeri foto --}}
            <div class="card">
                <div class="card-header"><span><i class="bi bi-images text-primary"></i> Galeri Foto <span class="badge badge-muted" x-text="jumlahFoto + ' foto'"></span></span></div>
                <div class="space-y-4 p-5" data-field>
                    <label for="foto" @dragover.prevent="seretFoto = true" @dragleave.prevent="seretFoto = false" @drop.prevent="seretFoto = false; tambahFoto($event.dataTransfer.files)"
                           class="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-2xl border-2 border-dashed px-4 py-8 text-center transition"
                           :class="seretFoto ? 'border-primary bg-primary-soft' : 'border-slate-200 bg-slate-50 hover:border-primary/50 hover:bg-primary-soft'">
                        <i class="bi bi-cloud-arrow-up text-3xl text-primary"></i>
                        <span class="font-semibold text-ink">Klik atau seret foto ke sini</span>
                        <span class="text-xs text-slate-500">Bisa banyak sekaligus. JPG, PNG, WEBP, maks. 4 MB per foto, hingga {{ \App\Http\Controllers\BeritaController::MAKS_FOTO }} foto.</span>
                    </label>
                    <input type="file" id="foto" name="foto[]" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" x-ref="inputFoto" @change="tambahFoto($event.target.files)">

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4" x-show="foto.length || ada.some(m => m.jenis === 'foto' && !m.hapus)">
                        <template x-for="m in ada.filter(m => m.jenis === 'foto')" :key="'a' + m.id">
                            <div class="group relative aspect-square overflow-hidden rounded-xl bg-slate-100" :class="m.hapus ? 'opacity-40' : ''">
                                <img :src="m.url" alt="" class="size-full object-cover">
                                <input type="checkbox" name="hapus_media[]" :value="m.id" x-model="m.hapus" class="sr-only">
                                <button type="button" @click="m.hapus = !m.hapus" class="absolute top-1.5 right-1.5 grid size-8 place-items-center rounded-full bg-black/60 text-white transition hover:bg-red-600" :title="m.hapus ? 'Batalkan hapus' : 'Hapus foto ini'">
                                    <i class="bi" :class="m.hapus ? 'bi-arrow-counterclockwise' : 'bi-trash'"></i>
                                </button>
                                <span x-show="m.hapus" class="absolute inset-x-0 bottom-0 bg-red-600/90 py-1 text-center text-xs font-semibold text-white">Akan dihapus</span>
                            </div>
                        </template>
                        <template x-for="(f, i) in foto" :key="f.id">
                            <div class="relative aspect-square overflow-hidden rounded-xl bg-slate-100 ring-2 ring-accent/60">
                                <img :src="f.url" alt="" class="size-full object-cover">
                                <button type="button" @click="hapusFoto(i)" class="absolute top-1.5 right-1.5 grid size-8 place-items-center rounded-full bg-black/60 text-white transition hover:bg-red-600" title="Buang foto ini"><i class="bi bi-x-lg"></i></button>
                                <span class="absolute inset-x-0 bottom-0 bg-black/55 px-2 py-1 text-center text-[0.7rem] text-white">Baru</span>
                            </div>
                        </template>
                    </div>
                    <p class="field-error hidden" data-error-for="foto"></p>
                </div>
            </div>

            {{-- Video --}}
            <div class="card">
                <div class="card-header"><span><i class="bi bi-play-btn text-primary"></i> Video</span></div>
                <div class="space-y-5 p-5">
                    <div data-field>
                        <label class="label">Tautan YouTube atau Vimeo</label>
                        <div class="space-y-2">
                            <template x-for="(u, i) in tautan" :key="u.id">
                                <div class="flex items-center gap-2">
                                    <input type="url" name="video_url[]" x-model="u.nilai" class="input" placeholder="https://www.youtube.com/watch?v=...">
                                    <button type="button" class="btn btn-soft btn-sm" @click="tautan.splice(i, 1)" title="Hapus tautan"><i class="bi bi-trash"></i></button>
                                </div>
                            </template>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm mt-2" @click="tambahTautan()" x-show="tautan.length < {{ \App\Http\Controllers\BeritaController::MAKS_VIDEO_URL }}"><i class="bi bi-plus-lg"></i> Tambah tautan video</button>
                        <p class="field-hint">Paling hemat dan lancar: video diunggah ke YouTube lalu tautannya ditempel di sini.</p>
                    </div>

                    <div data-field>
                        <label class="label" for="video_file">Atau unggah berkas video</label>
                        <input type="file" id="video_file" name="video_file[]" multiple accept="video/mp4,video/webm" class="input" @change="berkasVideo = [...$event.target.files].map(f => f.name)">
                        <p class="field-hint">MP4 atau WEBM, maks. 50 MB per video, hingga {{ \App\Http\Controllers\BeritaController::MAKS_VIDEO_FILE }} video.</p>
                        <ul class="mt-2 space-y-1 text-sm text-slate-600" x-show="berkasVideo.length"><template x-for="n in berkasVideo" :key="n"><li><i class="bi bi-film text-primary"></i> <span x-text="n"></span></li></template></ul>
                    </div>

                    <div x-show="ada.some(m => m.jenis === 'video')" class="space-y-2">
                        <p class="label">Video yang sudah ada</p>
                        <template x-for="m in ada.filter(m => m.jenis === 'video')" :key="'v' + m.id">
                            <div class="flex items-center gap-3 rounded-xl border border-slate-100 p-2" :class="m.hapus ? 'opacity-40' : ''">
                                <span class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-lg bg-slate-900 text-white">
                                    <img x-show="m.poster" :src="m.poster" alt="" class="size-full object-cover">
                                    <i x-show="!m.poster" class="bi bi-play-circle-fill text-2xl"></i>
                                </span>
                                <span class="min-w-0 flex-1 truncate text-sm" x-text="m.tautan || 'Video unggahan'"></span>
                                <input type="checkbox" name="hapus_media[]" :value="m.id" x-model="m.hapus" class="sr-only">
                                <button type="button" class="btn btn-soft btn-sm" @click="m.hapus = !m.hapus"><i class="bi" :class="m.hapus ? 'bi-arrow-counterclockwise' : 'bi-trash'"></i> <span x-text="m.hapus ? 'Batal' : 'Hapus'"></span></button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kanan: pengaturan terbit --}}
        <div class="space-y-6 lg:sticky lg:top-24 lg:h-fit">
            <div class="card">
                <div class="space-y-5 p-5">
                    <x-admin.field name="kategori_id" label="Kategori" as="select" required>
                        <option value="">- pilih -</option>
                        @foreach ($kategori as $k)
                            <option value="{{ $k->id }}" @selected($berita?->kategori_id === $k->id)>{{ $k->kategori_nama }}</option>
                        @endforeach
                    </x-admin.field>
                    <div data-field>
                        <label for="berita_gambar" class="label">Gambar Utama (sampul)</label>
                        @if ($editing)
                            <img data-preview src="{{ $berita->gambar_url }}" alt="" class="mb-2 block max-h-48 w-full rounded-xl object-cover">
                        @endif
                        <input type="file" id="berita_gambar" name="berita_gambar" class="input" accept="image/jpeg,image/png,image/webp">
                        <p class="field-hint">JPG, PNG, atau WEBP, maks. 2 MB{{ $editing ? '. Kosongkan jika tidak diganti.' : '.' }}</p>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><i class="bi bi-send"></i> {{ $editing ? 'Simpan Perubahan' : 'Publikasikan' }}</button>
                    <p class="text-center text-xs text-slate-500">Foto dan video besar bisa memerlukan beberapa saat untuk diunggah.</p>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('mediaBerita', (awal) => ({
            ada: awal.map((m) => ({ ...m, hapus: false })),
            foto: [], seretFoto: false, tautan: [], berkasVideo: [], seq: 0,
            get jumlahFoto() { return this.ada.filter((m) => m.jenis === 'foto' && !m.hapus).length + this.foto.length; },
            tambahFoto(berkas) {
                [...berkas].filter((f) => /^image\/(jpeg|png|webp)$/.test(f.type)).forEach((f) => this.foto.push({ id: ++this.seq, file: f, url: URL.createObjectURL(f) }));
                this.sinkron();
            },
            hapusFoto(i) { URL.revokeObjectURL(this.foto[i].url); this.foto.splice(i, 1); this.sinkron(); },
            // input file hanya bisa diisi ulang lewat DataTransfer, supaya foto yang dibuang tidak ikut terkirim
            sinkron() { const dt = new DataTransfer(); this.foto.forEach((f) => dt.items.add(f.file)); this.$refs.inputFoto.files = dt.files; },
            tambahTautan() { this.tautan.push({ id: ++this.seq, nilai: '' }); },
            init() { if (!this.tautan.length) this.tambahTautan(); },
        }));
    });
</script>
@endpush
