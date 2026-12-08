<?php

namespace Tests\Feature;

use App\Guru;
use App\Jadwal;
use App\JadwalDraf;
use App\JadwalTerbitLog;
use App\Kelas;
use App\Mapel;
use App\PengaturanWa;
use App\Semester;
use App\StrukturKurikulum;
use App\Support\Akademik;
use App\Support\AksesSekolah;
use App\Support\Api\Sumber;
use App\Support\Integrasi;
use App\Support\JamPelajaranService as Jam;
use App\Support\JadwalTerbitService as Terbit;
use App\TugasMengajar;
use App\User;
use App\Wa\Driver\FakeSender;
use App\WaLog;
use App\WebhookLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Tahap 5 penjadwalan: menerbitkan draf, berlaku per tanggal, riwayat tetap utuh, dan pemberitahuan ke guru. */
class TerbitJadwalTest extends TestCase
{
    use RefreshDatabase;

    private Semester $semester;
    private Kelas $a7;
    private Kelas $b7;
    private Guru $budi;
    private Guru $sari;
    private TugasMengajar $mtkA;
    private TugasMengajar $mtkB;
    private TugasMengajar $ipaA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow(Carbon::parse('2026-11-04 10:00:00', 'Asia/Jakarta')); // Rabu, semester Ganjil 2026/2027 sedang berjalan

        $this->semester = Akademik::semesterAktif();
        $ta = $this->semester->tahun_ajaran_id;
        Jam::simpan(null, $ta, 'Normal', [1, 2, 3, 4, 5], Jam::otomatis(['jam_masuk' => '07:00', 'durasi' => 40, 'jumlah_jam' => 8, 'istirahat' => [['setelah' => 3, 'menit' => 15]]]));

        $this->a7 = Kelas::create(['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $ta]);
        $this->b7 = Kelas::create(['nama_kelas' => 'VII B', 'tahun_ajaran_id' => $ta]);
        $mtk = Mapel::create(['mapel_nama' => 'Matematika']);
        $ipa = Mapel::create(['mapel_nama' => 'IPA']);
        foreach ([[$mtk, 4], [$ipa, 3]] as [$mapel, $jp]) {
            StrukturKurikulum::create(['tahun_ajaran_id' => $ta, 'tingkat' => 7, 'mapel_id' => $mapel->id, 'jp_per_minggu' => $jp]);
        }

        $this->budi = $this->guru('Pak Budi', $mtk, '081234567890');
        $this->sari = $this->guru('Bu Sari', $ipa, '081298765432');
        $this->mtkA = $this->tugas($this->a7, $mtk, $this->budi, 4);
        $this->mtkB = $this->tugas($this->b7, $mtk, $this->budi, 4);
        $this->ipaA = $this->tugas($this->a7, $ipa, $this->sari, 3);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function guru(string $nama, Mapel $mapel, string $hp): Guru
    {
        return Guru::create(['nip_guru' => 'n'.$nama, 'nama_guru' => $nama, 'jenis_kelamin' => 'Laki-Laki', 'no_hp' => $hp, 'tanggal_lahir' => '1980-01-01', 'mapel_id' => $mapel->id, 'user_id' => User::factory()->create(['role' => 'guru'])->id]);
    }

    private function tugas(Kelas $rombel, Mapel $mapel, ?Guru $guru, int $jp): TugasMengajar
    {
        return TugasMengajar::create(['semester_id' => $this->semester->id, 'rombel_id' => $rombel->id, 'mapel_id' => $mapel->id, 'guru_id' => $guru?->id, 'jp_per_minggu' => $jp]);
    }

    private function blok(TugasMengajar $t, int $hari, int $mulai, ?int $selesai = null)
    {
        return $this->postJson('/admin/susun-jadwal', ['semester_id' => $this->semester->id, 'rombel_id' => $t->rombel_id, 'tugas_id' => $t->id, 'hari' => $hari, 'jam_ke_mulai' => $mulai, 'jam_ke_selesai' => $selesai ?? $mulai])->assertCreated();
    }

    private function terbit(string $tanggal = '2026-11-04')
    {
        return $this->postJson('/admin/susun-jadwal/terbit', ['semester_id' => $this->semester->id, 'berlaku_mulai' => $tanggal]);
    }

    private function dasar(): void
    {
        $this->blok($this->mtkA, 1, 1, 2);
        $this->blok($this->mtkB, 2, 1);
        $this->blok($this->ipaA, 3, 1, 2);
    }

    // ------------------------------------------------------------ penerbitan pertama

    public function test_terbit_menyalin_draf_ke_jadwal_dengan_tanggal_berlaku_dan_riwayat(): void
    {
        $this->dasar();

        $res = $this->terbit()->assertCreated();

        $this->assertStringContainsString('3 baris baru, 0 diakhiri, 0 tetap', $res->json('message'));
        $this->assertSame(3, Jadwal::count());
        $j = Jadwal::where('kelas_id', $this->a7->id)->where('mapel_id', $this->mtkA->mapel_id)->firstOrFail();
        $this->assertSame([$this->budi->id, 1, '07:00:00', '08:20:00', '2026-11-04', null, $this->mtkA->id, 1, 2], [$j->guru_id, $j->hari, $j->jam_mulai, $j->jam_selesai, $j->berlaku_mulai->toDateString(), $j->berlaku_sampai, $j->tugas_mengajar_id, $j->jam_ke_mulai, $j->jam_ke_selesai]);

        $log = JadwalTerbitLog::firstOrFail();
        $this->assertSame([3, 0, 0], [$log->ringkasan['ditambah'], $log->ringkasan['diakhiri'], $log->ringkasan['tetap']]);
        $this->assertEqualsCanonicalizing([$this->budi->id, $this->sari->id], $log->ringkasan['guru_ids']);
        $this->assertSame('2026-11-04', $log->berlaku_mulai->toDateString());
        $this->assertSame(1, JadwalDraf::where('rombel_id', $this->a7->id)->where('hari', 1)->count(), 'draf tetap ada untuk disunting lagi');
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'jadwal.terbit']);

        $riwayat = $this->getJson("/admin/susun-jadwal/terbit?semester_id={$this->semester->id}&berlaku_mulai=2026-11-04")->assertOk()->json('riwayat');
        $this->assertSame([3, 0, 0], [$riwayat[0]['ditambah'], $riwayat[0]['diakhiri'], $riwayat[0]['tetap']]);
    }

