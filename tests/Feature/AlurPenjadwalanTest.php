<?php

namespace Tests\Feature;

use App\Guru;
use App\Jadwal;
use App\JadwalDraf;
use App\JamPelajaranTemplate;
use App\Kelas;
use App\Mapel;
use App\Semester;
use App\StrukturKurikulum;
use App\Support\Akademik;
use App\Support\AksesSekolah;
use App\Support\JadwalLama;
use App\Support\JamPelajaranService as Jam;
use App\Support\LangkahPenjadwalan;
use App\Support\ProsesTahunan;
use App\TahunAjaran;
use App\TugasMengajar;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tahap 6 penjadwalan: wizard tahun ajaran baru, pembangun dari jadwal lama, menu, hak kepala sekolah, dan ringkasan guru. */
class AlurPenjadwalanTest extends TestCase
{
    use RefreshDatabase;

    private Semester $semester;
    private Kelas $a7;
    private Mapel $mtk;
    private Guru $budi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->semester = Akademik::semesterAktif();
        $this->a7 = Kelas::create(['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $this->semester->tahun_ajaran_id]);
        $this->mtk = Mapel::create(['mapel_nama' => 'Matematika']);
        $this->budi = Guru::create(['nip_guru' => 'b1', 'nama_guru' => 'Pak Budi', 'jenis_kelamin' => 'Laki-Laki', 'no_hp' => '0812', 'tanggal_lahir' => '1980-01-01', 'mapel_id' => $this->mtk->id, 'user_id' => User::factory()->create(['role' => 'guru'])->id]);
    }

    private function legacy(int $hari, string $mulai, string $selesai, ?Guru $guru = null, ?Kelas $kelas = null): Jadwal
    {
        return Jadwal::create(['kelas_id' => ($kelas ?? $this->a7)->id, 'mapel_id' => $this->mtk->id, 'guru_id' => ($guru ?? $this->budi)->id, 'hari' => $hari, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'semester_id' => $this->semester->id, 'ruang' => 'R1']);
    }

    // ------------------------------------------------------------ pembangun dari jadwal lama

    public function test_jp_dibulatkan_ke_atas_menurut_durasi_jp_sekolah(): void
    {
        $this->assertSame(2, JadwalLama::jp('07:00:00', '08:30:00', 45)); // 90 menit = 2 JP
        $this->assertSame(3, JadwalLama::jp('07:00:00', '08:30:00', 40)); // 2,25 -> 3
        $this->assertSame(2, JadwalLama::jp('07:00', '08:00', 45)); // 1,33 -> 2
        $this->assertSame(1, JadwalLama::jp('07:00', '07:10', 45), 'minimal 1 JP');
        config(['akademik.durasi_jp' => 30]);
        $this->assertSame(2, JadwalLama::jp('07:00', '08:00'));
    }

    public function test_jadwal_lama_menjadi_tugas_mengajar_dan_draf_dan_aman_diulang(): void
    {
        config(['akademik.durasi_jp' => 45]);
        $a = $this->legacy(1, '07:00:00', '08:30:00');
        $b = $this->legacy(3, '07:00:00', '07:45:00');

        $hasil = JadwalLama::bangun($this->semester);
        $this->assertSame([1, 2, 0], [$hasil['tugas'], $hasil['draf'], $hasil['dilewati']]);

        $t = TugasMengajar::firstOrFail();
        $this->assertSame([$this->a7->id, $this->mtk->id, $this->budi->id, 3], [$t->rombel_id, $t->mapel_id, $t->guru_id, $t->jp_per_minggu], '2 JP + 1 JP');
        $this->assertSame([$t->id, $t->id], [$a->fresh()->tugas_mengajar_id, $b->fresh()->tugas_mengajar_id], 'baris jadwal ditautkan ke tugasnya');
        $this->assertSame([2, 1], JadwalDraf::orderBy('hari')->pluck('jp')->all());
        $this->assertSame(2, Jadwal::count(), 'jadwal lama tidak berubah selain penautan');
        $this->assertNull($a->fresh()->berlaku_mulai);

        $lagi = JadwalLama::bangun($this->semester);
        $this->assertSame([0, 0], [$lagi['tugas'], $lagi['draf']], 'idempoten');
        $this->assertSame([1, 2], [TugasMengajar::count(), JadwalDraf::count()]);
    }

    public function test_jadwal_lama_dipetakan_ke_nomor_jam_bila_cocok_dengan_template(): void
    {
        Jam::simpan(null, $this->semester->tahun_ajaran_id, 'Normal', [1], Jam::otomatis(['jam_masuk' => '07:00', 'durasi' => 45, 'jumlah_jam' => 4, 'istirahat' => [['setelah' => 2, 'menit' => 15]]]));
        $this->legacy(1, '07:00:00', '08:30:00'); // jam ke-1 sampai ke-2
        $this->legacy(1, '08:45:00', '09:30:00'); // jam ke-3 (setelah istirahat 08:30–08:45)
        $this->legacy(1, '10:30:00', '10:50:00'); // tidak cocok dengan jam mana pun

        JadwalLama::bangun($this->semester);

        $draf = JadwalDraf::orderBy('jam_mulai')->get();
        $this->assertSame([[1, 2, 2], [3, 3, 1], [null, null, 1]], $draf->map(fn ($d) => [$d->jam_ke_mulai, $d->jam_ke_selesai, $d->jp])->all());
        $this->assertSame(1, Jadwal::where('jam_mulai', '07:00:00')->value('jam_ke_mulai'));
    }

    public function test_dua_guru_untuk_satu_rombel_mapel_hanya_satu_yang_diambil(): void
    {
        $sari = Guru::create(['nip_guru' => 's1', 'nama_guru' => 'Bu Sari', 'jenis_kelamin' => 'Perempuan', 'no_hp' => '0812', 'tanggal_lahir' => '1980-01-01', 'mapel_id' => $this->mtk->id, 'user_id' => User::factory()->create(['role' => 'guru'])->id]);
        $this->legacy(1, '07:00:00', '07:45:00');
        $this->legacy(2, '07:00:00', '07:45:00');
        $this->legacy(3, '07:00:00', '07:45:00', $sari);

        $hasil = JadwalLama::bangun($this->semester);

        $this->assertSame([1, 2, 1], [$hasil['tugas'], $hasil['draf'], $hasil['dilewati']]);
        $this->assertSame($this->budi->id, TugasMengajar::first()->guru_id, 'guru yang paling banyak mengajar');
    }

    public function test_pratinjau_memperingatkan_jadwal_lama_yang_belum_ada_di_draf_dan_bisa_dibangun_dari_antarmuka(): void
    {
        Jam::simpan(null, $this->semester->tahun_ajaran_id, 'Normal', [1, 2, 3, 4, 5], Jam::otomatis(['jam_masuk' => '07:00', 'durasi' => 45, 'jumlah_jam' => 4]));
        $this->legacy(1, '07:00:00', '07:45:00');
        $this->legacy(2, '07:00:00', '07:45:00');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $rencana = fn () => $this->getJson("/admin/susun-jadwal/terbit?semester_id={$this->semester->id}&berlaku_mulai=".$this->semester->mulai->toDateString())->assertOk();

        $sebelum = $rencana();
        $this->assertSame([2, 2, true], [$sebelum->json('lama_tanpa_draf'), $sebelum->json('diakhiri'), $sebelum->json('draf_kosong')], 'menerbitkan draf kosong akan mengakhiri jadwal lama');

        $this->postJson('/admin/susun-jadwal/dari-jadwal-lama', ['semester_id' => $this->semester->id])->assertOk()->assertJsonPath('draf', 2)->assertJsonPath('tugas', 1);

        $sesudah = $rencana();
        $this->assertSame([0, 0, 2, false], [0, $sesudah->json('diakhiri'), $sesudah->json('tetap'), $sesudah->json('draf_kosong')]);
        $this->assertSame(0, $sesudah->json('lama_tanpa_draf'));

        $this->postJson('/admin/susun-jadwal/terbit', ['semester_id' => $this->semester->id, 'berlaku_mulai' => $this->semester->mulai->toDateString()])->assertCreated();
        $this->assertSame(2, Jadwal::whereNull('berlaku_sampai')->count(), 'jadwal lama tetap berlaku setelah diterbitkan dari draf hasil bangunan');
        $this->assertSame(2, Jadwal::count());

        foreach (['guru', 'siswa', 'kepsek'] as $peran) {
            $this->actingAs(User::factory()->create(['role' => $peran]))->postJson('/admin/susun-jadwal/dari-jadwal-lama', [])->assertForbidden();
        }
    }

    // ------------------------------------------------------------ salin saat membuka tahun ajaran baru

    public function test_buka_tahun_baru_menyalin_kurikulum_jam_tugas_dan_draf_tanpa_menerbitkan(): void
    {
        $ta = $this->semester->tahun_ajaran_id;
        StrukturKurikulum::create(['tahun_ajaran_id' => $ta, 'tingkat' => 7, 'mapel_id' => $this->mtk->id, 'jp_per_minggu' => 4]);
        Jam::simpan(null, $ta, 'Normal', [1], Jam::otomatis(['jam_masuk' => '07:00', 'durasi' => 40, 'jumlah_jam' => 4]));
        $tugas = TugasMengajar::create(['semester_id' => $this->semester->id, 'rombel_id' => $this->a7->id, 'mapel_id' => $this->mtk->id, 'guru_id' => $this->budi->id, 'jp_per_minggu' => 4]);
        JadwalDraf::create(['semester_id' => $this->semester->id, 'rombel_id' => $this->a7->id, 'tugas_mengajar_id' => $tugas->id, 'hari' => 1, 'jam_ke_mulai' => 1, 'jam_ke_selesai' => 2, 'jp' => 2, 'jam_mulai' => '07:00:00', 'jam_selesai' => '08:20:00', 'ruang' => 'R1']);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $baru = ProsesTahunan::bukaTahunBaru('2027/2028', true, true);

        $ganjil = $baru->semester->firstWhere('jenis', 'Ganjil');
        $rombelBaru = Kelas::where('tahun_ajaran_id', $baru->id)->where('nama_kelas', 'VII A')->firstOrFail();
        $this->assertSame(1, StrukturKurikulum::where('tahun_ajaran_id', $baru->id)->count());
        $this->assertSame(1, JamPelajaranTemplate::where('tahun_ajaran_id', $baru->id)->count());
        $t = TugasMengajar::where('semester_id', $ganjil->id)->firstOrFail();
        $this->assertSame([$rombelBaru->id, $this->budi->id, 4], [$t->rombel_id, $t->guru_id, $t->jp_per_minggu]);
        $d = JadwalDraf::where('semester_id', $ganjil->id)->firstOrFail();
        $this->assertSame([$rombelBaru->id, $t->id, 1, 2, '08:20:00', 'R1'], [$d->rombel_id, $d->tugas_mengajar_id, $d->jam_ke_mulai, $d->jam_ke_selesai, $d->jam_selesai, $d->ruang]);
        $this->assertSame(0, Jadwal::where('semester_id', $ganjil->id)->count(), 'tidak ada jadwal terbit sebelum diperiksa dan diterbitkan');

        // tanpa opsi salin: tahun baru kosong
        $kosong = TahunAjaran::buat('2030/2031');
        $this->assertSame([0, 0], [TugasMengajar::whereIn('semester_id', $kosong->semester->pluck('id'))->count(), JadwalDraf::whereIn('semester_id', $kosong->semester->pluck('id'))->count()]);
    }

    public function test_membatalkan_tahun_draf_membersihkan_bahan_penjadwalan_yang_disalin(): void
    {
        $ta = $this->semester->tahun_ajaran_id;
        StrukturKurikulum::create(['tahun_ajaran_id' => $ta, 'tingkat' => 7, 'mapel_id' => $this->mtk->id, 'jp_per_minggu' => 4]);
        Jam::simpan(null, $ta, 'Normal', [1], Jam::otomatis(['jam_masuk' => '07:00', 'durasi' => 40, 'jumlah_jam' => 4]));
        $this->legacy(1, '07:00:00', '07:40:00');

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $baru = ProsesTahunan::bukaTahunBaru('2027/2028', false, true);
        $this->assertSame(1, JamPelajaranTemplate::where('tahun_ajaran_id', $baru->id)->count());

        $this->deleteJson('/admin/proses-tahunan/tahun')->assertOk();

        $this->assertSame([0, 0, 0, 0], [
            JamPelajaranTemplate::where('tahun_ajaran_id', $baru->id)->count(), StrukturKurikulum::where('tahun_ajaran_id', $baru->id)->count(),
            TugasMengajar::whereNotIn('semester_id', [$this->semester->id])->count(), JadwalDraf::whereNotIn('semester_id', [$this->semester->id])->count(),
        ]);
        $this->assertSame(1, JamPelajaranTemplate::where('tahun_ajaran_id', $ta)->count(), 'tahun ajaran aktif tidak tersentuh');
    }

    // ------------------------------------------------------------ wizard

    public function test_langkah_penjadwalan_berubah_status_mengikuti_pekerjaan(): void
    {
        $status = fn () => collect(LangkahPenjadwalan::untuk(TahunAjaran::find($this->semester->tahun_ajaran_id)))->pluck('selesai', 'kunci')->all();

        $awal = $status();
        $this->assertSame([true, true, false, false, false, false, false], array_values($awal), 'tahun dan rombel sudah ada');

        StrukturKurikulum::create(['tahun_ajaran_id' => $this->semester->tahun_ajaran_id, 'tingkat' => 7, 'mapel_id' => $this->mtk->id, 'jp_per_minggu' => 2]);
        $this->assertTrue($status()['kurikulum']);

        $t = TugasMengajar::create(['semester_id' => $this->semester->id, 'rombel_id' => $this->a7->id, 'mapel_id' => $this->mtk->id, 'guru_id' => null, 'jp_per_minggu' => 2]);
        $this->assertFalse($status()['tugas'], 'masih ada tugas tanpa guru');
        $t->update(['guru_id' => $this->budi->id]);
        $this->assertTrue($status()['tugas']);

        config(['akademik.hari_sekolah' => 5]);
        Jam::simpan(null, $this->semester->tahun_ajaran_id, 'Sebagian', [1, 2], Jam::otomatis(['jam_masuk' => '07:00', 'durasi' => 40, 'jumlah_jam' => 4]));
        $this->assertFalse($status()['jam'], 'hari Rabu–Jumat belum punya jam');
        Jam::simpan(null, $this->semester->tahun_ajaran_id, 'Sisanya', [3, 4, 5], Jam::otomatis(['jam_masuk' => '07:00', 'durasi' => 40, 'jumlah_jam' => 4]));
        $this->assertTrue($status()['jam']);

        $this->assertFalse($status()['susun']);
        JadwalDraf::create(['semester_id' => $this->semester->id, 'rombel_id' => $this->a7->id, 'tugas_mengajar_id' => $t->id, 'hari' => 1, 'jam_ke_mulai' => 1, 'jam_ke_selesai' => 2, 'jp' => 2, 'jam_mulai' => '07:00:00', 'jam_selesai' => '08:20:00']);
        $this->assertTrue($status()['susun']);
        $this->assertFalse($status()['terbit']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->postJson('/admin/susun-jadwal/terbit', ['semester_id' => $this->semester->id, 'berlaku_mulai' => $this->semester->mulai->toDateString()])->assertCreated();
        $this->assertTrue($status()['terbit']);
    }

    public function test_halaman_proses_tahunan_dan_pengaturan_awal_menampilkan_langkah(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/setup')->assertOk()->assertSee('Lanjutan: penjadwalan pelajaran')->assertSee('Tugas mengajar')->assertSee('Terbitkan');

        ProsesTahunan::bukaTahunBaru('2027/2028');
        $this->get('/admin/proses-tahunan')->assertOk()->assertSee('Langkah 1 dari 6')->assertSee('Kurikulum')->assertSee('Jam pelajaran');
    }

    public function test_halaman_siapkan_tahun_ajaran_menampilkan_langkah_dan_statusnya(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        // tanpa tahun baru: langkah pertama opsional, jadwal tahun berjalan tetap bisa disiapkan
        $this->get('/admin/persiapan-tahun')->assertOk()->assertSee('Siapkan Tahun Ajaran')->assertSee('Opsional')->assertSee('Kurikulum (JP per tingkat)')->assertSee('Terbitkan')->assertDontSee('Aktifkan tahun ajaran');

        ProsesTahunan::bukaTahunBaru('2027/2028');
        $this->get('/admin/persiapan-tahun')->assertOk()->assertSee('2027/2028')->assertSee('Draf')->assertSee('Aktifkan tahun ajaran 2027/2028')->assertSee('Tugas mengajar')->assertDontSee('Opsional');

        // tiap halaman langkah memuat penunjuk langkah dengan tautan ke halaman berikutnya
        $this->get('/admin/kurikulum')->assertOk()->assertSee('Langkah 2 dari 6')->assertSee(route('admin/tugas-mengajar'), false);
        $this->get('/admin/susun-jadwal?tab=terbit')->assertOk()->assertSee('Langkah 6 dari 6');
    }

    public function test_siapkan_tahun_ajaran_hanya_untuk_admin(): void
    {
        foreach (['guru', 'kepsek', 'siswa'] as $peran) {
            $this->actingAs(User::factory()->create(['role' => $peran]))->get('/admin/persiapan-tahun')->assertRedirect();
        }
    }

    public function test_pengaturan_awal_tetap_lima_langkah_dan_tidak_dihitung_penjadwalan(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get('/admin/setup')->assertOk()->assertSee('Lima langkah')->assertDontSee('Enam langkah');
    }

    // ------------------------------------------------------------ menu

    public function test_menu_admin_dirapikan_dan_langkah_penjadwalan_disatukan(): void
    {
        $menu = AksesSekolah::saringMenu(config('admin-menu.admin'));
        $labels = array_map(fn ($m) => $m['header'] ?? $m['label'], $menu);

        $this->assertSame(['Data Sekolah', 'Tahun Ajaran', 'Kegiatan Harian', 'Informasi & Layanan', 'Pengaturan', 'Bantuan'], array_values(array_filter($menu, fn ($m) => isset($m['header']))) ? array_column(array_filter($menu, fn ($m) => isset($m['header'])), 'header') : []);
        $this->assertContains('Siapkan Tahun Ajaran', $labels);
        $this->assertContains('Kelas & Mapel', $labels);
        foreach (['Kurikulum', 'Tugas Mengajar', 'Jam Pelajaran', 'Susun Jadwal', 'Proses Tahunan', 'Kelas & Jadwal', 'Penjadwalan'] as $hilang) {
            $this->assertNotContains($hilang, $labels, "$hilang kini ada di dalam Siapkan Tahun Ajaran");
        }

        // halaman langkah tetap menyalakan menu "Siapkan Tahun Ajaran" dan menampilkan penunjuk langkah
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/kurikulum')->assertOk()->assertSee('Susun jadwal')->assertSee('Jam pelajaran');
    }

    public function test_pengaturan_awal_hanya_di_menu_sampai_ditandai_selesai(): void
    {
        $label = fn () => array_column(AksesSekolah::saringMenu(config('admin-menu.admin')), 'label');

        $this->assertContains('Pengaturan Awal', $label());
        \App\Setting::put(['setup_selesai' => '1']);
        $this->assertNotContains('Pengaturan Awal', $label());
    }

    // ------------------------------------------------------------ kepala sekolah baca saja

    public function test_kepala_sekolah_melihat_tugas_dan_jadwal_tanpa_bisa_mengubah(): void
    {
        $t = TugasMengajar::create(['semester_id' => $this->semester->id, 'rombel_id' => $this->a7->id, 'mapel_id' => $this->mtk->id, 'guru_id' => $this->budi->id, 'jp_per_minggu' => 4]);
        StrukturKurikulum::create(['tahun_ajaran_id' => $this->semester->tahun_ajaran_id, 'tingkat' => 7, 'mapel_id' => $this->mtk->id, 'jp_per_minggu' => 4]);
        Jam::simpan(null, $this->semester->tahun_ajaran_id, 'Normal', [1], Jam::otomatis(['jam_masuk' => '07:00', 'durasi' => 40, 'jumlah_jam' => 4]));
        JadwalDraf::create(['semester_id' => $this->semester->id, 'rombel_id' => $this->a7->id, 'tugas_mengajar_id' => $t->id, 'hari' => 1, 'jam_ke_mulai' => 1, 'jam_ke_selesai' => 1, 'jp' => 1, 'jam_mulai' => '07:00:00', 'jam_selesai' => '07:40:00']);

        $kepsek = User::factory()->create(['role' => 'kepsek']);
        $this->actingAs($kepsek);

        $this->get('/kepsek/tugas-mengajar')->assertOk()->assertSee('Beban mengajar guru')->assertSee('Pak Budi')->assertDontSee('Isi kolom')->assertDontSee('Salin dari semester sebelumnya');
        $this->get('/kepsek/susun-jadwal')->assertOk()->assertSee('Per rombel')->assertSee('Per guru')->assertDontSee('Riwayat penerbitan')->assertDontSee('Berlaku mulai tanggal')->assertDontSee('bi-send-check');
        $this->getJson("/kepsek/susun-jadwal/rombel?semester_id={$this->semester->id}&rombel_id={$this->a7->id}")->assertOk()->assertJsonPath('entries.0.mapel', 'Matematika');
        $this->getJson("/kepsek/susun-jadwal/guru?semester_id={$this->semester->id}&guru_id={$this->budi->id}")->assertOk()->assertJsonPath('jp_terjadwal', 1);
        $this->getJson("/kepsek/susun-jadwal/ringkasan?semester_id={$this->semester->id}")->assertOk();

        // semua jalur tulis tetap tertutup untuk kepala sekolah
        $this->postJson('/admin/tugas-mengajar/sel', [])->assertForbidden();
        $this->postJson('/admin/susun-jadwal', [])->assertForbidden();
        $this->postJson('/admin/susun-jadwal/terbit', [])->assertForbidden();
        $this->postJson('/admin/jam-pelajaran', [])->assertForbidden();
        $this->postJson('/admin/kurikulum/sel', [])->assertForbidden();
        $this->get('/admin/susun-jadwal')->assertRedirect();

        $menu = array_column(AksesSekolah::saringMenu(config('admin-menu.kepsek')), 'label');
        $this->assertContains('Tugas Mengajar', $menu);
        $this->assertContains('Jadwal Pelajaran', $menu);
    }

    public function test_guru_dan_siswa_tidak_bisa_membuka_halaman_penjadwalan_kepala_sekolah(): void
    {
        foreach (['guru', 'siswa'] as $peran) {
            $this->actingAs(User::factory()->create(['role' => $peran]));
            $this->get('/kepsek/tugas-mengajar')->assertRedirect();
            $this->get('/kepsek/susun-jadwal')->assertRedirect();
        }
    }

    // ------------------------------------------------------------ guru

    public function test_guru_melihat_total_jp_dan_tugas_mengajarnya(): void
    {
        $ta = $this->semester->tahun_ajaran_id;
        $ipa = Mapel::create(['mapel_nama' => 'IPA']);
        foreach ([$this->mtk, $ipa] as $m) {
            StrukturKurikulum::create(['tahun_ajaran_id' => $ta, 'tingkat' => 7, 'mapel_id' => $m->id, 'jp_per_minggu' => 4]);
        }
        TugasMengajar::create(['semester_id' => $this->semester->id, 'rombel_id' => $this->a7->id, 'mapel_id' => $this->mtk->id, 'guru_id' => $this->budi->id, 'jp_per_minggu' => 4]);
        TugasMengajar::create(['semester_id' => $this->semester->id, 'rombel_id' => $this->a7->id, 'mapel_id' => $ipa->id, 'guru_id' => $this->budi->id, 'jp_per_minggu' => 3]);
        TugasMengajar::create(['semester_id' => $this->semester->id, 'rombel_id' => $this->a7->id, 'mapel_id' => Mapel::create(['mapel_nama' => 'Seni'])->id, 'guru_id' => $this->budi->id, 'jp_per_minggu' => 9]); // sudah tidak ada di kurikulum

        $res = $this->actingAs($this->budi->user)->get('/guru/jadwal')->assertOk();

        $res->assertSee('JP per minggu')->assertSee('Tugas mengajar saya')->assertSee('Matematika')->assertSee('IPA')->assertSee('VII A')->assertDontSee('Seni');
        $this->assertStringContainsString('>7</span><span class="text-sm font-semibold text-slate-500">JP per minggu', preg_replace('/\s+/', ' ', str_replace("\n", '', $res->getContent())) ?: '');
    }
}
