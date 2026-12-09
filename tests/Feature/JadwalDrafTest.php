<?php

namespace Tests\Feature;

use App\Guru;
use App\JadwalDraf;
use App\KetersediaanGuru;
use App\Kelas;
use App\Mapel;
use App\Sekolah;
use App\Semester;
use App\Support\Akademik;
use App\Support\AksesSekolah;
use App\Support\CekBentrokJadwal;
use App\Support\JamPelajaranService as Jam;
use App\Support\SekolahAktif;
use App\Support\TugasMengajarService;
use App\TugasMengajar;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tahap 4 penjadwalan: draf jadwal manual dengan pemeriksaan bentrok, peringatan, ketersediaan guru, dan kelengkapan. */
class JadwalDrafTest extends TestCase
{
    use RefreshDatabase;

    private Semester $semester;
    private Kelas $a7;
    private Kelas $b7;
    private Mapel $mtk;
    private Mapel $ipa;
    private Guru $budi;
    private Guru $sari;
    private TugasMengajar $mtkA;
    private TugasMengajar $mtkB;
    private TugasMengajar $ipaA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->semester = Akademik::semesterAktif();
        $ta = $this->semester->tahun_ajaran_id;

        // Normal (Senin–Kamis): 8 jam @40 menit, istirahat setelah jam 3 dan 6. Jumat: 4 jam tanpa istirahat.
        Jam::simpan(null, $ta, 'Normal', [1, 2, 3, 4], Jam::otomatis(['jam_masuk' => '07:00', 'durasi' => 40, 'jumlah_jam' => 8, 'istirahat' => [['setelah' => 3, 'menit' => 15], ['setelah' => 6, 'menit' => 30]]]));
        Jam::simpan(null, $ta, 'Jumat', [5], Jam::otomatis(['jam_masuk' => '07:00', 'durasi' => 40, 'jumlah_jam' => 4]));

