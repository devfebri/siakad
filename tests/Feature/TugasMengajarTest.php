<?php

namespace Tests\Feature;

use App\Guru;
use App\GuruMapel;
use App\Kelas;
use App\Mapel;
use App\Sekolah;
use App\Semester;
use App\Siswa;
use App\StrukturKurikulum;
use App\Support\Akademik;
use App\Support\AksesSekolah;
use App\Support\Api\Sumber;
use App\Support\MapelGuru;
use App\Support\SekolahAktif;
use App\Support\TugasMengajarService;
use App\TahunAjaran;
use App\TugasMengajar;
use App\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tahap 2 penjadwalan: mapel yang diampu guru, pembagian tugas mengajar, beban guru, dan sumber kebenaran mapel guru. */
class TugasMengajarTest extends TestCase
{
    use RefreshDatabase;

    private Semester $ganjil;
    private Semester $genap;
    private Kelas $a7;
    private Kelas $b7;
    private Kelas $a8;
    private Mapel $mtk;
    private Mapel $info;
    private Mapel $ipa;
    private Guru $budi;
    private Guru $sari;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->ganjil = Akademik::semesterAktif();
        $this->genap = Semester::where('tahun_ajaran_id', $this->ganjil->tahun_ajaran_id)->where('jenis', 'Genap')->firstOrFail();
        $ta = $this->ganjil->tahun_ajaran_id;

