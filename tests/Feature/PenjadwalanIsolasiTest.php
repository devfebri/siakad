<?php

namespace Tests\Feature;

use App\Guru;
use App\GuruMapel;
use App\Jadwal;
use App\JadwalDraf;
use App\JadwalTerbitLog;
use App\JamPelajaranSlot;
use App\JamPelajaranTemplate;
use App\KetersediaanGuru;
use App\Kelas;
use App\Mapel;
use App\Sekolah;
use App\StrukturKurikulum;
use App\Support\Akademik;
use App\Support\JamPelajaranService as Jam;
use App\Support\SekolahAktif;
use App\TugasMengajar;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Semua tabel penjadwalan terikat sekolah: data satu sekolah tidak terlihat dan tidak bisa diubah dari sekolah lain. */
class PenjadwalanIsolasiTest extends TestCase
{
    use RefreshDatabase;

    /** Isi lengkap satu sekolah; dikembalikan jumlah baris tiap tabel. @return array<string, int> */
    private function isi(Sekolah $sekolah): array
    {
        return SekolahAktif::jalankan($sekolah, function () {
            $semester = Akademik::semesterAktif();
            $ta = $semester->tahun_ajaran_id;
            $rombel = Kelas::create(['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $ta]);
            $mapel = Mapel::create(['mapel_nama' => 'Matematika']);
            $guru = Guru::create(['nip_guru' => 'g', 'nama_guru' => 'Guru', 'jenis_kelamin' => 'Laki-Laki', 'no_hp' => '1', 'tanggal_lahir' => '1980-01-01', 'mapel_id' => $mapel->id, 'user_id' => User::factory()->create(['role' => 'guru'])->id]);
            StrukturKurikulum::create(['tahun_ajaran_id' => $ta, 'tingkat' => 7, 'mapel_id' => $mapel->id, 'jp_per_minggu' => 4]);
            Jam::simpan(null, $ta, 'Normal', [1], Jam::otomatis(['jam_masuk' => '07:00', 'durasi' => 40, 'jumlah_jam' => 2]));
            $tugas = TugasMengajar::create(['semester_id' => $semester->id, 'rombel_id' => $rombel->id, 'mapel_id' => $mapel->id, 'guru_id' => $guru->id, 'jp_per_minggu' => 4]);
            JadwalDraf::create(['semester_id' => $semester->id, 'rombel_id' => $rombel->id, 'tugas_mengajar_id' => $tugas->id, 'hari' => 1, 'jam_ke_mulai' => 1, 'jam_ke_selesai' => 1, 'jp' => 1, 'jam_mulai' => '07:00:00', 'jam_selesai' => '07:40:00']);
            KetersediaanGuru::create(['guru_id' => $guru->id, 'semester_id' => $semester->id, 'hari' => 2, 'mulai' => '07:00:00', 'selesai' => '09:00:00']);
            JadwalTerbitLog::create(['semester_id' => $semester->id, 'berlaku_mulai' => '2026-07-01', 'ringkasan' => ['ditambah' => 0, 'diakhiri' => 0, 'tetap' => 0, 'guru_ids' => []]]);
            Jadwal::create(['kelas_id' => $rombel->id, 'mapel_id' => $mapel->id, 'guru_id' => $guru->id, 'hari' => 1, 'jam_mulai' => '07:00:00', 'jam_selesai' => '07:40:00', 'semester_id' => $semester->id, 'berlaku_mulai' => '2026-07-01']);

            return [
                'guru_mapel' => GuruMapel::count(), 'struktur' => StrukturKurikulum::count(), 'tugas' => TugasMengajar::count(), 'template' => JamPelajaranTemplate::count(),
                'slot' => JamPelajaranSlot::count(), 'draf' => JadwalDraf::count(), 'ketersediaan' => KetersediaanGuru::count(), 'log' => JadwalTerbitLog::count(), 'jadwal' => Jadwal::count(),
            ];
        });
    }

    public function test_setiap_tabel_penjadwalan_hanya_terlihat_di_sekolahnya_sendiri(): void
    {
        $lain = Sekolah::create(['nama' => 'Sekolah Lain', 'subdomain' => 'lain', 'jenjang' => 'SMP', 'status' => 'aktif', 'tanpa_batas' => true]);
        $punyaLain = $this->isi($lain);
        $punyaSaya = $this->isi($this->sekolah);

        $this->assertSame(array_fill_keys(array_keys($punyaSaya), 0), array_map(fn () => 0, $punyaSaya));
        $this->assertSame(['guru_mapel' => 1, 'struktur' => 1, 'tugas' => 1, 'template' => 1, 'slot' => 2, 'draf' => 1, 'ketersediaan' => 1, 'log' => 1, 'jadwal' => 1], $punyaSaya, 'tiap sekolah hanya melihat isinya sendiri');
        $this->assertSame($punyaSaya, $punyaLain);

        // tanpa konteks sekolah (panel platform, console) semuanya terlihat; dengan konteks, hanya milik sendiri
        $semua = SekolahAktif::jalankan(null, fn () => [GuruMapel::count(), StrukturKurikulum::count(), TugasMengajar::count(), JamPelajaranTemplate::count(), JamPelajaranSlot::count(), JadwalDraf::count(), KetersediaanGuru::count(), JadwalTerbitLog::count()]);
        $this->assertSame([2, 2, 2, 2, 4, 2, 2, 2], $semua);
    }

    public function test_baris_baru_otomatis_memakai_sekolah_aktif(): void
    {
        $this->isi($this->sekolah);

        foreach ([GuruMapel::class, StrukturKurikulum::class, TugasMengajar::class, JamPelajaranTemplate::class, JamPelajaranSlot::class, JadwalDraf::class, KetersediaanGuru::class, JadwalTerbitLog::class] as $model) {
            $this->assertSame($this->sekolah->id, $model::firstOrFail()->sekolah_id, $model);
        }
    }

    public function test_perintah_pembangun_hanya_menyentuh_sekolah_yang_dipilih_dan_aman_diulang(): void
    {
        $lain = Sekolah::create(['nama' => 'Sekolah Lain', 'subdomain' => 'lain', 'jenjang' => 'SMP', 'status' => 'aktif', 'tanpa_batas' => true]);
        foreach ([$this->sekolah, $lain] as $s) {
            SekolahAktif::jalankan($s, function () {
                $semester = Akademik::semesterAktif();
                $rombel = Kelas::create(['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $semester->tahun_ajaran_id]);
                $mapel = Mapel::create(['mapel_nama' => 'IPA']);
                $guru = Guru::create(['nip_guru' => 'g', 'nama_guru' => 'Guru', 'jenis_kelamin' => 'Laki-Laki', 'no_hp' => '1', 'tanggal_lahir' => '1980-01-01', 'mapel_id' => $mapel->id, 'user_id' => User::factory()->create(['role' => 'guru'])->id]);
                Jadwal::create(['kelas_id' => $rombel->id, 'mapel_id' => $mapel->id, 'guru_id' => $guru->id, 'hari' => 1, 'jam_mulai' => '07:00:00', 'jam_selesai' => '07:40:00', 'semester_id' => $semester->id]);
            });
        }
        $hitung = fn (Sekolah $s) => SekolahAktif::jalankan($s, fn () => [TugasMengajar::count(), JadwalDraf::count()]);

        $this->artisan('jadwal:bangun-tugas-mengajar', ['--sekolah' => 'lain'])->assertSuccessful()->expectsOutputToContain('1 tugas mengajar dan 1 blok draf');
        $this->assertSame([[0, 0], [1, 1]], [$hitung($this->sekolah), $hitung($lain)], 'hanya sekolah yang dipilih');

        $this->artisan('jadwal:bangun-tugas-mengajar')->assertSuccessful(); // semua sekolah
        $this->artisan('jadwal:bangun-tugas-mengajar')->assertSuccessful()->expectsOutputToContain('0 tugas mengajar dan 0 blok draf'); // diulang: tidak ada yang bertambah
        $this->assertSame([[1, 1], [1, 1]], [$hitung($this->sekolah), $hitung($lain)]);
        $this->assertSame(2, Jadwal::withoutGlobalScopes()->count(), 'jadwal yang berlaku tidak diubah');
        $this->assertSame(2, Jadwal::withoutGlobalScopes()->whereNull('berlaku_mulai')->count());

        $this->artisan('jadwal:bangun-tugas-mengajar', ['--sekolah' => 'tidak-ada'])->assertFailed();
    }
}
