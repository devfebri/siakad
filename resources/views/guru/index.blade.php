@extends('layouts.admin')

@section('title', 'Data Guru')

@section('content')
    <x-admin.crud title="Data Guru" subtitle="Kelola data guru dan akun login mereka." name="Guru" size="lg" add-icon="person-plus"
        :url="route('admin/guru.data')" :store="route('admin/guru.store')"
        :update="url('admin/guru/:id')" :destroy="url('admin/guru/:id')">
        <x-slot:actions>
            <select data-crud-filter="mapel_filter" class="select !w-auto" aria-label="Filter guru per mata pelajaran">
                <option value="">Semua mapel</option>
                @foreach ($mapel as $m)<option value="{{ $m->id }}">{{ $m->mapel_nama }}</option>@endforeach
            </select>
            <a href="{{ route('admin/impor') }}" class="btn btn-outline"><i class="bi bi-file-earmark-excel"></i> Impor Excel</a>
        </x-slot:actions>
        <x-slot:columns>
            <th data-col="no" class="w-12">No</th>
            <th data-col="avatar_url" data-cell="avatar" class="no-sort w-16">Foto</th>
            <th data-col="nama_guru">Nama</th>
            <th data-col="nip_guru">NIP</th>
            <th data-col="username" class="no-sort">Username</th>
            <th data-col="email" class="no-sort">Email</th>
            <th data-col="mapel" data-cell="badges" class="no-sort">Mapel yang diampu</th>
            <th data-col="no_hp" class="no-sort">No. HP</th>
            <th data-col="actions" class="no-sort text-right">Aksi</th>
        </x-slot:columns>
        <x-slot:fields>
            <x-admin.field name="nip_guru" label="NIP" maxlength="100" required />
            <x-admin.field name="nama_guru" label="Nama Lengkap" maxlength="200" required />
            <x-admin.field name="username" label="Username (untuk login)" maxlength="50" autocomplete="off" optional hint="Huruf kecil/angka. Kosongkan untuk memakai NIP." />
            <div data-field>
                <x-admin.field name="email" label="Email" type="email" maxlength="191" data-lock-on-edit required />
                <p class="field-hint" data-create-only>Password awal: <strong>guru123</strong>. Guru dapat menggantinya di halaman profil.</p>
            </div>
            <fieldset class="sm:col-span-2" data-field>
                <legend class="label">Mapel yang diampu</legend>
                <div class="grid max-h-40 gap-1 overflow-y-auto rounded-xl border border-slate-200 bg-white p-2 sm:grid-cols-2">
                    @forelse ($mapel as $m)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1 text-sm hover:bg-slate-50"><input type="checkbox" name="mapel_ids[]" value="{{ $m->id }}" data-fill="mapel_ids" class="check"> {{ $m->mapel_nama }}</label>
                    @empty
                        <p class="p-2 text-sm text-slate-500">Belum ada mata pelajaran. Tambahkan dulu di menu Mata Pelajaran.</p>
                    @endforelse
                </div>
                <p class="field-hint">Centang semua mapel yang bisa diajar guru ini.</p>
            </fieldset>
            <x-admin.field name="mapel_utama_id" label="Mapel utama" as="select" optional hint="Harus salah satu yang dicentang. Kosongkan untuk memakai yang pertama.">
                <option value="">- otomatis -</option>
                @foreach ($mapel as $m)<option value="{{ $m->id }}">{{ $m->mapel_nama }}</option>@endforeach
            </x-admin.field>
            <x-admin.field name="jenis_kelamin" label="Jenis Kelamin" as="select" required>
                <option value="">- pilih -</option>
                <option value="Laki-Laki">Laki-Laki</option>
                <option value="Perempuan">Perempuan</option>
            </x-admin.field>
            <x-admin.field name="no_hp" label="No. HP" maxlength="100" inputmode="tel" required />
            <x-admin.field name="tanggal_lahir" label="Tanggal Lahir" type="date" required />
            <x-admin.field name="avatar" label="Foto" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG, atau WEBP, maksimal 500 KB." optional />
            <x-admin.field name="password" label="Password Baru" type="password" class="sm:col-span-2" minlength="6" autocomplete="new-password" hint="Kosongkan jika tidak diubah." data-edit-only hidden optional />
        </x-slot:fields>
    </x-admin.crud>
@endsection