        $this->a7 = Kelas::create(['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $ta]);
        $this->b7 = Kelas::create(['nama_kelas' => 'VII B', 'tahun_ajaran_id' => $ta]);
        $this->a8 = Kelas::create(['nama_kelas' => 'VIII A', 'tahun_ajaran_id' => $ta]);
        $this->mtk = Mapel::create(['mapel_nama' => 'Matematika']);
        $this->info = Mapel::create(['mapel_nama' => 'Informatika']);
        $this->ipa = Mapel::create(['mapel_nama' => 'IPA']);
        foreach ([[7, $this->mtk, 4], [7, $this->info, 2], [8, $this->mtk, 4]] as [$tingkat, $mapel, $jp]) {
            StrukturKurikulum::create(['tahun_ajaran_id' => $ta, 'tingkat' => $tingkat, 'mapel_id' => $mapel->id, 'jp_per_minggu' => $jp]);
        }

        $this->budi = $this->guru('Pak Budi', $this->mtk);
        $this->sari = $this->guru('Bu Sari', $this->ipa);
    }

    private function guru(string $nama, ?Mapel $mapel = null): Guru
    {
        return Guru::create(['nip_guru' => 'n'.$nama, 'nama_guru' => $nama, 'jenis_kelamin' => 'Laki-Laki', 'no_hp' => '0812', 'tanggal_lahir' => '1980-01-01', 'mapel_id' => $mapel?->id, 'user_id' => User::factory()->create(['role' => 'guru'])->id]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function sel(array $data = [])
    {
        return $this->postJson('/admin/tugas-mengajar/sel', $data + ['semester_id' => $this->ganjil->id, 'rombel_id' => $this->a7->id, 'mapel_id' => $this->mtk->id, 'guru_id' => $this->budi->id]);
    }

    private function guruPayload(array $extra = []): array
    {
        return $extra + ['nip_guru' => '1980', 'nama_guru' => 'Pak Dedi', 'email' => 'dedi@sekolah.test', 'jenis_kelamin' => 'Laki-Laki', 'no_hp' => '0812', 'tanggal_lahir' => '1980-01-01'];
    }

    // ------------------------------------------------------------ mapel yang diampu

    public function test_guru_bisa_mengampu_beberapa_mapel_dengan_satu_utama(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/admin/guru', $this->guruPayload(['mapel_ids' => [$this->mtk->id, $this->info->id], 'mapel_utama_id' => $this->info->id]))->assertCreated();
        $guru = Guru::where('nip_guru', '1980')->firstOrFail();

        $this->assertEqualsCanonicalizing([$this->mtk->id, $this->info->id], $guru->mapelDiampu->pluck('id')->all());
        $this->assertSame($this->info->id, $guru->mapel_id, 'guru.mapel_id selaras dengan mapel utama');
        $this->assertSame([$this->info->id], GuruMapel::where('guru_id', $guru->id)->where('utama', true)->pluck('mapel_id')->all());

        // diubah: mapel utama berpindah, mapel yang dilepas dihapus
        $this->putJson("/admin/guru/{$guru->id}", $this->guruPayload(['mapel_ids' => [$this->mtk->id, $this->ipa->id], 'mapel_utama_id' => $this->ipa->id]))->assertOk();
        $guru->refresh();
        $this->assertEqualsCanonicalizing([$this->mtk->id, $this->ipa->id], GuruMapel::where('guru_id', $guru->id)->pluck('mapel_id')->all());
        $this->assertSame($this->ipa->id, $guru->mapel_id);
        $this->assertSame([$this->ipa->id], GuruMapel::where('guru_id', $guru->id)->where('utama', true)->pluck('mapel_id')->all());
    }

    public function test_mapel_utama_otomatis_dan_harus_termasuk_yang_diampu(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/admin/guru', $this->guruPayload(['mapel_ids' => [$this->info->id, $this->mtk->id]]))->assertCreated();
        $this->assertSame($this->info->id, Guru::where('nip_guru', '1980')->value('mapel_id'), 'tanpa pilihan: mapel pertama');

        $this->postJson('/admin/guru', $this->guruPayload(['nip_guru' => '2', 'email' => 'x@sekolah.test', 'mapel_ids' => [$this->mtk->id], 'mapel_utama_id' => $this->ipa->id]))
            ->assertStatus(422)->assertJsonValidationErrors('mapel_utama_id');
        $this->postJson('/admin/guru', $this->guruPayload(['nip_guru' => '3', 'email' => 'y@sekolah.test']))->assertStatus(422)->assertJsonValidationErrors(['mapel_id', 'mapel_ids']);
        $this->postJson('/admin/guru', $this->guruPayload(['nip_guru' => '4', 'email' => 'z@sekolah.test', 'mapel_ids' => [9999]]))->assertStatus(422);
    }

    public function test_isian_mapel_id_lama_tetap_diterima(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/admin/guru', $this->guruPayload(['mapel_id' => $this->mtk->id]))->assertCreated();
        $guru = Guru::where('nip_guru', '1980')->firstOrFail();

        $this->assertSame([$this->mtk->id], $guru->mapelDiampu->pluck('id')->all());
        $this->assertSame($this->mtk->id, $guru->mapel_id);
    }

    public function test_menulis_guru_mapel_id_langsung_menyelaraskan_daftar_diampu(): void
    {
        $this->assertSame([$this->mtk->id], GuruMapel::where('guru_id', $this->budi->id)->pluck('mapel_id')->all());
        $this->assertTrue(GuruMapel::where('guru_id', $this->budi->id)->value('utama'));

        $this->budi->update(['mapel_id' => $this->info->id]); // kode lama (impor, seeder) menulis kolom ini
        $this->assertEqualsCanonicalizing([$this->mtk->id, $this->info->id], GuruMapel::where('guru_id', $this->budi->id)->pluck('mapel_id')->all());
        $this->assertSame([$this->info->id], GuruMapel::where('guru_id', $this->budi->id)->where('utama', true)->pluck('mapel_id')->all());
    }

    public function test_pasangan_guru_dan_mapel_unik(): void
    {
        $this->expectException(QueryException::class);
        GuruMapel::create(['guru_id' => $this->budi->id, 'mapel_id' => $this->mtk->id]);
    }

    public function test_migrasi_data_lama_mengisi_guru_mapel_dan_idempoten(): void
    {
        $lama = $this->guru('Guru Lama', $this->ipa);
        GuruMapel::withoutGlobalScopes()->delete(); // keadaan sebelum fitur ini: hanya guru.mapel_id
        $migrasi = require database_path('migrations/2026_12_14_000001_create_guru_mapel.php');

        $migrasi->up();
        $migrasi->up();

        $this->assertSame(3, GuruMapel::count());
        $this->assertSame([$this->ipa->id, true], [GuruMapel::where('guru_id', $lama->id)->value('mapel_id'), (bool) GuruMapel::where('guru_id', $lama->id)->value('utama')]);
    }

    public function test_daftar_guru_menampilkan_mapel_dan_bisa_disaring_per_mapel(): void
    {
        $this->budi->tetapkanMapel([$this->mtk->id, $this->info->id], $this->mtk->id);
        $this->actingAs($this->admin());

        $semua = $this->getJson('/admin/guru/data?draw=1&start=0&length=10')->assertOk()->json('data');
        $budi = collect($semua)->firstWhere('nama_guru', 'Pak Budi');
        $this->assertSame('Matematika|primary;Informatika|muted', $budi['mapel']);
        $this->assertEqualsCanonicalizing([$this->mtk->id, $this->info->id], $budi['mapel_ids']);

        $saring = $this->getJson('/admin/guru/data?draw=1&start=0&length=10&mapel_filter='.$this->info->id)->assertOk()->json('data');
        $this->assertSame(['Pak Budi'], array_column($saring, 'nama_guru'));
        $cari = $this->getJson('/admin/guru/data?draw=1&start=0&length=10&search[value]=Informatika')->assertOk()->json('data');
        $this->assertSame(['Pak Budi'], array_column($cari, 'nama_guru'));
    }

    public function test_api_guru_mengirim_mapel_ids_tanpa_mengubah_mapel_id(): void
    {
        $this->budi->tetapkanMapel([$this->info->id, $this->mtk->id], $this->mtk->id);
        $peta = Sumber::semua()['guru']['peta']($this->budi->fresh('daftarMapel'));

        $this->assertSame($this->mtk->id, $peta['mapel_id']);
        $this->assertSame([$this->mtk->id, $this->info->id], $peta['mapel_ids']);
    }

    // ------------------------------------------------------------ tugas mengajar

    public function test_tugas_unik_per_semester_rombel_dan_mapel(): void
    {
        $buat = fn () => TugasMengajar::create(['semester_id' => $this->ganjil->id, 'rombel_id' => $this->a7->id, 'mapel_id' => $this->mtk->id, 'guru_id' => $this->budi->id, 'jp_per_minggu' => 4]);
        $buat();
        TugasMengajar::create(['semester_id' => $this->genap->id, 'rombel_id' => $this->a7->id, 'mapel_id' => $this->mtk->id, 'guru_id' => null, 'jp_per_minggu' => 4]); // semester lain boleh

        $this->expectException(QueryException::class);
        $buat();
    }

    public function test_jp_diambil_dari_kurikulum_dan_boleh_diubah_per_sel(): void
    {
        $this->actingAs($this->admin());

        $this->sel()->assertOk()->assertJsonPath('jp', 4)->assertJsonPath('guru_id', $this->budi->id);
        $this->sel(['jp' => 6])->assertOk()->assertJsonPath('jp', 6);
        $this->assertSame(1, TugasMengajar::count(), 'diubah, bukan digandakan');
        $this->sel(['jp' => null])->assertOk()->assertJsonPath('jp', 4); // kosong = ikut kurikulum
        $this->sel(['guru_id' => null])->assertOk()->assertJsonPath('guru_id', null);
        $this->sel(['jp' => 0])->assertStatus(422)->assertJsonValidationErrors('jp');
    }

    public function test_hanya_mapel_yang_ada_di_kurikulum_tingkat_itu_yang_bisa_ditugaskan(): void
    {
        $this->actingAs($this->admin());

        $this->sel(['mapel_id' => $this->info->id, 'rombel_id' => $this->a8->id])->assertStatus(422)->assertJsonValidationErrors('mapel_id'); // Informatika tidak ada di tingkat 8
        $this->sel(['mapel_id' => $this->ipa->id])->assertStatus(422)->assertJsonValidationErrors('mapel_id');
        $taLain = TahunAjaran::buat('2030/2031');
        $this->sel(['rombel_id' => Kelas::create(['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $taLain->id])->id])->assertStatus(422)->assertJsonValidationErrors('rombel_id');
        $this->assertSame(0, TugasMengajar::count());
    }

    public function test_mode_pilihan_guru_ketat_sesuai_mapel_dan_bebas(): void
    {
        $this->actingAs($this->admin());
        $diampu = ['semester_id' => $this->ganjil->id, 'rombel_id' => $this->a7->id, 'mapel_id' => $this->mtk->id];

        config(['akademik.mode_pilih_guru' => 'ketat']);
        $this->sel(['guru_id' => $this->sari->id])->assertStatus(422)->assertJsonValidationErrors('guru_id'); // Bu Sari mengampu IPA
        $this->sel()->assertOk()->assertJsonPath('tidak_mengampu', false);
        $this->assertSame($this->budi->id, TugasMengajar::first()->guru_id);

        config(['akademik.mode_pilih_guru' => 'sesuai_mapel']);
        $this->sel(['guru_id' => $this->sari->id])->assertOk()->assertJsonPath('tidak_mengampu', true);
        $this->sel()->assertOk()->assertJsonPath('tidak_mengampu', false);

        config(['akademik.mode_pilih_guru' => 'bebas']);
        $this->sel(['guru_id' => $this->sari->id])->assertOk()->assertJsonPath('tidak_mengampu', false);
        $this->assertSame($this->sari->id, TugasMengajar::where($diampu)->value('guru_id'));
    }

    public function test_tombol_tambah_mapel_ke_guru(): void
    {
        $this->actingAs($this->admin());
        $this->sel(['guru_id' => $this->sari->id])->assertOk()->assertJsonPath('tidak_mengampu', true);

        $this->postJson("/admin/tugas-mengajar/guru/{$this->sari->id}/mapel", ['mapel_id' => $this->mtk->id])->assertOk();

        $this->assertEqualsCanonicalizing([$this->ipa->id, $this->mtk->id], GuruMapel::where('guru_id', $this->sari->id)->pluck('mapel_id')->all());
        $this->assertSame($this->ipa->id, $this->sari->fresh()->mapel_id, 'mapel utama tidak berubah');
        $this->sel(['guru_id' => $this->sari->id])->assertOk()->assertJsonPath('tidak_mengampu', false);
    }

    public function test_isi_satu_kolom_melewati_rombel_yang_tidak_mengajarkan_mapel(): void
    {
        $this->actingAs($this->admin());

        $res = $this->postJson('/admin/tugas-mengajar/kolom', ['semester_id' => $this->ganjil->id, 'mapel_id' => $this->info->id, 'guru_id' => $this->budi->id, 'rombel_ids' => [$this->a7->id, $this->b7->id, $this->a8->id]])->assertOk();

        $this->assertStringContainsString('2 rombel diisi, 1 dilewati', $res->json('message'));
        $this->assertSame(2, TugasMengajar::where('mapel_id', $this->info->id)->where('guru_id', $this->budi->id)->count());
        $this->postJson('/admin/tugas-mengajar/kolom', ['semester_id' => $this->ganjil->id, 'mapel_id' => $this->info->id, 'guru_id' => $this->budi->id, 'rombel_ids' => []])->assertStatus(422)->assertJsonValidationErrors('rombel_ids');
    }

    public function test_salin_antar_semester_dalam_tahun_yang_sama_tidak_menimpa(): void
    {
        $this->actingAs($this->admin());
        $this->postJson('/admin/tugas-mengajar/salin', ['semester_id' => $this->genap->id])->assertStatus(422)->assertJsonValidationErrors('dari_semester_id'); // belum ada sumber

        $this->sel()->assertOk();
        $this->sel(['rombel_id' => $this->b7->id])->assertOk();
        $this->sel(['rombel_id' => $this->a7->id, 'mapel_id' => $this->info->id, 'guru_id' => $this->budi->id, 'jp' => 3])->assertOk();
        TugasMengajar::create(['semester_id' => $this->genap->id, 'rombel_id' => $this->b7->id, 'mapel_id' => $this->mtk->id, 'guru_id' => $this->sari->id, 'jp_per_minggu' => 4]); // sudah terisi di Genap

        $res = $this->postJson('/admin/tugas-mengajar/salin', ['semester_id' => $this->genap->id])->assertOk();

        $this->assertStringContainsString('2 tugas disalin', $res->json('message'));
        $this->assertSame($this->sari->id, TugasMengajar::where('semester_id', $this->genap->id)->where('rombel_id', $this->b7->id)->value('guru_id'), 'isian yang sudah ada tidak ditimpa');
        $this->assertSame(3, TugasMengajar::where('semester_id', $this->genap->id)->where('mapel_id', $this->info->id)->value('jp_per_minggu'), 'JP ikut tersalin');
    }

    public function test_salin_dari_tahun_lalu_memadankan_rombel_menurut_nama(): void
    {
        $this->actingAs($this->admin());
        $this->sel()->assertOk();

        $baru = TahunAjaran::buat('2027/2028');
        $baru->update(['status' => 'draf', 'dari_tahun_id' => $this->ganjil->tahun_ajaran_id]);
        $a7Baru = Kelas::create(['nama_kelas' => 'vii a', 'tahun_ajaran_id' => $baru->id]);
        Kelas::create(['nama_kelas' => 'VII B', 'tahun_ajaran_id' => $baru->id]);
        StrukturKurikulum::create(['tahun_ajaran_id' => $baru->id, 'tingkat' => 7, 'mapel_id' => $this->mtk->id, 'jp_per_minggu' => 5]);
        $ganjilBaru = $baru->semester->firstWhere('jenis', 'Ganjil');

        $this->postJson('/admin/tugas-mengajar/salin', ['semester_id' => $ganjilBaru->id])->assertOk();

        $t = TugasMengajar::where('semester_id', $ganjilBaru->id)->firstOrFail();
        $this->assertSame([$a7Baru->id, $this->budi->id, 4], [$t->rombel_id, $t->guru_id, $t->jp_per_minggu]);
    }

    // ------------------------------------------------------------ beban guru

    public function test_beban_dihitung_dan_memakai_pengaturan_bukan_angka_tetap(): void
    {
        $this->actingAs($this->admin());
        $this->sel()->assertOk(); // VII A Matematika 4 JP
        $this->sel(['rombel_id' => $this->b7->id])->assertOk(); // 4 JP
        $this->sel(['rombel_id' => $this->a8->id])->assertOk(); // 4 JP
        $this->sel(['mapel_id' => $this->info->id, 'jp' => 2])->assertOk(); // 2 JP -> 14 JP

        $beban = collect(TugasMengajarService::beban($this->ganjil))->keyBy('guru_id');
        $this->assertSame(14, $beban[$this->budi->id]['jp']);
        $this->assertSame(['Informatika', 'Matematika'], collect($beban[$this->budi->id]['mapel'])->sort()->values()->all());
        $this->assertEqualsCanonicalizing(['VII A', 'VII B', 'VIII A'], array_unique($beban[$this->budi->id]['rombel']));
        $this->assertSame(0, $beban[$this->sari->id]['jp']);

        $status = fn () => collect(TugasMengajarService::beban($this->ganjil))->keyBy('guru_id')[$this->budi->id]['status'];
        $this->assertSame('kurang', $status()); // 14 < 24 (bawaan)
        config(['akademik.target_jp_min' => 10]);
        $this->assertSame('sesuai', $status());
        config(['akademik.batas_jp_maks' => 12]);
        $this->assertSame('lebih', $status());
    }

    public function test_tugas_yang_sudah_tidak_ada_di_kurikulum_tidak_dihitung(): void
    {
        $this->actingAs($this->admin());
        $this->sel(['mapel_id' => $this->info->id])->assertOk();
        $this->assertSame(2, collect(TugasMengajarService::beban($this->ganjil))->firstWhere('guru_id', $this->budi->id)['jp']);

        StrukturKurikulum::where('mapel_id', $this->info->id)->delete();

        $this->assertSame(0, collect(TugasMengajarService::beban($this->ganjil))->firstWhere('guru_id', $this->budi->id)['jp']);
    }

    public function test_halaman_menampilkan_tabel_dan_beban_dan_hanya_untuk_admin(): void
    {
        $this->actingAs($this->admin());
        $this->sel()->assertOk();

        $this->get('/admin/tugas-mengajar')->assertOk()->assertSee('Rombel × mata pelajaran')->assertSee('Beban mengajar guru')->assertSee('VII A')->assertSee('Pak Budi');
        $this->getJson('/admin/tugas-mengajar/data?semester_id='.$this->ganjil->id)->assertOk()->assertJsonCount(3, 'peta.rombel')->assertJsonPath('pengaturan.mode', 'sesuai_mapel');

        foreach (['guru', 'siswa'] as $peran) {
            $this->actingAs(User::factory()->create(['role' => $peran]))->get('/admin/tugas-mengajar')->assertRedirect();
            $this->postJson('/admin/tugas-mengajar/sel', [])->assertForbidden();
        }
    }

    // ------------------------------------------------------------ penjagaan

    public function test_guru_mapel_dan_rombel_yang_dipakai_tugas_tidak_bisa_dihapus(): void
    {
        $this->actingAs($this->admin());
        $this->sel()->assertOk();

        $this->deleteJson("/admin/guru/{$this->budi->id}")->assertStatus(409)->assertJsonPath('message', fn ($m) => str_contains($m, 'Tugas Mengajar'));
        $this->deleteJson("/admin/mapel/{$this->mtk->id}")->assertStatus(409)->assertJsonPath('message', fn ($m) => str_contains($m, '1 tugas mengajar'));
        $this->deleteJson("/admin/kelas/{$this->a7->id}")->assertOk(); // rombel kosong boleh dihapus, tugasnya ikut bersih
        $this->assertSame(0, TugasMengajar::count());

        $this->deleteJson("/admin/mapel/{$this->ipa->id}")->assertStatus(409); // masih diampu Bu Sari
        $this->sari->tetapkanMapel([]);
        StrukturKurikulum::create(['tahun_ajaran_id' => $this->ganjil->tahun_ajaran_id, 'tingkat' => 7, 'mapel_id' => $this->ipa->id, 'jp_per_minggu' => 3]);
        $this->deleteJson("/admin/mapel/{$this->ipa->id}")->assertOk();
        $this->assertSame(0, StrukturKurikulum::where('mapel_id', $this->ipa->id)->count(), 'isian kurikulum ikut bersih');
    }

    public function test_semester_ditutup_dan_mode_baca_saja_menolak_perubahan(): void
    {
        $this->actingAs($this->admin());
        $this->sel()->assertOk();

        TahunAjaran::whereKey($this->ganjil->tahun_ajaran_id)->update(['status' => 'ditutup']);
        $this->sel(['guru_id' => null])->assertStatus(409);
        $this->postJson('/admin/tugas-mengajar/salin', ['semester_id' => $this->genap->id])->assertStatus(409);
        $this->assertSame($this->budi->id, TugasMengajar::first()->guru_id);

        TahunAjaran::whereKey($this->ganjil->tahun_ajaran_id)->update(['status' => 'aktif']);
        $this->sekolah->update(['tanpa_batas' => false]);
        AksesSekolah::lupakan();
        $this->sel(['guru_id' => null])->assertStatus(403)->assertJsonPath('baca_saja', true);
    }

    public function test_data_sekolah_lain_terpisah(): void
    {
        $lain = Sekolah::create(['nama' => 'Sekolah Lain', 'subdomain' => 'lain', 'jenjang' => 'SMP', 'status' => 'aktif', 'tanpa_batas' => true]);
        [$semesterLain, $rombelLain, $guruLain] = SekolahAktif::jalankan($lain, function () {
            $semester = Akademik::semesterAktif();
            $rombel = Kelas::create(['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $semester->tahun_ajaran_id]);
            $guru = Guru::create(['nip_guru' => 'lain', 'nama_guru' => 'Guru Sekolah Lain', 'jenis_kelamin' => 'Laki-Laki', 'no_hp' => '1', 'tanggal_lahir' => '1980-01-01', 'user_id' => User::factory()->create(['role' => 'guru'])->id]);
            TugasMengajar::create(['semester_id' => $semester->id, 'rombel_id' => $rombel->id, 'mapel_id' => 1, 'guru_id' => $guru->id, 'jp_per_minggu' => 9]);

            return [$semester, $rombel, $guru];
        });

        $this->actingAs($this->admin());
        $this->assertSame(0, TugasMengajar::count());
        $this->get('/admin/tugas-mengajar')->assertOk()->assertDontSee('Guru Sekolah Lain');
        $this->sel(['semester_id' => $semesterLain->id])->assertStatus(422)->assertJsonValidationErrors('semester_id');
        $this->sel(['rombel_id' => $rombelLain->id])->assertStatus(422)->assertJsonValidationErrors('rombel_id');
        $this->sel(['guru_id' => $guruLain->id])->assertStatus(422)->assertJsonValidationErrors('guru_id');
        $this->assertSame(0, GuruMapel::where('guru_id', $guruLain->id)->count());
    }

    // ------------------------------------------------------------ sumber kebenaran mapel guru

    private function nilaiSiswa(Kelas $kelas): void
    {
        Siswa::create(['user_id' => User::factory()->create(['role' => 'siswa'])->id, 'nisn' => fake()->unique()->numerify('##########'), 'nama_siswa' => 'Andi', 'agama' => 'Islam', 'jenis_kelamin' => 'Laki-Laki', 'tanggal_lahir' => '2010-01-01', 'kelas_id' => $kelas->id]);
    }

    private function boleh(Guru $guru, Mapel $mapel, Kelas $kelas): bool
    {
        $this->actingAs($guru->user);
        $status = $this->getJson("/guru/nilai/siswa?kelas_id={$kelas->id}&mapel_id={$mapel->id}&jenis=uh")->status();
        $this->assertContains($status, [200, 403]);

        return $status === 200;
    }

    public function test_guru_menilai_mapel_menurut_urutan_tugas_lalu_diampu_lalu_mapel_utama(): void
    {
        $this->nilaiSiswa($this->a7);
        $this->budi->tetapkanMapel([$this->mtk->id, $this->info->id], $this->mtk->id);

        // 2. belum ada tugas: semua mapel yang diampu
        $this->assertTrue($this->boleh($this->budi, $this->mtk, $this->a7));
        $this->assertTrue($this->boleh($this->budi, $this->info, $this->a7), 'mapel kedua yang diampu juga boleh');
        $this->assertFalse($this->boleh($this->budi, $this->ipa, $this->a7));

        // 1. ada tugas: hanya mapel yang ia ajar di rombel itu
        TugasMengajar::create(['semester_id' => $this->ganjil->id, 'rombel_id' => $this->a7->id, 'mapel_id' => $this->mtk->id, 'guru_id' => $this->budi->id, 'jp_per_minggu' => 4]);
        $this->assertTrue($this->boleh($this->budi, $this->mtk, $this->a7));
        $this->assertFalse($this->boleh($this->budi, $this->info, $this->a7), 'tugas semester ini menjadi acuan, bukan daftar yang diampu');
        $this->assertFalse($this->boleh($this->budi, $this->mtk, $this->b7), 'rombel lain yang bukan tugasnya');

        // 3. tidak ada tugas dan guru_mapel kosong: kolom lama guru.mapel_id
        TugasMengajar::query()->delete();
        GuruMapel::where('guru_id', $this->budi->id)->delete();
        $this->assertTrue($this->boleh($this->budi, $this->mtk, $this->a7));
        $this->assertFalse($this->boleh($this->budi, $this->info, $this->a7));
    }

    public function test_daftar_mapel_di_halaman_nilai_guru_mengikuti_sumber_kebenaran(): void
    {
        $this->budi->tetapkanMapel([$this->mtk->id, $this->info->id], $this->mtk->id);
        $this->actingAs($this->budi->user)->get('/guru/nilai')->assertOk()->assertSee('Informatika')->assertDontSee('IPA');

        TugasMengajar::create(['semester_id' => $this->ganjil->id, 'rombel_id' => $this->a7->id, 'mapel_id' => $this->mtk->id, 'guru_id' => $this->budi->id, 'jp_per_minggu' => 4]);
        $this->get('/guru/nilai')->assertOk()->assertSee('Matematika')->assertDontSee('Informatika');
    }

    public function test_pembantu_mapel_guru(): void
    {
        $this->budi->tetapkanMapel([$this->mtk->id, $this->info->id]);

        $this->assertEqualsCanonicalizing([$this->mtk->id, $this->info->id], MapelGuru::idDiampu($this->budi));
        $this->assertSame([$this->ipa->id], MapelGuru::idMapel($this->sari, $this->ganjil, $this->a7->id), 'tanpa tugas semester itu: mapel yang diampu');
    }
}
