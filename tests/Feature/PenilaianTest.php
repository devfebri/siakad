<?php

namespace Tests\Feature;

use App\Absensi;
use App\Guru;
use App\Kelas;
use App\Mapel;
use App\Nilai;
use App\OrangTua;
use App\Penilaian;
use App\Semester;
use App\Siswa;
use App\Support\Akademik;
use App\Support\Penyewaan;
use App\Support\SekolahAktif;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PenilaianTest extends TestCase
{
    use RefreshDatabase;

    private const BOBOT = ['absensi' => 10, 'tugas' => 20, 'uh' => 20, 'uts' => 20, 'uas' => 30];

    private User $admin;
    private User $kepsek;
    private Guru $guru;
    private Kelas $kelas;
    private Mapel $mapel;
    private Siswa $ani;
    private Siswa $budi;
    private Semester $semester;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow(Carbon::parse('2026-09-15 10:00:00'));

        $this->semester = Akademik::semesterAktif();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->kepsek = User::factory()->create(['role' => 'kepsek']);
        $this->kelas = Kelas::create(['nama_kelas' => 'X-A']);
        $this->mapel = Mapel::create(['mapel_nama' => 'Matematika']);
        $this->guru = $this->buatGuru('Pak Budi', $this->mapel);
        $this->ani = $this->siswa('1001', 'Ani');
        $this->budi = $this->siswa('1002', 'Budi');

        // Ani hadir 1 dari 2 hari (50), Budi hadir penuh (100)
        foreach (['2026-09-01' => 'alpa', '2026-09-02' => 'hadir'] as $tgl => $status) {
            Absensi::create(['siswa_id' => $this->ani->id, 'kelas_id' => $this->kelas->id, 'tanggal' => $tgl, 'status' => $status]);
            Absensi::create(['siswa_id' => $this->budi->id, 'kelas_id' => $this->kelas->id, 'tanggal' => $tgl, 'status' => 'hadir']);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatGuru(string $nama, Mapel $mapel): Guru
    {
        return Guru::create(['nip_guru' => 'n'.$nama, 'nama_guru' => $nama, 'jenis_kelamin' => 'Laki-laki', 'no_hp' => '0812', 'tanggal_lahir' => '1980-01-01', 'mapel_id' => $mapel->id, 'user_id' => User::factory()->create(['role' => 'guru'])->id]);
    }

    private function siswa(string $nisn, string $nama): Siswa
    {
        return Siswa::create(['nisn' => $nisn, 'nama_siswa' => $nama, 'agama' => 'Islam', 'jenis_kelamin' => 'Perempuan', 'tanggal_lahir' => '2009-01-01', 'kelas_id' => $this->kelas->id, 'user_id' => User::factory()->create(['role' => 'siswa'])->id]);
    }

    private function buka(bool $buka = true): void
    {
        $this->actingAs($this->admin)->postJson("/admin/nilai/periode/{$this->semester->id}", ['buka' => $buka])->assertOk();
    }

    private function simpanBobot(array $bobot = self::BOBOT)
    {
        return $this->actingAs($this->guru->user)->putJson('/guru/nilai/bobot', ['rombel_id' => $this->kelas->id, 'mapel_id' => $this->mapel->id, 'bobot' => $bobot]);
    }

    private function lembar(): Penilaian
    {
        $this->buka();
        $this->simpanBobot()->assertOk();

        return Penilaian::firstOrFail();
    }

    private function isian(int $angka = 80): array
    {
        $satu = ['tugas' => $angka, 'uh' => $angka, 'uts' => $angka, 'uas' => $angka];

        return [$this->ani->id => $satu, $this->budi->id => $satu];
    }

    private function kirim(Penilaian $p, string $aksi, ?array $items = null)
    {
        return $this->actingAs($this->guru->user)->postJson("/guru/nilai/lembar/{$p->id}", ['aksi' => $aksi, 'items' => $items ?? $this->isian()]);
    }

    public function test_menu_dan_penilaian_terkunci_sampai_admin_membuka_periode(): void
    {
        $this->actingAs($this->guru->user)->get('/guru/dashboard')->assertOk()->assertSee('Penilaian semester belum dibuka');
        $this->get('/guru/nilai')->assertOk()->assertSee('Penilaian semester belum dibuka')->assertDontSee('Mulai Menilai');
        $this->simpanBobot()->assertForbidden();
        // hanya admin yang membuka
        $this->actingAs($this->guru->user)->postJson("/admin/nilai/periode/{$this->semester->id}", ['buka' => true])->assertForbidden();

        $this->buka();
        $this->actingAs($this->guru->user)->get('/guru/dashboard')->assertDontSee('Penilaian semester belum dibuka');
        $this->get('/guru/nilai')->assertSee('Matematika')->assertSee('Mulai Menilai');
        $this->assertSame($this->admin->id, $this->semester->fresh()->penilaian_diubah_oleh);

        $this->buka(false);
        $this->simpanBobot()->assertForbidden();
    }

    public function test_tombol_mulai_menilai_terkunci_sampai_bobot_lengkap_dan_100(): void
    {
        $this->buka();
        $this->actingAs($this->guru->user)->get('/guru/nilai')->assertSee('Terkunci: isi bobot kelima komponen');

        $this->simpanBobot(['absensi' => 10, 'tugas' => 20, 'uh' => 20, 'uts' => 20, 'uas' => 20])->assertStatus(422)->assertJsonValidationErrors('bobot.absensi');
        $this->simpanBobot(['tugas' => 100])->assertStatus(422)->assertJsonValidationErrors('bobot.uas');
        $this->assertSame(0, Penilaian::count());

        // lembar tanpa bobot lengkap tidak bisa dibuka maupun diisi
        $p = Penilaian::create(['semester_id' => $this->semester->id, 'rombel_id' => $this->kelas->id, 'mapel_id' => $this->mapel->id, 'guru_id' => $this->guru->id, 'bobot_tugas' => 100]);
        $this->get("/guru/nilai/lembar/{$p->id}")->assertRedirect(route('guru/nilai'));
        $this->kirim($p, 'simpan')->assertStatus(422);
        $this->assertSame(0, Nilai::count());

        $this->simpanBobot()->assertOk();
        $this->get('/guru/nilai')->assertDontSee('Terkunci:')->assertSee(route('guru/nilai.lembar', $p), false);
        $this->get("/guru/nilai/lembar/{$p->id}")->assertOk()->assertSee('Ani')->assertSee('Budi')->assertSee('Simpan Permanen');
    }

    public function test_nilai_akhir_di_bawah_kkm_ditandai_merah_tanpa_mengubah_data(): void
    {
        $p = $this->lembar();
        // Ani: 10% x 50 + 90% x 60 = 59; Budi: 10% x 100 + 90% x 90 = 91
        $items = $this->isian(90);
        $items[$this->ani->id] = ['tugas' => 60, 'uh' => 60, 'uts' => 60, 'uas' => 60];
        $this->kirim($p, 'permanen', $items)->assertOk();
        $url = "/kepsek/nilai/lembar/{$p->id}";

        $this->semester->update(['kkm' => 55]);
        $this->actingAs($this->kepsek)->get($url)->assertOk()->assertDontSee('font-bold bg-red-100', false);

        $this->semester->update(['kkm' => 75]);
        $html = $this->get($url)->assertSee('di bawah KKM (75)')->getContent();
        $this->assertSame(1, preg_match_all('/<td class="text-center font-bold bg-red-100 text-red-700"/', $html));
        $this->assertMatchesRegularExpression('/bg-red-100 text-red-700"\s*>59</', $html);
        $this->assertSame('permanen', $p->fresh()->status);
    }

    public function test_guru_hanya_menilai_mapel_yang_diampu_dan_nilai_0_sampai_100(): void
    {
        $p = $this->lembar();
        $lain = $this->buatGuru('Bu Sari', Mapel::create(['mapel_nama' => 'Fisika']));

        $this->actingAs($lain->user)->putJson('/guru/nilai/bobot', ['rombel_id' => $this->kelas->id, 'mapel_id' => $this->mapel->id, 'bobot' => self::BOBOT])->assertForbidden();
        $this->get("/guru/nilai/lembar/{$p->id}")->assertForbidden();
        $this->postJson("/guru/nilai/lembar/{$p->id}", ['aksi' => 'simpan', 'items' => $this->isian()])->assertForbidden();

        $this->kirim($p, 'simpan', [$this->ani->id => ['tugas' => 101]])->assertStatus(422);
        $this->kirim($p, 'simpan', [$this->ani->id => ['tugas' => -1]])->assertStatus(422);
        $this->assertSame(0, Nilai::count());
    }

    public function test_absensi_otomatis_dan_tidak_bisa_diisi_manual(): void
    {
        $p = $this->lembar();
        $this->kirim($p, 'permanen', [
            $this->ani->id => ['tugas' => 80, 'uh' => 80, 'uts' => 80, 'uas' => 80, 'absensi' => 100],
            $this->budi->id => ['tugas' => 80, 'uh' => 80, 'uts' => 80, 'uas' => 80],
        ])->assertOk();

        $absensi = Nilai::where('jenis', 'absensi')->pluck('nilai', 'siswa_id');
        $this->assertEquals(50, $absensi[$this->ani->id]);
        $this->assertEquals(100, $absensi[$this->budi->id]);
    }

    public function test_draft_terkirim_hanya_dilihat_siswa_dan_tidak_bisa_dibalas(): void
    {
        $p = $this->lembar();
        $this->kirim($p, 'draft')->assertOk();
        $p->refresh();
        $this->assertSame('draft', $p->status);
        $this->assertSame('2026-09-15 10:00:00', $p->dikirim_draft_at->toDateTimeString());

        $this->actingAs($this->ani->user)->get('/siswa/nilai')->assertOk()->assertSee('Draft Nilai dari Guru')->assertSee('Pak Budi')
            ->assertSee('Belum ada nilai yang divalidasi');
        // perubahan sesudah dikirim tidak bocor ke draft
        $this->kirim($p, 'simpan', $this->isian(33))->assertOk();
        $this->actingAs($this->ani->user)->get('/siswa/nilai')->assertDontSee('>33<', false);

        // tidak ada jalan bagi siswa untuk menulis apa pun
        $this->postJson('/siswa/nilai', ['balasan' => 'x'])->assertStatus(405);
        $this->postJson("/guru/nilai/lembar/{$p->id}", ['aksi' => 'simpan', 'items' => []])->assertForbidden();
        // orang tua tidak melihat draft
        $this->actingAs($this->ortu($this->ani))->get('/ortu/nilai')->assertOk()->assertDontSee('Draft Nilai dari Guru')->assertSee('Belum ada nilai yang divalidasi');
    }

    public function test_simpan_permanen_butuh_nilai_lengkap_lalu_tidak_bisa_diubah(): void
    {
        $p = $this->lembar();
        $this->kirim($p, 'permanen', [$this->ani->id => $this->isian()[$this->ani->id]])->assertStatus(422);
        $this->assertSame('draft', $p->fresh()->status);
        $this->assertSame(0, Nilai::count(), 'gagal permanen tidak menyimpan setengah jalan');

        $this->kirim($p, 'permanen')->assertOk();
        $this->assertSame('permanen', $p->fresh()->status);
        $this->assertNotNull($p->fresh()->disimpan_permanen_at);

        $this->kirim($p, 'simpan', $this->isian(10))->assertStatus(409);
        $this->kirim($p, 'draft')->assertStatus(409);
        $this->simpanBobot()->assertStatus(409);
        $this->assertEquals(80, Nilai::where('jenis', 'tugas')->first()->nilai);

        // admin dan kepsek tidak punya jalan mengubah angka
        $this->actingAs($this->admin)->postJson("/guru/nilai/lembar/{$p->id}", ['aksi' => 'simpan', 'items' => []])->assertForbidden();
        $this->actingAs($this->kepsek)->postJson("/kepsek/nilai/lembar/{$p->id}", ['items' => []])->assertStatus(405);
    }

    public function test_kepsek_mengembalikan_lalu_menyetujui_dengan_jejak_dan_visibilitas(): void
    {
        $p = $this->lembar();
        $ortu = $this->ortu($this->ani);
        $this->actingAs($this->kepsek)->postJson("/kepsek/nilai/lembar/{$p->id}/validasi")->assertStatus(409);
        $this->kirim($p, 'permanen')->assertOk();

        // belum divalidasi: tidak tampil di rapor siapa pun
        $this->actingAs($this->ani->user)->get('/siswa/nilai')->assertSee('Belum ada nilai yang divalidasi');
        $this->actingAs($ortu)->get('/ortu/nilai')->assertSee('Belum ada nilai yang divalidasi');

        $this->actingAs($this->guru->user)->postJson("/kepsek/nilai/lembar/{$p->id}/validasi")->assertForbidden();
        $this->actingAs($this->kepsek)->get('/kepsek/nilai')->assertOk()->assertSee('Menunggu Validasi (1)')->assertSee('Matematika');
        $this->get("/kepsek/nilai/lembar/{$p->id}")->assertOk()->assertSee('Setujui Nilai')->assertDontSee('<input type="number"', false);

        $this->postJson("/kepsek/nilai/lembar/{$p->id}/kembalikan")->assertStatus(422)->assertJsonValidationErrors('catatan');
        $this->postJson("/kepsek/nilai/lembar/{$p->id}/kembalikan", ['catatan' => 'Periksa UTS'])->assertOk();
        $p->refresh();
        $this->assertSame(['dikembalikan', $this->kepsek->id, 'Periksa UTS'], [$p->status, $p->dikembalikan_oleh, $p->catatan_pengembalian]);
        $this->assertNotNull($p->dikembalikan_at);

        $this->actingAs($this->guru->user)->get('/guru/nilai')->assertSee('Periksa UTS');
        $this->kirim($p, 'permanen', $this->isian(90))->assertOk();
        $this->actingAs($this->kepsek)->postJson("/kepsek/nilai/lembar/{$p->id}/validasi")->assertOk();
        $p->refresh();
        $this->assertSame(['divalidasi', $this->kepsek->id], [$p->status, $p->divalidasi_oleh]);
        $this->assertNotNull($p->divalidasi_at);
        $this->postJson("/kepsek/nilai/lembar/{$p->id}/kembalikan", ['catatan' => 'telat'])->assertStatus(409);

        // Ani: 10% absensi (50) + 90% nilai 90 = 86; Budi (100) = 91
        $this->actingAs($this->ani->user)->get('/siswa/nilai')->assertSee('Matematika')->assertSee('86,00')->assertDontSee('91,00')->assertDontSee('Draft Nilai dari Guru');
        $this->actingAs($ortu)->get('/ortu/nilai')->assertSee('86,00')->assertDontSee('91,00');
        // hanya dirinya / anaknya
        $this->actingAs($this->ani->user)->get('/admin/rapor/'.$this->budi->id)->assertRedirect();
        $this->actingAs($ortu)->post('/ortu/anak/'.$this->budi->id)->assertForbidden();
    }

    public function test_kepsek_sekolah_lain_tidak_bisa_memvalidasi(): void
    {
        $p = $this->lembar();
        $this->kirim($p, 'permanen')->assertOk();

        $lain = Penyewaan::buatSekolah(['nama' => 'SMA Beta', 'jenjang' => 'SMA', 'subdomain' => 'beta'], ['name' => 'Admin Beta', 'username' => 'admin.beta', 'email' => 'ab@beta.test', 'password' => 'rahasia1']);
        $kepsekLain = SekolahAktif::jalankan($lain, fn () => User::factory()->create(['role' => 'kepsek']));

        // di situs sekolahnya sendiri, lembar sekolah lain tidak ada
        $this->actingAs($kepsekLain)->postJson("/kepsek/nilai/lembar/{$p->id}/validasi?sekolah=beta")->assertNotFound();
        $this->postJson("/kepsek/nilai/lembar/{$p->id}/kembalikan?sekolah=beta", ['catatan' => 'x'])->assertNotFound();
        $this->assertSame('permanen', $p->fresh()->status);
    }

    public function test_nilai_lama_semester_lampau_dianggap_sah_dan_semester_aktif_menjadi_draft(): void
    {
        $genap = $this->semester->tahunAjaran->semester->firstWhere('jenis', 'Genap');
        foreach ([$this->semester->id, $genap->id] as $id) {
            Nilai::create(['siswa_id' => $this->ani->id, 'kelas_id' => $this->kelas->id, 'mapel_id' => $this->mapel->id, 'jenis' => 'uh', 'nilai' => 88, 'semester_id' => $id]);
        }
        DB::table('penilaian')->delete();

        (require database_path('migrations/2026_01_01_000084_create_penilaian_table.php'))->isiDataLama();

        $lampau = Penilaian::where('semester_id', $genap->id)->firstOrFail();
        $this->assertSame(['divalidasi', 0, 35], [$lampau->status, $lampau->bobot_absensi, $lampau->bobot_uas]);
        $aktif = Penilaian::where('semester_id', $this->semester->id)->firstOrFail();
        $this->assertSame(['draft', null], [$aktif->status, $aktif->bobot_uas]);
        $this->assertSame(1, Nilai::divalidasi()->count());
    }

    private function ortu(Siswa $anak): User
    {
        $user = User::factory()->create(['role' => 'orang_tua']);
        OrangTua::create(['user_id' => $user->id, 'nama' => 'Ibu', 'no_hp' => '0813'])->hubungkan($anak, 'ibu');

        return $user;
    }
}