    public function test_pratinjau_menghitung_perubahan_dan_memberi_tahu_guru(): void
    {
        $this->dasar();

        $r = $this->getJson("/admin/susun-jadwal/terbit?semester_id={$this->semester->id}&berlaku_mulai=2026-11-04")->assertOk();

        $this->assertSame([3, 0, 0, true], [$r->json('ditambah'), $r->json('diakhiri'), $r->json('tetap'), $r->json('bisa')]);
        $this->assertEqualsCanonicalizing(['Pak Budi', 'Bu Sari'], $r->json('guru'));
        $this->assertSame(0, Jadwal::count(), 'pratinjau tidak menerbitkan apa pun');
        $this->assertSame(14 - 5, $r->json('jp_belum'), '11 JP ditugaskan + 3 JP IPA VII B yang belum punya tugas, dikurangi 5 JP terjadwal');
        $this->assertSame(0, $r->json('blok_tanpa_guru'));
        $this->assertContains('VII B', $r->json('rombel_belum_lengkap'));
    }

    public function test_tanggal_bawaan_mulai_semester_atau_hari_ini(): void
    {
        $this->assertSame('2026-11-04', Terbit::tanggalBawaan($this->semester)->toDateString(), 'semester sudah berjalan: hari ini');

        Carbon::setTestNow(Carbon::parse('2026-05-01', 'Asia/Jakarta'));
        $this->assertSame($this->semester->mulai->toDateString(), Terbit::tanggalBawaan($this->semester)->toDateString(), 'semester belum mulai: tanggal mulai semester');
    }

    // ------------------------------------------------------------ yang menghalangi

