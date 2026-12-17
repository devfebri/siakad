{{-- Alasan usulan kenaikan masih terkunci. Butuh $nilai dari KelengkapanNilai::rombel(). --}}
<div class="border-b border-amber-100 bg-amber-50 px-5 py-3 text-sm text-amber-800">
    <p class="font-semibold"><i class="bi bi-lock"></i> Usulan kenaikan belum bisa diisi: {{ $nilai['pesan'] }}.</p>
    @if ($nilai['belum'])
        <p class="mt-1">Nilai akhir belum lengkap atau belum divalidasi Kepala Sekolah: {{ implode(', ', $nilai['belum']) }}.</p>
    @endif
</div>
