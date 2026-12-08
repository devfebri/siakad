<?php

namespace Tests\Feature;

use App\JadwalDraf;
use App\JamPelajaranTemplate;
use App\Kelas;
use App\Mapel;
use App\Sekolah;
use App\Support\Akademik;
use App\Support\AksesSekolah;
use App\Support\JamPelajaranService as Jam;
use App\Support\SekolahAktif;
use App\TahunAjaran;
use App\TugasMengajar;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Tahap 3 penjadwalan: template jam pelajaran (bel) per tahun ajaran. */
class JamPelajaranTest extends TestCase
{
    use RefreshDatabase;

    private TahunAjaran $ta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ta = TahunAjaran::findOrFail(Akademik::semesterAktif()->tahun_ajaran_id);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function oto(array $extra = []): array
    {
        return Jam::otomatis($extra + ['jam_masuk' => '07:00', 'durasi' => 40, 'jumlah_jam' => 8, 'istirahat' => [['setelah' => 3, 'menit' => 15], ['setelah' => 6, 'menit' => 30]]]);
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['tahun_ajaran_id' => $this->ta->id, 'nama' => 'Normal', 'hari' => [1, 2, 3, 4], 'slots' => $this->oto()];
    }

    // ------------------------------------------------------------ pembuat otomatis

    public function test_pembuat_otomatis_menyusun_slot_untuk_durasi_35_40_45(): void
    {
        foreach ([35 => '07:35', 40 => '07:40', 45 => '07:45'] as $durasi => $selesaiJam1) {
            $slot = $this->oto(['durasi' => $durasi]);

            $this->assertCount(10, $slot, "8 jam pelajaran + 2 istirahat (durasi {$durasi})");
            $this->assertSame(['pelajaran', 'Jam ke-1', '07:00', $selesaiJam1], [$slot[0]['jenis'], $slot[0]['label'], $slot[0]['mulai'], $slot[0]['selesai']]);
            $this->assertSame(['istirahat', 15], [$slot[3]['jenis'], (strtotime($slot[3]['selesai']) - strtotime($slot[3]['mulai'])) / 60]);
            $this->assertSame($slot[2]['selesai'], $slot[3]['mulai'], 'istirahat langsung setelah jam ke-3');
            $this->assertSame(8, count(array_filter($slot, fn ($s) => $s['jenis'] === 'pelajaran')));
            foreach ($slot as $i => $s) {
                $i > 0 && $this->assertSame($slot[$i - 1]['selesai'], $s['mulai'], 'tanpa celah dan tanpa tumpang tindih');
            }
        }
        $this->assertSame('13:05', $this->oto()[9]['selesai']);
    }

    public function test_kegiatan_awal_menggeser_jam_pertama_dan_istirahat_di_ujung_diabaikan(): void
    {
        $slot = $this->oto(['kegiatan_menit' => 30, 'kegiatan_label' => 'Upacara', 'jumlah_jam' => 4, 'istirahat' => [['setelah' => 4, 'menit' => 15], ['setelah' => 2, 'menit' => 0]]]);

        $this->assertSame(['kegiatan', 'Upacara', '07:00', '07:30'], [$slot[0]['jenis'], $slot[0]['label'], $slot[0]['mulai'], $slot[0]['selesai']]);
        $this->assertSame('07:30', $slot[1]['mulai']);
        $this->assertCount(5, $slot, 'upacara + 4 jam; istirahat setelah jam terakhir dan yang 0 menit tidak dibuat');
    }

    public function test_pembuat_otomatis_menolak_jam_yang_melewati_tengah_malam(): void
    {
        $this->expectException(ValidationException::class);
        $this->oto(['jam_masuk' => '23:00', 'jumlah_jam' => 5]);
    }

    // ------------------------------------------------------------ pemeriksaan slot