    public function test_ditolak_bila_draf_kosong_atau_ada_bentrok(): void
    {
        $this->terbit()->assertStatus(422)->assertJsonValidationErrors('draf');
        $this->assertSame(0, Jadwal::count());

        $this->dasar();
        // penugasan guru diubah setelah jadwal disusun: Pak Budi kini mengajar dua rombel pada jam yang sama
        JadwalDraf::where('tugas_mengajar_id', $this->mtkB->id)->update(['hari' => 1, 'jam_ke_mulai' => 2, 'jam_ke_selesai' => 2, 'jam_mulai' => '07:40:00', 'jam_selesai' => '08:20:00']);

        $this->terbit()->assertStatus(422)->assertJsonValidationErrors('bentrok')->assertJsonPath('errors.bentrok.0', fn ($m) => str_contains($m, 'Pak Budi'));
        $this->assertSame([0, 0], [Jadwal::count(), JadwalTerbitLog::count()]);
        $this->assertFalse($this->getJson("/admin/susun-jadwal/terbit?semester_id={$this->semester->id}&berlaku_mulai=2026-11-04")->json('bisa'));
    }

    public function test_tanggal_berlaku_harus_di_dalam_semester_dan_tidak_mundur(): void
    {
        $this->dasar();

        $this->terbit('2026-01-01')->assertStatus(422)->assertJsonValidationErrors('berlaku_mulai');
        $this->terbit('2027-03-01')->assertStatus(422)->assertJsonValidationErrors('berlaku_mulai');
        $this->terbit('4 November')->assertStatus(422)->assertJsonValidationErrors('berlaku_mulai');

        $this->terbit('2026-11-10')->assertCreated();
        $this->terbit('2026-11-04')->assertStatus(422)->assertJsonValidationErrors('berlaku_mulai')->assertJsonPath('errors.berlaku_mulai.0', fn ($m) => str_contains($m, 'penerbitan sebelumnya'));
    }

    // ------------------------------------------------------------ perubahan di tengah semester

    public function test_terbit_ulang_mengakhiri_baris_lama_membuat_baru_dan_tidak_menghapus(): void
    {
        $this->dasar();
        $this->terbit('2026-11-04')->assertCreated();
        $idTetap = Jadwal::where('kelas_id', $this->a7->id)->where('mapel_id', $this->mtkA->mapel_id)->value('id');
        $asal = Jadwal::where('kelas_id', $this->b7->id)->firstOrFail();

        // Pak Budi pindah: VII B Selasa jam 1 diganti Rabu jam 2; yang lain tidak berubah
        $draf = JadwalDraf::where('tugas_mengajar_id', $this->mtkB->id)->firstOrFail();
        $this->putJson("/admin/susun-jadwal/{$draf->id}", ['rombel_id' => $this->b7->id, 'tugas_id' => $this->mtkB->id, 'hari' => 3, 'jam_ke_mulai' => 2, 'jam_ke_selesai' => 2])->assertOk();

        $res = $this->terbit('2026-11-16')->assertCreated();

        $this->assertStringContainsString('1 baris baru, 1 diakhiri, 2 tetap', $res->json('message'));
        $this->assertSame(4, Jadwal::count(), 'tidak ada baris yang dihapus');
        $lama = $asal->fresh();
        $this->assertSame(['2026-11-04', '2026-11-15', 2, 1], [$lama->berlaku_mulai->toDateString(), $lama->berlaku_sampai->toDateString(), $lama->hari, $lama->jam_ke_mulai], 'riwayat lama utuh, berakhir sehari sebelum tanggal baru');
        $baru = Jadwal::where('kelas_id', $this->b7->id)->whereNull('berlaku_sampai')->firstOrFail();
        $this->assertSame(['2026-11-16', 3, 2, $this->budi->id], [$baru->berlaku_mulai->toDateString(), $baru->hari, $baru->jam_ke_mulai, $baru->guru_id]);
        $this->assertSame($idTetap, Jadwal::where('kelas_id', $this->a7->id)->where('mapel_id', $this->mtkA->mapel_id)->value('id'), 'baris yang tidak berubah dibiarkan (id sama)');
        $this->assertNull(Jadwal::find($idTetap)->berlaku_sampai);
        $this->assertSame(2, JadwalTerbitLog::count());
        $this->assertSame([$this->budi->id], JadwalTerbitLog::latest('id')->first()->ringkasan['guru_ids'], 'hanya guru yang jadwalnya berubah');
    }