        $this->a7 = Kelas::create(['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $ta]);
        $this->b7 = Kelas::create(['nama_kelas' => 'VII B', 'tahun_ajaran_id' => $ta]);
        $this->mtk = Mapel::create(['mapel_nama' => 'Matematika']);
        $this->ipa = Mapel::create(['mapel_nama' => 'IPA']);
        foreach ([[7, $this->mtk, 4], [7, $this->ipa, 3]] as [$tingkat, $mapel, $jp]) {
            \App\StrukturKurikulum::create(['tahun_ajaran_id' => $ta, 'tingkat' => $tingkat, 'mapel_id' => $mapel->id, 'jp_per_minggu' => $jp]);
        }

        $this->budi = $this->guru('Pak Budi', $this->mtk);
        $this->sari = $this->guru('Bu Sari', $this->ipa);
        $this->mtkA = $this->tugas($this->a7, $this->mtk, $this->budi, 4);
        $this->mtkB = $this->tugas($this->b7, $this->mtk, $this->budi, 4);
        $this->ipaA = $this->tugas($this->a7, $this->ipa, $this->sari, 3);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function guru(string $nama, Mapel $mapel): Guru
    {
        return Guru::create(['nip_guru' => 'n'.$nama, 'nama_guru' => $nama, 'jenis_kelamin' => 'Laki-Laki', 'no_hp' => '0812', 'tanggal_lahir' => '1980-01-01', 'mapel_id' => $mapel->id, 'user_id' => User::factory()->create(['role' => 'guru'])->id]);
    }

    private function tugas(Kelas $rombel, Mapel $mapel, ?Guru $guru, int $jp): TugasMengajar
    {
        return TugasMengajar::create(['semester_id' => $this->semester->id, 'rombel_id' => $rombel->id, 'mapel_id' => $mapel->id, 'guru_id' => $guru?->id, 'jp_per_minggu' => $jp]);
    }

    private function blok(TugasMengajar $tugas, int $hari, int $mulai, ?int $selesai = null, array $extra = []): array
    {
        return $extra + ['semester_id' => $this->semester->id, 'rombel_id' => $tugas->rombel_id, 'tugas_id' => $tugas->id, 'hari' => $hari, 'jam_ke_mulai' => $mulai, 'jam_ke_selesai' => $selesai ?? $mulai];
    }

    private function simpan(TugasMengajar $tugas, int $hari, int $mulai, ?int $selesai = null, array $extra = [])
    {
        return $this->postJson('/admin/susun-jadwal', $this->blok($tugas, $hari, $mulai, $selesai, $extra));
    }

    // ------------------------------------------------------------ menyimpan blok

    public function test_blok_disimpan_dengan_jam_dan_jp_dari_template(): void
    {
        $res = $this->simpan($this->mtkA, 1, 1, 2, ['ruang' => ' R-1 '])->assertCreated();

        $d = JadwalDraf::findOrFail($res->json('id'));
        $this->assertSame([1, 1, 2, 2, '07:00:00', '08:20:00', 'R-1'], [$d->hari, $d->jam_ke_mulai, $d->jam_ke_selesai, $d->jp, $d->jam_mulai, $d->jam_selesai, $d->ruang]);
        $this->assertSame($this->mtkA->id, $d->tugas_mengajar_id);
        $this->assertSame([], $res->json('warnings'));
    }

    public function test_blok_tidak_boleh_melewati_istirahat_dan_jam_yang_tidak_ada_ditolak(): void
    {
        $this->simpan($this->mtkA, 1, 3, 4)->assertStatus(422)->assertJsonValidationErrors('jam_ke_mulai')->assertJsonPath('errors.jam_ke_mulai.0', fn ($m) => str_contains($m, 'istirahat'));
        $this->simpan($this->mtkA, 1, 6, 7)->assertStatus(422)->assertJsonPath('errors.jam_ke_mulai.0', fn ($m) => str_contains($m, 'Pecah menjadi dua blok'));
        $this->simpan($this->mtkA, 5, 4, 5)->assertStatus(422)->assertJsonPath('errors.jam_ke_mulai.0', fn ($m) => str_contains($m, 'Jam ke-5 tidak ada')); // Jumat hanya 4 jam
        $this->simpan($this->mtkA, 1, 3, 2)->assertStatus(422);
        $this->assertSame(0, JadwalDraf::count());
        $this->simpan($this->mtkA, 1, 4, 5)->assertCreated(); // setelah istirahat: boleh
    }

    public function test_hari_tanpa_template_dan_bukan_hari_sekolah_ditolak(): void
    {
        // hari mana pun (Senin–Minggu) bisa dipakai, asal sudah dipasang ke template jam
        foreach ([5, 6, 7] as $hariSekolah) {
            config(['akademik.hari_sekolah' => $hariSekolah]);
            $this->simpan($this->mtkA, 7, 1)->assertStatus(422)->assertJsonPath('errors.jam_ke_mulai.0', fn ($m) => str_contains($m, 'belum dipasang ke template'));
        }
        $this->simpan($this->mtkA, 6, 1)->assertStatus(422)->assertJsonPath('errors.jam_ke_mulai.0', fn ($m) => str_contains($m, 'belum dipasang ke template'));
    }

    public function test_slot_istirahat_dan_kegiatan_tidak_bisa_diisi(): void
    {
        // jam_ke hanya menunjuk jam pelajaran; blok yang membentang melewati istirahat ditolak (lihat tes sebelumnya)
        $semester = $this->semester;
        $istirahat = Jam::slotHari($semester, 1)->firstWhere('jenis', 'istirahat');
        $this->assertNull($istirahat->jam_ke);

        $this->simpan($this->mtkA, 1, 3, 4)->assertStatus(422);
        $this->simpan($this->mtkA, 1, 4, 4)->assertCreated();
        $this->assertSame('09:15:00', JadwalDraf::first()->jam_mulai, 'jam ke-4 mulai setelah istirahat, bukan di istirahat');
    }

    public function test_tugas_dari_rombel_atau_semester_lain_ditolak(): void
    {
        $this->postJson('/admin/susun-jadwal', $this->blok($this->mtkB, 1, 1, null, ['rombel_id' => $this->a7->id]))->assertStatus(422)->assertJsonPath('errors.jam_ke_mulai.0', fn ($m) => str_contains($m, 'Tugas mengajar tidak ditemukan'));
        $this->postJson('/admin/susun-jadwal', $this->blok($this->mtkA, 1, 1, null, ['tugas_id' => 99999]))->assertStatus(422)->assertJsonValidationErrors('tugas_id');
    }

    // ------------------------------------------------------------ bentrok

    public function test_rombel_yang_sudah_terisi_ditolak_dan_jam_berurutan_boleh(): void
    {
        $this->simpan($this->mtkA, 1, 1, 2)->assertCreated();

        $this->simpan($this->ipaA, 1, 2)->assertStatus(422)->assertJsonPath('errors.jam_ke_mulai.0', fn ($m) => str_contains($m, 'VII A sudah punya Matematika pada Senin 07:00–08:20'));
        $this->simpan($this->ipaA, 1, 1, 3)->assertStatus(422);
        $this->simpan($this->ipaA, 1, 3)->assertCreated(); // 08:20 tepat setelah blok pertama
        $this->simpan($this->ipaA, 2, 1)->assertCreated(); // hari lain
    }

    public function test_guru_yang_sama_di_rombel_lain_pada_jam_bertumpuk_ditolak(): void
    {
        $this->simpan($this->mtkA, 1, 1, 2)->assertCreated();

        $this->simpan($this->mtkB, 1, 2)->assertStatus(422)->assertJsonPath('errors.jam_ke_mulai.0', fn ($m) => str_contains($m, 'Pak Budi sudah mengajar Matematika di VII A pada Senin'));
        $this->simpan($this->mtkB, 1, 3)->assertCreated();
        $this->assertSame(2, JadwalDraf::count());
    }

    public function test_mengubah_atau_memindahkan_blok_sendiri_tidak_dianggap_bentrok(): void
    {
        $id = $this->simpan($this->mtkA, 1, 1, 2)->json('id');

        $this->putJson("/admin/susun-jadwal/{$id}", $this->blok($this->mtkA, 1, 2, 3, ['ruang' => 'Lab']))->assertOk(); // bergeser, bertumpuk dengan dirinya sendiri
        $d = JadwalDraf::find($id);
        $this->assertSame([2, 3, 'Lab'], [$d->jam_ke_mulai, $d->jam_ke_selesai, $d->ruang]);

        $this->simpan($this->ipaA, 2, 1)->assertCreated();
        $this->putJson("/admin/susun-jadwal/{$id}", $this->blok($this->mtkA, 2, 1))->assertStatus(422); // pindah ke Selasa jam 1: rombel sudah terisi IPA
        $this->putJson("/admin/susun-jadwal/{$id}", $this->blok($this->mtkA, 2, 4))->assertOk();
        $this->assertSame([2, 4, 1], [JadwalDraf::find($id)->hari, JadwalDraf::find($id)->jam_ke_mulai, JadwalDraf::find($id)->jp]);
        $this->assertSame(2, JadwalDraf::count(), 'dipindah, bukan digandakan');
    }

    public function test_pemeriksaan_langsung_tidak_menyimpan_apa_pun(): void
    {
        $this->simpan($this->mtkA, 1, 1)->assertCreated();

        $ok = $this->postJson('/admin/susun-jadwal/periksa', $this->blok($this->mtkB, 1, 2))->assertOk();
        $this->assertSame([[], 'slot'], [$ok->json('errors'), 'slot']);
        $this->assertSame(1, $ok->json('slot.jp'));

        $this->postJson('/admin/susun-jadwal/periksa', $this->blok($this->mtkB, 1, 1))->assertOk()->assertJsonCount(1, 'errors')->assertJsonPath('slot.mulai', '07:00:00');
        $this->assertSame(1, JadwalDraf::count());
    }

    // ------------------------------------------------------------ peringatan

    public function test_kelebihan_jp_tugas_hanya_memberi_peringatan(): void
    {
        $this->simpan($this->ipaA, 1, 1, 2)->assertCreated(); // 2 dari 3 JP
        $res = $this->simpan($this->ipaA, 2, 1, 2)->assertCreated(); // 4 dari 3 JP

        $this->assertStringContainsString('menjadi 4 JP, melebihi tugas mengajar (3 JP)', $res->json('warnings.0'));
        $this->assertSame(2, JadwalDraf::count());
    }

    public function test_batas_jp_per_hari_berasal_dari_pengaturan(): void
    {
        $this->simpan($this->mtkA, 1, 1, 3)->assertCreated()->assertJsonPath('warnings', []); // 3 JP, batas bawaan 3

        config(['akademik.maks_jp_per_hari' => 2]);
        $res = $this->postJson('/admin/susun-jadwal/periksa', $this->blok($this->mtkA, 1, 4, 4))->assertOk();
        $this->assertStringContainsString('menjadi 4 JP (batas yang disarankan 2 JP per hari)', collect($res->json('warnings'))->implode(' | '));
    }

    public function test_guru_tidak_bisa_mengajar_dan_tanpa_guru_hanya_peringatan(): void
    {
        KetersediaanGuru::create(['guru_id' => $this->budi->id, 'semester_id' => $this->semester->id, 'hari' => 1, 'mulai' => '07:00:00', 'selesai' => '08:20:00', 'keterangan' => 'Mengajar di SMPN 2']);

        $res = $this->simpan($this->mtkA, 1, 2)->assertCreated();
        $this->assertStringContainsString('Pak Budi ditandai tidak bisa mengajar pada Senin 07:00–08:20 (Mengajar di SMPN 2)', $res->json('warnings.0'));
        $this->simpan($this->mtkA, 1, 4)->assertCreated()->assertJsonPath('warnings', fn ($w) => ! collect($w)->contains(fn ($x) => str_contains($x, 'tidak bisa mengajar'))); // di luar jam itu

        $tanpaGuru = $this->tugas($this->b7, $this->ipa, null, 3);
        $this->simpan($tanpaGuru, 2, 1)->assertCreated()->assertJsonPath('warnings.0', fn ($w) => str_contains($w, 'belum punya guru'));
    }

    // ------------------------------------------------------------ ketersediaan guru

    public function test_ketersediaan_guru_disimpan_dihapus_dan_divalidasi(): void
    {
        config(['akademik.hari_sekolah' => 5]);
        $data = ['semester_id' => $this->semester->id, 'guru_id' => $this->budi->id, 'hari' => 3, 'mulai' => '09:00', 'selesai' => '11:00', 'keterangan' => 'SMPN 2'];

        $id = $this->postJson('/admin/susun-jadwal/ketersediaan', $data)->assertCreated()->json('item.id');
        $this->getJson("/admin/susun-jadwal/guru?semester_id={$this->semester->id}&guru_id={$this->budi->id}")->assertOk()->assertJsonPath('ketersediaan.0.mulai', '09:00')->assertJsonPath('ketersediaan.0.keterangan', 'SMPN 2');

        $this->postJson('/admin/susun-jadwal/ketersediaan', ['selesai' => '08:00'] + $data)->assertStatus(422)->assertJsonValidationErrors('selesai');
        $this->postJson('/admin/susun-jadwal/ketersediaan', ['hari' => 8] + $data)->assertStatus(422)->assertJsonValidationErrors('hari'); // bukan hari
        $this->postJson('/admin/susun-jadwal/ketersediaan', ['guru_id' => 9999] + $data)->assertStatus(422)->assertJsonValidationErrors('guru_id');

        $this->deleteJson("/admin/susun-jadwal/ketersediaan/{$id}")->assertOk();
        $this->assertSame(0, KetersediaanGuru::count());
    }

    // ------------------------------------------------------------ tampilan per rombel, per guru, kelengkapan

    public function test_data_per_rombel_dan_per_guru(): void
    {
        $this->simpan($this->mtkA, 1, 1, 2)->assertCreated();
        $this->simpan($this->mtkB, 2, 1)->assertCreated();
        $this->simpan($this->ipaA, 1, 3)->assertCreated();

        $rombel = $this->getJson("/admin/susun-jadwal/rombel?semester_id={$this->semester->id}&rombel_id={$this->a7->id}")->assertOk();
        $this->assertSame(['Matematika', 'IPA'], array_column($rombel->json('entries'), 'mapel'));
        $tugas = collect($rombel->json('tugas'))->keyBy('mapel');
        $this->assertSame([4, 2, 2], [$tugas['Matematika']['jp'], $tugas['Matematika']['terjadwal'], $tugas['Matematika']['sisa']]);
        $this->assertSame(2, $tugas['IPA']['sisa']);

        $guru = $this->getJson("/admin/susun-jadwal/guru?semester_id={$this->semester->id}&guru_id={$this->budi->id}")->assertOk();
        $this->assertSame(['VII A', 'VII B'], array_column($guru->json('entries'), 'rombel'));
        $this->assertSame([3, 8], [$guru->json('jp_terjadwal'), $guru->json('jp_ditugaskan')]);
    }

    public function test_kelengkapan_menunjukkan_sisa_jp_dan_bentrok(): void
    {
        $this->simpan($this->mtkA, 1, 1, 4 - 2)->assertCreated(); // 2 JP dari 4
        $this->simpan($this->ipaA, 1, 3, 3)->assertCreated();

        $ringkas = $this->getJson("/admin/susun-jadwal/ringkasan?semester_id={$this->semester->id}")->assertOk();
        $a = collect($ringkas->json('rombel'))->firstWhere('nama', 'VII A');
        $this->assertSame([7, 3, false], [$a['ditugaskan'], $a['terjadwal'], $a['lengkap']]);
        $this->assertEqualsCanonicalizing(['Matematika', 'IPA'], array_column($a['sisa'], 'mapel'));
        $b = collect($ringkas->json('rombel'))->firstWhere('nama', 'VII B');
        $this->assertSame([7, 1, 0], [$b['ditugaskan'], $b['belum_guru'], $b['terjadwal']], 'IPA belum punya tugas (3 JP dari kurikulum) dan dihitung belum ada guru');
        $this->assertSame([], $ringkas->json('bentrok'));

        // penugasan guru diubah setelah jadwal disusun: bentrok baru terlihat di kelengkapan
        $this->simpan($this->mtkB, 2, 1)->assertCreated();
        $this->mtkB->update(['guru_id' => $this->budi->id]);
        JadwalDraf::where('tugas_mengajar_id', $this->mtkB->id)->update(['hari' => 1, 'jam_ke_mulai' => 2, 'jam_ke_selesai' => 2, 'jam_mulai' => '07:40:00', 'jam_selesai' => '08:20:00']);
        $bentrok = CekBentrokJadwal::semuaBentrokDraf($this->semester);
        $this->assertCount(1, $bentrok);
        $this->assertStringContainsString('Pak Budi mengajar di VII A dan VII B', $bentrok[0]);
    }

    public function test_lengkap_bila_semua_jp_terpenuhi(): void
    {
        $this->simpan($this->mtkA, 1, 1, 3)->assertCreated();
        $this->simpan($this->mtkA, 2, 1)->assertCreated();
        $this->simpan($this->ipaA, 3, 1, 3)->assertCreated();

        $a = collect($this->getJson("/admin/susun-jadwal/ringkasan?semester_id={$this->semester->id}")->json('rombel'))->firstWhere('nama', 'VII A');
        $this->assertTrue($a['lengkap']);
        $this->assertSame([], $a['sisa']);
    }

    public function test_beban_guru_memuat_jp_terjadwal(): void
    {
        $this->simpan($this->mtkA, 1, 1, 2)->assertCreated();
        $this->simpan($this->mtkB, 2, 1)->assertCreated();

        $beban = collect(TugasMengajarService::beban($this->semester))->keyBy('guru_id');
        $this->assertSame([8, 3], [$beban[$this->budi->id]['jp'], $beban[$this->budi->id]['terjadwal']]);
        $this->assertSame(0, $beban[$this->sari->id]['terjadwal']);
    }

    public function test_menghapus_blok_dan_menghapus_rombel_membersihkan_draf(): void
    {
        $id = $this->simpan($this->mtkA, 1, 1)->json('id');
        $this->deleteJson("/admin/susun-jadwal/{$id}")->assertOk();
        $this->assertSame(0, JadwalDraf::count());

        $this->simpan($this->mtkB, 2, 1)->assertCreated();
        $this->deleteJson("/admin/kelas/{$this->b7->id}")->assertOk();
        $this->assertSame(0, JadwalDraf::count());
    }

    public function test_halaman_menampilkan_grid_dan_hanya_untuk_admin(): void
    {
        $this->get('/admin/susun-jadwal')->assertOk()->assertSee('Per rombel')->assertSee('Per guru')->assertSee('Kelengkapan')->assertSee('Senin')->assertSee('Jumat');

        foreach (['guru', 'siswa'] as $peran) {
            $this->actingAs(User::factory()->create(['role' => $peran]))->get('/admin/susun-jadwal')->assertRedirect();
            $this->postJson('/admin/susun-jadwal', [])->assertForbidden();
        }
    }

    public function test_tanpa_template_halaman_mengarahkan_ke_jam_pelajaran(): void
    {
        \App\JamPelajaranSlot::query()->delete();
        \App\JamPelajaranTemplate::query()->delete();

        $this->get('/admin/susun-jadwal')->assertOk()->assertSee('Belum ada jam pelajaran')->assertSee('Jam Pelajaran');
    }

    // ------------------------------------------------------------ penjagaan

    public function test_semester_ditutup_dan_mode_baca_saja_menolak_perubahan(): void
    {
        $id = $this->simpan($this->mtkA, 1, 1)->json('id');

        \App\TahunAjaran::whereKey($this->semester->tahun_ajaran_id)->update(['status' => 'ditutup']);
        $this->simpan($this->ipaA, 2, 1)->assertStatus(409);
        $this->putJson("/admin/susun-jadwal/{$id}", $this->blok($this->mtkA, 1, 2))->assertStatus(409);
        $this->deleteJson("/admin/susun-jadwal/{$id}")->assertStatus(409);
        $this->postJson('/admin/susun-jadwal/ketersediaan', ['semester_id' => $this->semester->id, 'guru_id' => $this->budi->id, 'hari' => 1, 'mulai' => '07:00', 'selesai' => '08:00'])->assertStatus(409);
        $this->assertSame(1, JadwalDraf::count());

        \App\TahunAjaran::whereKey($this->semester->tahun_ajaran_id)->update(['status' => 'aktif']);
        $this->sekolah->update(['tanpa_batas' => false]);
        AksesSekolah::lupakan();
        $this->simpan($this->ipaA, 2, 1)->assertStatus(403)->assertJsonPath('baca_saja', true);
    }

    public function test_data_sekolah_lain_terpisah(): void
    {
        $lain = Sekolah::create(['nama' => 'Sekolah Lain', 'subdomain' => 'lain', 'jenjang' => 'SMP', 'status' => 'aktif', 'tanpa_batas' => true]);
        [$tugasLain, $rombelLain, $guruLain] = SekolahAktif::jalankan($lain, function () {
            $semester = Akademik::semesterAktif();
            $rombel = Kelas::create(['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $semester->tahun_ajaran_id]);
            $guru = Guru::create(['nip_guru' => 'lain', 'nama_guru' => 'Guru Sekolah Lain', 'jenis_kelamin' => 'Laki-Laki', 'no_hp' => '1', 'tanggal_lahir' => '1980-01-01', 'user_id' => User::factory()->create(['role' => 'guru'])->id]);
            $tugas = TugasMengajar::create(['semester_id' => $semester->id, 'rombel_id' => $rombel->id, 'mapel_id' => 1, 'guru_id' => $guru->id, 'jp_per_minggu' => 4]);

            return [$tugas, $rombel, $guru];
        });

        $this->postJson('/admin/susun-jadwal', $this->blok($this->mtkA, 1, 1, null, ['tugas_id' => $tugasLain->id]))->assertStatus(422)->assertJsonValidationErrors('tugas_id');
        $this->postJson('/admin/susun-jadwal', $this->blok($this->mtkA, 1, 1, null, ['rombel_id' => $rombelLain->id]))->assertStatus(422)->assertJsonValidationErrors('rombel_id');
        $this->getJson("/admin/susun-jadwal/guru?semester_id={$this->semester->id}&guru_id={$guruLain->id}")->assertStatus(422);
        $this->assertSame(0, JadwalDraf::count());
        $this->get('/admin/susun-jadwal')->assertOk()->assertDontSee('Guru Sekolah Lain');
    }
}
