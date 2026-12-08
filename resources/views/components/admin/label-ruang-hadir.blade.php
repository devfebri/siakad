{{-- Penanda kecil bahwa data kehadiran berasal dari aplikasi Ruang Hadir. --}}
<span {{ $attributes->class(['badge badge-primary']) }} title="Dicatat oleh Ruang Hadir"><i class="bi bi-qr-code-scan"></i> {{ $slot->isEmpty() ? 'Ruang Hadir' : $slot }}</span>