    public function test_berlaku_pada_tanggal_menyaring_baris_lama_dan_baru(): void
    {
        $this->dasar();
        $this->terbit('2026-11-04')->assertCreated();
        $draf = JadwalDraf::where('tugas_mengajar_id', $this->mtkB->id)->firstOrFail();
        $this->putJson("/admin/susun-jadwal/{$draf->id}", ['rombel_id' => $this->b7->id, 'tugas_id' => $this->mtkB->id, 'hari' => 3, 'jam_ke_mulai' => 2, 'jam_ke_selesai' => 2])->assertOk();
        $this->terbit('2026-11-16')->assertCreated();

        $hariB = fn (string $tgl) => Jadwal::berlakuPada($tgl)->where('kelas_id', $this->b7->id)->pluck('hari')->all();
        $this->assertSame([2], $hariB('2026-11-04'));
        $this->assertSame([2], $hariB('2026-11-15'), 'hari terakhir baris lama (inklusif)');
        $this->assertSame([3], $hariB('2026-11-16'), 'hari pertama baris baru (inklusif)');
        $this->assertSame([], $hariB('2026-11-03'), 'sebelum berlaku');
        $this->assertSame([2], Jadwal::berlakuSekarang()->where('kelas_id', $this->b7->id)->pluck('hari')->all(), 'hari ini 4 Nov: baris lama masih berlaku, baris baru belum');
    }

    public function test_baris_lama_tanpa_tanggal_dianggap_berlaku_sepanjang_semester(): void
    {
        Jadwal::create(['kelas_id' => $this->a7->id, 'mapel_id' => $this->mtkA->mapel_id, 'guru_id' => $this->budi->id, 'hari' => 4, 'jam_mulai' => '07:00:00', 'jam_selesai' => '07:40:00', 'semester_id' => $this->semester->id]);

        foreach (['2026-07-01', '2026-11-04', '2026-12-31'] as $tgl) {
            $this->assertSame(1, Jadwal::berlakuPada($tgl)->count(), $tgl);
        }
        Jadwal::query()->update(['berlaku_sampai' => '2026-11-10']);
        $this->assertSame([1, 0], [Jadwal::berlakuPada('2026-11-10')->count(), Jadwal::berlakuPada('2026-11-11')->count()]);
    }

    public function test_terbit_ulang_pada_tanggal_yang_sama_mengganti_baris_yang_belum_berlaku_sebelumnya(): void
    {
        $this->dasar();
        $this->terbit('2026-11-04')->assertCreated();
        $draf = JadwalDraf::where('tugas_mengajar_id', $this->ipaA->id)->firstOrFail();
        $this->putJson("/admin/susun-jadwal/{$draf->id}", ['rombel_id' => $this->a7->id, 'tugas_id' => $this->ipaA->id, 'hari' => 4, 'jam_ke_mulai' => 1, 'jam_ke_selesai' => 2])->assertOk();

        $this->terbit('2026-11-04')->assertCreated(); // koreksi pada hari yang sama

        $this->assertSame(3, Jadwal::count(), 'baris salah yang baru berlaku hari ini diganti, bukan ditumpuk');
        $this->assertSame([4], Jadwal::where('mapel_id', $this->ipaA->mapel_id)->pluck('hari')->all());
        $this->assertSame(0, Jadwal::whereNotNull('berlaku_sampai')->count());
    }

    public function test_baris_berakhir_tidak_menghalangi_jadwal_manual_baru(): void
    {
        $this->dasar();
        $this->terbit('2026-11-04')->assertCreated();
        Jadwal::query()->update(['berlaku_sampai' => '2026-11-03']); // sudah berakhir kemarin

        $this->postJson('/admin/jadwal', ['kelas_id' => $this->a7->id, 'mapel_id' => $this->mtkA->mapel_id, 'guru_id' => $this->budi->id, 'hari' => 1, 'jam_mulai' => '07:00', 'jam_selesai' => '08:20'])->assertCreated();
    }

    // ------------------------------------------------------------ pembaca jadwal

