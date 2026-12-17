{{-- Daftar lembar nilai. Butuh $lembar (koleksi Penilaian), $role, $kosong. --}}
<div class="overflow-x-auto p-2">
    <table class="table-clean">
        <thead><tr><th>Kelas</th><th>Mata Pelajaran</th><th>Guru</th><th>Semester</th><th>Status</th><th></th></tr></thead>
        <tbody>
            @forelse ($lembar as $l)
                <tr>
                    <td class="font-semibold">{{ $l->rombel?->nama_kelas ?? '-' }}</td>
                    <td>{{ $l->mapel?->mapel_nama ?? '-' }}</td>
                    <td>{{ $l->guru?->nama_guru ?? '-' }}</td>
                    <td class="text-xs">{{ $l->semester?->label }}</td>
                    <td><span class="badge badge-{{ $l->statusInfo()['badge'] }}">{{ $l->statusInfo()['label'] }}</span></td>
                    <td class="text-right"><a href="{{ route($role.'/nilai.lembar', $l) }}" class="btn btn-soft btn-sm"><i class="bi bi-eye"></i> Lihat</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-slate-500">{{ $kosong }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
