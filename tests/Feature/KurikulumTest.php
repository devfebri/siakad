<?php

namespace Tests\Feature;

use App\Kelas;
use App\Mapel;
use App\Sekolah;
use App\StrukturKurikulum;
use App\Support\Akademik;
use App\Support\AksesSekolah;
use App\Support\PengaturanAkademik;
use App\Support\SekolahAktif;
use App\TahunAjaran;
use App\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tahap 1 penjadwalan: pengaturan akademik per sekolah dan struktur kurikulum (JP per mapel per tingkat). */
class KurikulumTest extends TestCase
{
    use RefreshDatabase;

    private TahunAjaran $ta;
    private Mapel $mtk;
    private Mapel $ipa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->ta = TahunAjaran::findOrFail(Akademik::semesterAktif()->tahun_ajaran_id);
        $this->rombel('VII A', $this->ta);
        $this->rombel('VIII A', $this->ta);
        $this->mtk = Mapel::create(['mapel_nama' => 'Matematika']);
        $this->ipa = Mapel::create(['mapel_nama' => 'IPA']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function rombel(string $nama, TahunAjaran $ta): Kelas
    {
        return Kelas::create(['nama_kelas' => $nama, 'tahun_ajaran_id' => $ta->id]);
    }

    private function tahunBaru(string $nama = '2027/2028'): TahunAjaran
    {
        $baru = TahunAjaran::buat($nama);
        $baru->update(['status' => 'draf', 'dari_tahun_id' => $this->ta->id]);

        return $baru;
    }

    private function sel(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/admin/kurikulum/sel', $data + ['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 7, 'mapel_id' => $this->mtk->id, 'jp' => 4]);
    }

    // ------------------------------------------------------------ struktur kurikulum

    public function test_isian_unik_per_tahun_tingkat_dan_mapel(): void
    {
        $buat = fn () => StrukturKurikulum::create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 7, 'mapel_id' => $this->mtk->id, 'jp_per_minggu' => 4]);
        $buat();

        $this->expectException(QueryException::class);
        $buat();
    }

    public function test_menyimpan_mengubah_dan_menghapus_satu_sel(): void
    {
        $this->actingAs($this->admin());

        $this->sel(['jp' => 4])->assertOk()->assertJsonPath('jp', 4)->assertJsonPath('total', 4);
        $this->sel(['mapel_id' => $this->ipa->id, 'jp' => 5])->assertOk()->assertJsonPath('total', 9);
        $this->sel(['jp' => '6'])->assertOk()->assertJsonPath('total', 11); // diubah, bukan digandakan
        $this->assertSame(2, StrukturKurikulum::count());

        $this->sel(['jp' => 0])->assertOk()->assertJsonPath('jp', null)->assertJsonPath('total', 5);
        $this->sel(['mapel_id' => $this->ipa->id, 'jp' => null])->assertOk()->assertJsonPath('total', 0);
        $this->assertSame(0, StrukturKurikulum::count());
    }

    public function test_isian_tidak_sah_ditolak(): void
    {
        $this->actingAs($this->admin());

        $this->sel(['jp' => 61])->assertStatus(422)->assertJsonValidationErrors('jp');
        $this->sel(['jp' => -1])->assertStatus(422)->assertJsonValidationErrors('jp');
        $this->sel(['jp' => 'banyak'])->assertStatus(422)->assertJsonValidationErrors('jp');
        $this->sel(['tingkat' => 13])->assertStatus(422)->assertJsonValidationErrors('tingkat');
        $this->sel(['tingkat' => 9])->assertStatus(422)->assertJsonValidationErrors('tingkat'); // belum ada rombel tingkat 9
        $this->sel(['mapel_id' => 9999])->assertStatus(422)->assertJsonValidationErrors('mapel_id');
        $this->assertSame(0, StrukturKurikulum::count());
    }

    public function test_tahun_ajaran_ditutup_tidak_bisa_diubah(): void
    {
        $this->actingAs($this->admin());
        $this->sel()->assertOk();
        $this->ta->update(['status' => 'ditutup']);

        $this->sel(['jp' => 9])->assertStatus(409);
        $this->postJson('/admin/kurikulum/salin', ['tahun_ajaran_id' => $this->ta->id])->assertStatus(409);
        $this->assertSame(4, StrukturKurikulum::first()->jp_per_minggu);
        $this->get('/admin/kurikulum?ta='.$this->ta->id)->assertOk()->assertSee('sudah ditutup');
    }

    public function test_mode_baca_saja_langganan_menolak_perubahan(): void
    {
        $this->actingAs($this->admin());
        $this->sekolah->update(['tanpa_batas' => false]); // tanpa langganan = baca-saja
        AksesSekolah::lupakan();

        $this->sel()->assertStatus(403)->assertJsonPath('baca_saja', true);
        $this->assertSame(0, StrukturKurikulum::count());
    }

    public function test_salin_dari_tahun_sebelumnya_hanya_mengisi_yang_kosong(): void
    {
        $this->actingAs($this->admin());
        foreach ([[7, $this->mtk, 4], [7, $this->ipa, 5], [8, $this->mtk, 4], [9, $this->mtk, 3]] as [$tingkat, $mapel, $jp]) {
            StrukturKurikulum::create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => $tingkat, 'mapel_id' => $mapel->id, 'jp_per_minggu' => $jp]);
        }

        $baru = $this->tahunBaru();
        $this->rombel('VII A', $baru);
        $this->rombel('VIII A', $baru); // tingkat 9 belum ada di tahun baru
        StrukturKurikulum::create(['tahun_ajaran_id' => $baru->id, 'tingkat' => 7, 'mapel_id' => $this->mtk->id, 'jp_per_minggu' => 2]);

        $this->postJson('/admin/kurikulum/salin', ['tahun_ajaran_id' => $baru->id])->assertOk()->assertJsonPath('disalin', 2)->assertJsonPath('dilewati', 2);

        $peta = StrukturKurikulum::where('tahun_ajaran_id', $baru->id)->get()->mapWithKeys(fn ($s) => [$s->tingkat.'-'.$s->mapel_id => $s->jp_per_minggu]);
        $this->assertSame(2, $peta['7-'.$this->mtk->id], 'isian yang sudah ada tidak ditimpa');
        $this->assertSame(5, $peta['7-'.$this->ipa->id]);
        $this->assertSame(4, $peta['8-'.$this->mtk->id]);
        $this->assertCount(3, $peta, 'tingkat 9 tidak ikut');

        // disalin ulang: tidak ada yang berubah dan tidak ada yang digandakan
        $this->postJson('/admin/kurikulum/salin', ['tahun_ajaran_id' => $baru->id])->assertOk()->assertJsonPath('disalin', 0);
        $this->assertSame(3, StrukturKurikulum::where('tahun_ajaran_id', $baru->id)->count());
    }

    public function test_salin_tanpa_tahun_sebelumnya_ditolak(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/admin/kurikulum/salin', ['tahun_ajaran_id' => $this->ta->id])->assertStatus(422)->assertJsonValidationErrors('dari_id');
    }

    public function test_tingkat_dibaca_dari_nama_rombel_dan_rombel_tanpa_tingkat_dilaporkan(): void
    {
        $this->rombel('Kelas Khusus', $this->ta);

        $hasil = StrukturKurikulum::tingkatDi($this->ta);

        $this->assertSame([7 => 1, 8 => 1], $hasil['tingkat']);
        $this->assertSame(1, $hasil['tanpa_tingkat']);
        $this->actingAs($this->admin())->get('/admin/kurikulum')->assertOk()->assertSee('1 rombel belum terbaca tingkatnya');
    }

    public function test_halaman_menampilkan_total_dan_hanya_untuk_admin(): void
    {
        StrukturKurikulum::create(['tahun_ajaran_id' => $this->ta->id, 'tingkat' => 7, 'mapel_id' => $this->mtk->id, 'jp_per_minggu' => 4]);

        $this->get('/admin/kurikulum')->assertRedirect();
        $this->actingAs($this->admin())->get('/admin/kurikulum')->assertOk()->assertSee('Matematika')->assertSee('Tingkat 7')->assertSee('Total JP per minggu');

        foreach (['guru', 'siswa'] as $peran) {
            $this->actingAs(User::factory()->create(['role' => $peran]))->get('/admin/kurikulum')->assertRedirect();
            $this->postJson('/admin/kurikulum/sel', [])->assertForbidden();
        }
    }

    public function test_data_sekolah_lain_terpisah(): void
    {
        $lain = Sekolah::create(['nama' => 'Sekolah Lain', 'subdomain' => 'lain', 'jenjang' => 'SMP', 'status' => 'aktif', 'tanpa_batas' => true]);
        [$taLain, $mapelLain] = SekolahAktif::jalankan($lain, function () {
            $ta = TahunAjaran::buat('2026/2027');
            Kelas::create(['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $ta->id]);
            $mapel = Mapel::create(['mapel_nama' => 'Rahasia Sekolah Lain']);
            StrukturKurikulum::create(['tahun_ajaran_id' => $ta->id, 'tingkat' => 7, 'mapel_id' => $mapel->id, 'jp_per_minggu' => 9]);

            return [$ta, $mapel];
        });

        $this->actingAs($this->admin());
        $this->get('/admin/kurikulum')->assertOk()->assertDontSee('Rahasia Sekolah Lain');
        $this->assertSame(0, StrukturKurikulum::count());

        $this->sel(['tahun_ajaran_id' => $taLain->id])->assertStatus(422)->assertJsonValidationErrors('tahun_ajaran_id');
        $this->sel(['mapel_id' => $mapelLain->id])->assertStatus(422)->assertJsonValidationErrors('mapel_id');
        $this->postJson('/admin/kurikulum/salin', ['tahun_ajaran_id' => $this->ta->id, 'dari_id' => $taLain->id])->assertStatus(422);
        $this->assertSame(1, SekolahAktif::jalankan($lain, fn () => StrukturKurikulum::count()));
    }

    // ------------------------------------------------------------ pengaturan akademik

    public function test_durasi_jp_bawaan_mengikuti_jenjang(): void
    {
        foreach (['SD' => 35, 'MI' => 35, 'SMP' => 40, 'MTs' => 40, 'SMA' => 45, 'SMK' => 45, 'Lainnya' => 40] as $jenjang => $menit) {
            $this->sekolah->update(['jenjang' => $jenjang]);
            $this->assertSame($menit, PengaturanAkademik::durasiJp($this->sekolah), $jenjang);
        }

        config(['akademik.durasi_jp' => 50]);
        $this->assertSame(50, PengaturanAkademik::durasiJp($this->sekolah), 'pilihan admin mengalahkan jenjang');
    }

    public function test_bawaan_pengaturan_sesuai_ketentuan(): void
    {
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], PengaturanAkademik::hariSekolah());
        $this->assertSame('07:00', PengaturanAkademik::jamMasuk());
        $this->assertTrue(PengaturanAkademik::tampilBeban());
        $this->assertSame([24, 40, 3, 'sesuai_mapel'], [PengaturanAkademik::targetJpMin(), PengaturanAkademik::batasJpMaks(), PengaturanAkademik::maksJpPerHari(), PengaturanAkademik::modePilihGuru()]);
    }

    public function test_admin_mengatur_dan_angka_beban_berasal_dari_pengaturan(): void
    {
        $this->actingAs($this->admin());

        $this->putJson('/admin/pengaturan/situs/penjadwalan', [
            'durasi_jp' => 50, 'hari_sekolah' => 6, 'jam_masuk' => '06:45', 'mode_pilih_guru' => 'ketat', 'maks_jp_per_hari' => 2,
            'tampil_beban' => 0, 'target_jp_min' => 20, 'batas_jp_maks' => 36,
        ])->assertOk();

        $this->get('/admin/kurikulum')->assertOk(); // pengaturan tersimpan diterapkan pada request berikutnya

        $this->assertSame(50, PengaturanAkademik::durasiJp());
        $this->assertSame([1, 2, 3, 4, 5, 6], PengaturanAkademik::hariSekolah());
        $this->assertSame('06:45', PengaturanAkademik::jamMasuk());
        $this->assertFalse(PengaturanAkademik::tampilBeban());
        $this->assertSame(['ketat', 2], [PengaturanAkademik::modePilihGuru(), PengaturanAkademik::maksJpPerHari()]);

        // 22 JP "kurang" bila targetnya 24, tetapi "sesuai" bila admin menurunkannya ke 20
        $this->assertSame(['kurang', 'sesuai', 'sesuai', 'lebih'], array_map([PengaturanAkademik::class, 'statusBeban'], [19, 22, 36, 37]));
        $this->get('/admin/pengaturan?tab=penjadwalan')->assertOk()->assertSee('Durasi 1 JP')->assertSee('Batas maksimal JP');
    }

    public function test_pengaturan_akademik_divalidasi(): void
    {
        $this->actingAs($this->admin());
        $ok = ['hari_sekolah' => 5, 'jam_masuk' => '07:00', 'mode_pilih_guru' => 'bebas', 'maks_jp_per_hari' => 3, 'target_jp_min' => 24, 'batas_jp_maks' => 40];

        $this->putJson('/admin/pengaturan/situs/penjadwalan', $ok)->assertOk();
        $this->putJson('/admin/pengaturan/situs/penjadwalan', ['hari_sekolah' => 8] + $ok)->assertStatus(422)->assertJsonValidationErrors('hari_sekolah');
        $this->putJson('/admin/pengaturan/situs/penjadwalan', ['jam_masuk' => '7 pagi'] + $ok)->assertStatus(422)->assertJsonValidationErrors('jam_masuk');
        $this->putJson('/admin/pengaturan/situs/penjadwalan', ['durasi_jp' => 5] + $ok)->assertStatus(422)->assertJsonValidationErrors('durasi_jp');
        $this->putJson('/admin/pengaturan/situs/penjadwalan', ['mode_pilih_guru' => 'sembarang'] + $ok)->assertStatus(422)->assertJsonValidationErrors('mode_pilih_guru');
        $this->putJson('/admin/pengaturan/situs/penjadwalan', ['batas_jp_maks' => 0] + $ok)->assertStatus(422)->assertJsonValidationErrors('batas_jp_maks');
    }

    public function test_pengaturan_akademik_terpisah_per_sekolah(): void
    {
        $this->actingAs($this->admin());
        $this->putJson('/admin/pengaturan/situs/penjadwalan', ['hari_sekolah' => 6, 'jam_masuk' => '06:30', 'mode_pilih_guru' => 'bebas', 'maks_jp_per_hari' => 3, 'target_jp_min' => 10, 'batas_jp_maks' => 20])->assertOk();

        $lain = Sekolah::create(['nama' => 'Sekolah Lain', 'subdomain' => 'lain', 'jenjang' => 'SD', 'status' => 'aktif', 'tanpa_batas' => true]);
        $nilai = SekolahAktif::jalankan($lain, fn () => \App\Setting::values()['target_jp_min'] ?? null);

        $this->assertNull($nilai);
    }
}