    public function test_halaman_dan_dashboard_hanya_memakai_jadwal_yang_berlaku(): void
    {
        $semester = $this->semester;
        $buat = fn (array $x) => Jadwal::create($x + ['kelas_id' => $this->a7->id, 'mapel_id' => $this->mtkA->mapel_id, 'guru_id' => $this->budi->id, 'jam_mulai' => '07:00:00', 'jam_selesai' => '07:40:00', 'semester_id' => $semester->id]);
        $buat(['hari' => 1, 'berlaku_mulai' => '2026-10-01', 'berlaku_sampai' => '2026-11-01', 'ruang' => 'LAMA']);
        $buat(['hari' => 2, 'berlaku_mulai' => '2026-11-02', 'ruang' => 'BARU']);
        $buat(['hari' => 3, 'berlaku_mulai' => '2026-12-01', 'ruang' => 'MASADEPAN']);

        $guru = $this->actingAs($this->budi->user)->getJson('/guru/jadwal/grid')->assertOk();
        $ruang = collect($guru->json('hari'))->pluck('items')->flatten(1)->pluck('ruang')->all();
        $this->assertSame(['BARU'], $ruang);

        // Rabu 4 Nov: dashboard menampilkan jadwal hari ini yang berlaku
        $buat(['hari' => 3, 'berlaku_mulai' => '2026-11-02', 'ruang' => 'RABU-BERLAKU', 'jam_mulai' => '09:00:00', 'jam_selesai' => '09:40:00']);
        $this->get('/guru/dashboard')->assertOk()->assertSee('09:00')->assertDontSee('MASADEPAN');
    }

    public function test_api_jadwal_bawaan_hanya_yang_berlaku_dan_bisa_semua_atau_per_tanggal(): void
    {
        $buat = fn (array $x) => Jadwal::create($x + ['kelas_id' => $this->a7->id, 'mapel_id' => $this->mtkA->mapel_id, 'guru_id' => $this->budi->id, 'hari' => 1, 'jam_mulai' => '07:00:00', 'jam_selesai' => '07:40:00', 'semester_id' => $this->semester->id]);
        $buat(['berlaku_mulai' => '2026-10-01', 'berlaku_sampai' => '2026-11-01', 'ruang' => 'LAMA']);
        $buat(['berlaku_mulai' => '2026-11-02', 'ruang' => 'BARU']);
        $buat(['ruang' => 'TANPA-TANGGAL']);

        $scope = Sumber::semua()['jadwal']['scope'];
        $ruang = function (array $param) use ($scope) {
            $q = Jadwal::query();
            $scope($q, Request::create('/', 'GET', $param));

            return $q->orderBy('id')->pluck('ruang')->all();
        };

        $this->assertSame(['BARU', 'TANPA-TANGGAL'], $ruang([]));
        $this->assertSame(['LAMA', 'TANPA-TANGGAL'], $ruang(['tanggal' => '2026-10-15']));
        $this->assertSame(['LAMA', 'BARU', 'TANPA-TANGGAL'], $ruang(['semua' => '1']));

        $peta = Sumber::semua()['jadwal']['peta'](Jadwal::where('ruang', 'BARU')->first());
        $this->assertSame(['2026-11-02', null], [$peta['berlaku_mulai'], $peta['berlaku_sampai']]);
    }