    public function test_slot_dinomori_ulang_dan_jam_berurutan_diterima(): void
    {
        $hasil = Jam::rapikan([
            ['jenis' => 'kegiatan', 'mulai' => '07:00', 'selesai' => '07:30'],
            ['jenis' => 'pelajaran', 'mulai' => '07:30', 'selesai' => '08:10'],
            ['jenis' => 'istirahat', 'mulai' => '08:10', 'selesai' => '08:25'],
            ['jenis' => 'pelajaran', 'mulai' => '08:25', 'selesai' => '09:05', 'label' => 'Matematika pagi'],
        ]);

        $this->assertSame([null, 1, null, 2], array_column($hasil, 'jam_ke'));
        $this->assertSame([1, 2, 3, 4], array_column($hasil, 'urutan'));
        $this->assertSame('Jam ke-1', $hasil[1]['label']);
        $this->assertSame('Matematika pagi', $hasil[3]['label']);
    }

    #[DataProvider('slotTidakSah')]
    public function test_slot_tidak_sah_ditolak(array $slots, string $kunci): void
    {
        try {
            Jam::rapikan($slots);
            $this->fail('Seharusnya ditolak');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kunci, $e->errors());
        }
    }

    public static function slotTidakSah(): array
    {
        $p = fn ($m, $s) => ['jenis' => 'pelajaran', 'mulai' => $m, 'selesai' => $s];

        return [
            'bertumpuk' => [[$p('07:00', '07:40'), $p('07:30', '08:10')], 'slots.1.mulai'],
            'tidak berurutan' => [[$p('08:00', '08:40'), $p('07:00', '07:40')], 'slots.1.mulai'],
            'selesai sebelum mulai' => [[$p('07:40', '07:00')], 'slots.0.selesai'],
            'selesai sama dengan mulai' => [[$p('07:00', '07:00')], 'slots.0.selesai'],
            'format jam rusak' => [[$p('7 pagi', '08:00')], 'slots.0.mulai'],
            'jam tidak ada' => [[$p('25:00', '26:00')], 'slots.0.mulai'],
            'jenis tidak dikenal' => [[['jenis' => 'rapat', 'mulai' => '07:00', 'selesai' => '08:00'], $p('08:00', '08:40')], 'slots.0.jenis'],
            'tanpa jam pelajaran' => [[['jenis' => 'istirahat', 'mulai' => '09:00', 'selesai' => '09:15']], 'slots'],
        ];
    }

    // ------------------------------------------------------------ simpan lewat antarmuka

    public function test_admin_membuat_mengubah_dan_menghapus_template(): void
    {
        $this->actingAs($this->admin());

        $res = $this->postJson('/admin/jam-pelajaran', $this->payload())->assertCreated();
        $id = $res->json('templates.0.id');
        $this->assertSame([1, 2, 3, 4], $res->json('templates.0.hari'));
        $this->assertCount(10, $res->json('templates.0.slots'));
        $this->assertSame(8, JamPelajaranTemplate::first()->slots->whereNotNull('jam_ke')->count());

        $this->putJson("/admin/jam-pelajaran/{$id}", $this->payload(['nama' => 'Senin–Kamis', 'slots' => $this->oto(['jumlah_jam' => 6])]))->assertOk();
        $this->assertSame('Senin–Kamis', JamPelajaranTemplate::first()->nama);
        $this->assertSame(7, JamPelajaranTemplate::first()->slots()->count(), 'slot lama diganti seluruhnya (6 jam + 1 istirahat; istirahat setelah jam terakhir tidak dibuat)');

        $this->deleteJson("/admin/jam-pelajaran/{$id}")->assertOk();
        $this->assertSame([0, 0], [JamPelajaranTemplate::count(), \App\JamPelajaranSlot::count()]);
    }

    public function test_satu_hari_hanya_boleh_memakai_satu_template(): void
    {
        $this->actingAs($this->admin());
        $this->postJson('/admin/jam-pelajaran', $this->payload())->assertCreated();

        $this->postJson('/admin/jam-pelajaran', $this->payload(['nama' => 'Lain', 'hari' => [4, 5]]))->assertStatus(422)->assertJsonValidationErrors('hari');
        $this->postJson('/admin/jam-pelajaran', $this->payload(['nama' => 'Jumat', 'hari' => [5]]))->assertCreated();

        $jumat = JamPelajaranTemplate::where('nama', 'Jumat')->first();
        $this->putJson("/admin/jam-pelajaran/{$jumat->id}", $this->payload(['nama' => 'Jumat', 'hari' => [5, 1]]))->assertStatus(422);
        $this->putJson("/admin/jam-pelajaran/{$jumat->id}", $this->payload(['nama' => 'Jumat baru', 'hari' => [5]]))->assertOk(); // hari sendiri tidak dianggap bentrok
    }

    public function test_hari_harus_hari_sekolah_dan_isian_divalidasi(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/admin/jam-pelajaran', $this->payload(['hari' => [6]]))->assertStatus(422)->assertJsonValidationErrors('hari.0'); // 5 hari sekolah
        config(['akademik.hari_sekolah' => 6]);
        $this->postJson('/admin/jam-pelajaran', $this->payload(['hari' => [6]]))->assertCreated();

        $this->postJson('/admin/jam-pelajaran', $this->payload(['nama' => '', 'hari' => [1]]))->assertStatus(422)->assertJsonValidationErrors('nama');
        $this->postJson('/admin/jam-pelajaran', $this->payload(['hari' => []]))->assertStatus(422)->assertJsonValidationErrors('hari');
        $this->postJson('/admin/jam-pelajaran', $this->payload(['hari' => [1], 'slots' => [['jenis' => 'pelajaran', 'mulai' => '08:00', 'selesai' => '07:00']]]))->assertStatus(422)->assertJsonValidationErrors('slots.0.selesai');
    }

    public function test_jumat_sabtu_dan_minggu_bisa_dipakai_bila_hari_sekolah_tujuh(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/admin/jam-pelajaran', $this->payload(['nama' => 'Akhir pekan', 'hari' => [7]]))->assertStatus(422)->assertJsonValidationErrors('hari.0');
        config(['akademik.hari_sekolah' => 7]);
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], \App\Support\PengaturanAkademik::hariSekolah());
        $this->postJson('/admin/jam-pelajaran', $this->payload(['nama' => 'Akhir pekan', 'hari' => [6, 7]]))->assertCreated();
        $this->get('/admin/jam-pelajaran')->assertOk()->assertSee('Minggu');
    }

    public function test_pembuat_otomatis_lewat_antarmuka(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/admin/jam-pelajaran/otomatis', ['jam_masuk' => '07:15', 'durasi' => 45, 'jumlah_jam' => 3, 'istirahat' => [['setelah' => 2, 'menit' => 20]]])
            ->assertOk()->assertJsonCount(4, 'slots')->assertJsonPath('slots.0.mulai', '07:15')->assertJsonPath('slots.0.selesai', '08:00');
        $this->postJson('/admin/jam-pelajaran/otomatis', ['jam_masuk' => '07:15', 'durasi' => 5, 'jumlah_jam' => 3])->assertStatus(422)->assertJsonValidationErrors('durasi');
        $this->postJson('/admin/jam-pelajaran/otomatis', ['jam_masuk' => '07:15', 'durasi' => 40, 'jumlah_jam' => 40])->assertStatus(422)->assertJsonValidationErrors('jumlah_jam');
    }

    public function test_salin_dari_tahun_ajaran_sebelumnya(): void
    {
        $this->actingAs($this->admin());
        Jam::simpan(null, $this->ta->id, 'Normal', [1, 2, 3, 4], $this->oto());
        Jam::simpan(null, $this->ta->id, 'Jumat', [5], $this->oto(['jumlah_jam' => 4, 'istirahat' => []]));

        $baru = TahunAjaran::buat('2027/2028');
        $baru->update(['status' => 'draf', 'dari_tahun_id' => $this->ta->id]);
        Jam::simpan(null, $baru->id, 'Sudah ada', [4], $this->oto(['jumlah_jam' => 2, 'istirahat' => []]));

        $res = $this->postJson('/admin/jam-pelajaran/salin', ['tahun_ajaran_id' => $baru->id])->assertOk();

        $this->assertStringContainsString('1 template disalin', $res->json('message'));
        $this->assertStringContainsString('1 dilewati', $res->json('message')); // Normal bentrok di hari Kamis
        $this->assertEqualsCanonicalizing(['Sudah ada', 'Jumat'], JamPelajaranTemplate::where('tahun_ajaran_id', $baru->id)->pluck('nama')->all());
        $this->assertSame(4, JamPelajaranTemplate::where('tahun_ajaran_id', $baru->id)->where('nama', 'Jumat')->first()->slots->where('jenis', 'pelajaran')->count());
        $this->postJson('/admin/jam-pelajaran/salin', ['tahun_ajaran_id' => $this->ta->id])->assertStatus(422)->assertJsonValidationErrors('dari_id');
    }

    public function test_slot_hari_mencari_template_menurut_hari(): void
    {
        $semester = Akademik::semesterAktif();
        Jam::simpan(null, $this->ta->id, 'Normal', [1, 2], $this->oto());
        Jam::simpan(null, $this->ta->id, 'Jumat', [5], $this->oto(['jumlah_jam' => 4, 'istirahat' => []]));

        $this->assertCount(10, Jam::slotHari($semester, 2));
        $this->assertCount(4, Jam::slotHari($semester, 5));
        $this->assertNull(Jam::slotHari($semester, 3), 'hari tanpa template tidak bisa diisi');
    }

    // ------------------------------------------------------------ hubungan dengan draf

    private function drafDiJam(int $jamKeMulai, int $jamKeSelesai, int $hari = 1): JadwalDraf
    {
        $semester = Akademik::semesterAktif();
        $rombel = Kelas::firstOrCreate(['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $this->ta->id]);
        $mapel = Mapel::firstOrCreate(['mapel_nama' => 'Matematika']);
        $tugas = TugasMengajar::firstOrCreate(['semester_id' => $semester->id, 'rombel_id' => $rombel->id, 'mapel_id' => $mapel->id], ['jp_per_minggu' => 4]);
        $slot = \App\Support\JadwalDrafService::hitungSlot($semester, $hari, $jamKeMulai, $jamKeSelesai);

        return JadwalDraf::create(['semester_id' => $semester->id, 'rombel_id' => $rombel->id, 'tugas_mengajar_id' => $tugas->id, 'hari' => $hari, 'jam_ke_mulai' => $jamKeMulai, 'jam_ke_selesai' => $jamKeSelesai, 'jp' => $slot['jp'], 'jam_mulai' => $slot['mulai'], 'jam_selesai' => $slot['selesai']]);
    }

    public function test_mengubah_jam_template_menyesuaikan_draf_yang_memakainya(): void
    {
        $this->actingAs($this->admin());
        $template = Jam::simpan(null, $this->ta->id, 'Normal', [1], $this->oto());
        $draf = $this->drafDiJam(1, 2);
        $this->assertSame(['07:00:00', '08:20:00'], [$draf->jam_mulai, $draf->jam_selesai]);

        $this->putJson("/admin/jam-pelajaran/{$template->id}", $this->payload(['hari' => [1], 'slots' => $this->oto(['jam_masuk' => '06:30', 'durasi' => 45])]))->assertOk();

        $draf->refresh();
        $this->assertSame(['06:30:00', '08:00:00'], [$draf->jam_mulai, $draf->jam_selesai], 'jam ke-1 sampai ke-2 mengikuti jam baru');
    }

    public function test_template_tidak_bisa_mengubah_jam_yang_dipakai_draf_menjadi_hilang_atau_terpotong(): void
    {
        $this->actingAs($this->admin());
        $template = Jam::simpan(null, $this->ta->id, 'Normal', [1], $this->oto());
        $draf = $this->drafDiJam(3, 3);
        $dipakai = fn (array $slots, array $hari = [1]) => $this->putJson("/admin/jam-pelajaran/{$template->id}", $this->payload(['hari' => $hari, 'slots' => $slots]));

        $dipakai($this->oto(['jumlah_jam' => 2]))->assertStatus(409)->assertJsonPath('message', fn ($m) => str_contains($m, 'jam ke-3'));
        $dipakai($this->oto(), [2])->assertStatus(409)->assertJsonPath('message', fn ($m) => str_contains($m, 'dilepas'));
        $this->deleteJson("/admin/jam-pelajaran/{$template->id}")->assertStatus(409);

        $this->assertSame(8, JamPelajaranTemplate::first()->slots->where('jenis', 'pelajaran')->count(), 'tidak ada yang berubah');
        $draf->delete();
        $dipakai($this->oto(['jumlah_jam' => 2]))->assertOk();
    }

    // ------------------------------------------------------------ penjagaan

    public function test_hanya_admin_dan_tahun_ditutup_baca_saja(): void
    {
        foreach (['guru', 'siswa'] as $peran) {
            $this->actingAs(User::factory()->create(['role' => $peran]))->get('/admin/jam-pelajaran')->assertRedirect();
            $this->postJson('/admin/jam-pelajaran', [])->assertForbidden();
        }

        $this->actingAs($this->admin());
        $template = Jam::simpan(null, $this->ta->id, 'Normal', [1], $this->oto());
        $this->get('/admin/jam-pelajaran')->assertOk()->assertSee('Normal')->assertSee('Buat otomatis');

        $this->ta->update(['status' => 'ditutup']);
        $this->postJson('/admin/jam-pelajaran', $this->payload(['nama' => 'Baru', 'hari' => [2]]))->assertStatus(409);
        $this->putJson("/admin/jam-pelajaran/{$template->id}", $this->payload(['hari' => [1]]))->assertStatus(409);
        $this->deleteJson("/admin/jam-pelajaran/{$template->id}")->assertStatus(409);
        $this->ta->update(['status' => 'aktif']);

        $this->sekolah->update(['tanpa_batas' => false]);
        AksesSekolah::lupakan();
        $this->postJson('/admin/jam-pelajaran', $this->payload(['nama' => 'Baru', 'hari' => [2]]))->assertStatus(403)->assertJsonPath('baca_saja', true);
    }

    public function test_template_sekolah_lain_terpisah(): void
    {
        $lain = Sekolah::create(['nama' => 'Sekolah Lain', 'subdomain' => 'lain', 'jenjang' => 'SMP', 'status' => 'aktif', 'tanpa_batas' => true]);
        $taLain = SekolahAktif::jalankan($lain, function () {
            $ta = TahunAjaran::buat('2026/2027');
            Jam::simpan(null, $ta->id, 'Rahasia Sekolah Lain', [1], $this->oto());

            return $ta;
        });

        $this->actingAs($this->admin());
        $this->assertSame(0, JamPelajaranTemplate::count());
        $this->get('/admin/jam-pelajaran')->assertOk()->assertDontSee('Rahasia Sekolah Lain');
        $this->postJson('/admin/jam-pelajaran', $this->payload(['tahun_ajaran_id' => $taLain->id]))->assertStatus(422)->assertJsonValidationErrors('tahun_ajaran_id');
        $idLain = SekolahAktif::jalankan($lain, fn () => JamPelajaranTemplate::first()->id);
        $this->putJson("/admin/jam-pelajaran/{$idLain}", $this->payload())->assertNotFound();
        $this->deleteJson("/admin/jam-pelajaran/{$idLain}")->assertNotFound();
    }
}
