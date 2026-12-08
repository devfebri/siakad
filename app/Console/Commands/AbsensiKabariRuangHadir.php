<?php

namespace App\Console\Commands;

use App\Absensi;
use App\Scopes\SekolahScope;
use App\Wa\Kabar;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Ruang Hadir menulis absensi langsung ke database sehingga WaObserver tidak terpicu.
 * Command ini mengabari orang tua siswa yang alpa. Pengiriman ganda dicegah dua lapis:
 * kolom notifikasi_wa_at, dan referensi unik di wa_log (sama dengan yang dipakai input manual).
 */
class AbsensiKabariRuangHadir extends Command
{
    /** Baris yang lebih lama dari ini tidak dikabarkan, supaya data lama tidak terkirim mendadak. */
    public const BATAS_HARI = 2;

    protected $signature = 'absensi:kabari-ruang-hadir';

    protected $description = 'Kirim notifikasi WhatsApp untuk siswa alpa yang dicatat Ruang Hadir';

    public function handle(): int
    {
        $diproses = 0;

        // Hanya baris alpa yang ditandai: baris berstatus lain masih bisa berubah menjadi alpa.
        Absensi::withoutGlobalScope(SekolahScope::class)
            ->where('sumber', Absensi::SUMBER_RUANG_HADIR)
            ->where('status', 'alpa')
            ->whereNull('notifikasi_wa_at')
            ->whereNotNull('sekolah_id')
            ->whereDate('tanggal', '>=', today()->subDays(self::BATAS_HARI)->toDateString())
            ->chunkById(200, function ($baris) use (&$diproses) {
                foreach ($baris as $absensi) {
                    try {
                        Kabar::alpa($absensi);
                        DB::table('absensi')->where('id', $absensi->id)->update(['notifikasi_wa_at' => now()]);
                        $diproses++;
                    } catch (\Throwable $e) {
                        report($e); // penanda tetap kosong: dicoba lagi pada jadwal berikutnya
                    }
                }
            });

        $this->info("{$diproses} baris absensi diproses.");

        return self::SUCCESS;
    }
}