    public function test_webhook_baris_yang_berakhir_dikabarkan_sebagai_dihapus(): void
    {
        Http::fake(['elearning.test/*' => Http::response(['ok' => true], 200)]);
        Integrasi::siapkan($this->sekolah)['klien']->update(['webhook_url' => 'https://elearning.test/hook']);
        $this->dasar();
        $this->terbit('2026-11-04')->assertCreated();
        $this->assertTrue(WebhookLog::where('event', 'jadwal.created')->exists());

        $draf = JadwalDraf::where('tugas_mengajar_id', $this->mtkB->id)->firstOrFail();
        $this->putJson("/admin/susun-jadwal/{$draf->id}", ['rombel_id' => $this->b7->id, 'tugas_id' => $this->mtkB->id, 'hari' => 3, 'jam_ke_mulai' => 2, 'jam_ke_selesai' => 2])->assertOk();

        // akhir baris lama masih di masa depan: penerima mendapat "diubah" beserta berlaku_sampai
        $this->terbit('2026-11-16')->assertCreated();
        $this->assertFalse(WebhookLog::where('event', 'jadwal.deleted')->exists());
        $this->assertTrue(WebhookLog::where('event', 'jadwal.updated')->exists());

        // perubahan yang sudah berlaku (akhir baris lama sudah lewat): dikabarkan sebagai dihapus
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));
        $draf2 = JadwalDraf::where('tugas_mengajar_id', $this->mtkB->id)->firstOrFail();
        $this->putJson("/admin/susun-jadwal/{$draf2->id}", ['rombel_id' => $this->b7->id, 'tugas_id' => $this->mtkB->id, 'hari' => 4, 'jam_ke_mulai' => 1, 'jam_ke_selesai' => 1])->assertOk();
        $this->terbit('2026-11-24')->assertCreated();

        $this->assertTrue(WebhookLog::where('event', 'jadwal.deleted')->exists(), 'baris yang sudah berakhir = dihapus bagi penerima');
    }

    // ------------------------------------------------------------ pemberitahuan guru

    public function test_guru_yang_jadwalnya_berubah_melihat_pemberitahuan_di_aplikasi(): void
    {
        $this->dasar();
        $this->terbit('2026-11-04')->assertCreated();

        $this->actingAs($this->budi->user)->get('/guru/dashboard')->assertOk()->assertSee('Jadwal mengajar Anda berubah')->assertSee('04 November 2026');

        $lain = $this->guru('Pak Lain', Mapel::first(), '081200000000');
        $this->actingAs($lain->user)->get('/guru/dashboard')->assertOk()->assertDontSee('Jadwal mengajar Anda berubah');

        Carbon::setTestNow(Carbon::parse('2026-11-30', 'Asia/Jakarta')); // lewat 14 hari
        $this->actingAs($this->budi->user)->get('/guru/dashboard')->assertOk()->assertDontSee('Jadwal mengajar Anda berubah');
    }

    public function test_whatsapp_ke_guru_yang_berubah_satu_kali_dan_hanya_bila_aktif(): void
    {
        FakeSender::reset();
        RateLimiter::clear('wa:'.$this->sekolah->id);
        $this->dasar();
        $this->terbit('2026-11-04')->assertCreated();
        $this->assertSame(0, WaLog::count(), 'WhatsApp belum dinyalakan');

        PengaturanWa::milikSekolahAktif()->forceFill(['aktif' => true, 'driver' => 'fake'])->save();
        $draf = JadwalDraf::where('tugas_mengajar_id', $this->mtkB->id)->firstOrFail();
        $this->putJson("/admin/susun-jadwal/{$draf->id}", ['rombel_id' => $this->b7->id, 'tugas_id' => $this->mtkB->id, 'hari' => 3, 'jam_ke_mulai' => 2, 'jam_ke_selesai' => 2])->assertOk();
        $this->terbit('2026-11-16')->assertCreated();

        $this->assertSame(1, WaLog::count());
        $pesan = WaLog::firstOrFail();
        $this->assertSame(['jadwal_berubah', '6281234567890'], [$pesan->kejadian, $pesan->nomor], 'hanya Pak Budi');
        $this->assertStringContainsString('16 November 2026', $pesan->pesan);
        $this->assertStringContainsString('Pak Budi', $pesan->pesan);
    }

    // ------------------------------------------------------------ penjagaan

    public function test_hanya_admin_semester_ditutup_dan_baca_saja(): void
    {
        $this->dasar();
        foreach (['guru', 'siswa'] as $peran) {
            $this->actingAs(User::factory()->create(['role' => $peran]))->postJson('/admin/susun-jadwal/terbit', [])->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        \App\TahunAjaran::whereKey($this->semester->tahun_ajaran_id)->update(['status' => 'ditutup']);
        $this->terbit()->assertStatus(409);
        \App\TahunAjaran::whereKey($this->semester->tahun_ajaran_id)->update(['status' => 'aktif']);

        $this->sekolah->update(['tanpa_batas' => false]);
        AksesSekolah::lupakan();
        $this->terbit()->assertStatus(403)->assertJsonPath('baca_saja', true);
        $this->assertSame(0, Jadwal::count());
    }
}
