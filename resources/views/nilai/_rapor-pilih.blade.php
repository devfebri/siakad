{{-- Pilih kelas dan siswa untuk membuka rapor. Butuh $kelas dan $role. --}}
<div class="card mt-6" x-data="{
        kelas: '', siswa: '', daftar: [],
        async muat() {
            this.siswa = ''; this.daftar = [];
            if (!this.kelas) return;
            const res = await fetch(@js(route($role.'/nilai.daftar')) + '?kelas_id=' + this.kelas, { headers: { Accept: 'application/json' } });
            if (res.ok) this.daftar = (await res.json()).siswa; else window.toast('Daftar siswa gagal dimuat.', 'error');
        },
    }">
    <div class="card-header">Rapor Siswa</div>
    <div class="grid gap-4 p-5 sm:grid-cols-3">
        <div><label for="r-kelas" class="label">Kelas</label>
            <select id="r-kelas" x-model="kelas" @change="muat()" class="select"><option value="">- pilih -</option>@foreach ($kelas as $k)<option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>@endforeach</select></div>
        <div class="sm:col-span-2"><label for="r-siswa" class="label">Siswa</label>
            <select id="r-siswa" x-model="siswa" class="select"><option value="">- pilih siswa -</option><template x-for="s in daftar" :key="s.id"><option :value="s.id" x-text="s.nama"></option></template></select></div>
        <div class="sm:col-span-3">
            <a :href="siswa ? @js(url($role.'/rapor')) + '/' + siswa : '#'" class="btn btn-primary" :class="siswa ? '' : 'pointer-events-none opacity-50'"><i class="bi bi-file-earmark-text"></i> Buka Rapor</a>
            <span class="ml-2 text-xs text-slate-500">Rapor hanya memuat nilai yang sudah divalidasi.</span>
        </div>
    </div>
</div>
