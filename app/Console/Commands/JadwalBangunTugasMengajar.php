<?php

namespace App\Console\Commands;

use App\Sekolah;
use App\Semester;
use App\Support\JadwalLama;
use App\Support\SekolahAktif;
use Illuminate\Console\Command;

/**
 * Migrasi satu kali: jadwal yang dibuat sebelum ada Tugas Mengajar dijadikan tugas mengajar dan draf, supaya sekolah yang sudah berjalan
 * langsung punya data awal di menu Susun Jadwal. Aman dijalankan berulang (yang sudah ada dilewati) dan tidak mengubah jadwal yang berlaku.
 * Tombol "Bangun draf dari jadwal lama" di tab Terbitkan memakai logika yang sama untuk satu sekolah.
 */
class JadwalBangunTugasMengajar extends Command
{
    protected $signature = 'jadwal:bangun-tugas-mengajar {--sekolah= : subdomain satu sekolah (bawaan: semua sekolah aktif)} {--semester= : id semester (bawaan: semester aktif)}';

    protected $description = 'Bangun tugas mengajar dan draf jadwal dari jadwal lama (aman diulang)';

    public function handle(): int
    {
        $sekolah = Sekolah::where('status', 'aktif')->when($this->option('sekolah'), fn ($q, $s) => $q->where('subdomain', strtolower((string) $s)))->get();
        if ($sekolah->isEmpty()) {
            $this->error('Tidak ada sekolah aktif yang cocok.');

            return self::FAILURE;
        }

        $jumlah = ['tugas' => 0, 'draf' => 0, 'dilewati' => 0];

        foreach ($sekolah as $s) {
            $hasil = SekolahAktif::jalankan($s, function () use ($s) {
                $semester = $this->option('semester') ? Semester::find((int) $this->option('semester')) : Semester::where('aktif', true)->first();
                if (! $semester) {
                    $this->warn("{$s->nama}: tidak ada semester yang cocok, dilewati.");

                    return null;
                }

                return JadwalLama::bangun($semester);
            });

            if ($hasil) {
                $this->line("{$s->nama}: {$hasil['tugas']} tugas mengajar, {$hasil['draf']} blok draf".($hasil['dilewati'] ? ", {$hasil['dilewati']} baris dilewati (lebih dari satu guru untuk satu rombel-mapel)" : '').'.');
                foreach ($jumlah as $k => $v) {
                    $jumlah[$k] += $hasil[$k];
                }
            }
        }

        $this->info("Selesai: {$jumlah['tugas']} tugas mengajar dan {$jumlah['draf']} blok draf dibuat.");

        return self::SUCCESS;
    }
}
