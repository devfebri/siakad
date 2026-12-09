<?php

namespace Tests\Feature;

use App\Berita;
use App\BeritaMedia;
use App\Kategori;
use App\Sekolah;
use App\Support\Tingkat;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Berita dengan banyak foto dan video (unggahan atau tautan YouTube/Vimeo), serta jenjang pesantren. */
class BeritaMediaTest extends TestCase
{
    use RefreshDatabase;

    private string $publicDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->publicDir = sys_get_temp_dir().'/berita-media-'.uniqid();
        File::makeDirectory($this->publicDir, 0777, true);
        $this->app->usePublicPath($this->publicDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicDir);
        parent::tearDown();
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'berita_judul' => 'Kunjungan Industri',
            'kategori_id' => Kategori::firstOrCreate(['kategori_nama' => 'Kegiatan'])->id,
            'berita_isi' => '<p>Seru sekali.</p>',
        ];
    }

    public function test_berita_menyimpan_banyak_foto_dan_video(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post('/admin/berita', $this->payload([
            'foto' => [UploadedFile::fake()->image('a.jpg')->size(100), UploadedFile::fake()->image('b.png')->size(100), UploadedFile::fake()->image('c.webp')->size(100)],
            'video_file' => [UploadedFile::fake()->create('klip.mp4', 500, 'video/mp4')],
            'video_url' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://youtu.be/dQw4w9WgXcQ', '', 'https://vimeo.com/123456789'],
        ]), ['Accept' => 'application/json'])->assertCreated();

        $berita = Berita::with('media')->firstOrFail();
        $this->assertSame(3, $berita->media->where('jenis', 'foto')->count());
        $this->assertSame(4, $berita->media->where('jenis', 'video')->count(), 'satu unggahan + tiga tautan berbeda (yang kosong dilewati)');
        foreach ($berita->media->whereNotNull('file') as $m) {
            $this->assertFileExists($this->publicDir.'/storage/berita/media/'.$m->file);
        }
        $this->assertSame(range(1, 7), $berita->media->pluck('urutan')->all());

        // halaman publik: galeri, pemutar YouTube/Vimeo, dan pemutar video unggahan
        $this->app['auth']->forgetGuards();
        $this->get('/berita/'.$berita->berita_slug)->assertOk()
            ->assertSee('Galeri Foto')->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)->assertSee('player.vimeo.com/video/123456789', false)
            ->assertSee('<video controls', false)->assertSee(asset('storage/berita/media/'.$berita->media->firstWhere('jenis', 'foto')->file), false);
    }

    public function test_ubah_berita_menghapus_media_terpilih_dan_hanya_milik_berita_itu(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/admin/berita', $this->payload(['foto' => [UploadedFile::fake()->image('a.jpg')->size(50), UploadedFile::fake()->image('b.jpg')->size(50)]]), ['Accept' => 'application/json'])->assertCreated();
        $this->post('/admin/berita', $this->payload(['berita_judul' => 'Berita Lain', 'foto' => [UploadedFile::fake()->image('z.jpg')->size(50)]]), ['Accept' => 'application/json'])->assertCreated();

        $a = Berita::where('berita_judul', 'Kunjungan Industri')->firstOrFail();
        $lain = Berita::where('berita_judul', 'Berita Lain')->firstOrFail()->media()->firstOrFail();
        [$hapus, $tetap] = $a->media->all();

        $this->put('/admin/berita/'.$a->id, $this->payload(['hapus_media' => [$hapus->id, $lain->id], 'foto' => [UploadedFile::fake()->image('c.jpg')->size(50)]]), ['Accept' => 'application/json'])->assertOk();

        $this->assertFileDoesNotExist($this->publicDir.'/storage/berita/media/'.$hapus->file);
        $this->assertFileExists($this->publicDir.'/storage/berita/media/'.$tetap->file);
        $this->assertFileExists($this->publicDir.'/storage/berita/media/'.$lain->file, 'media berita lain tidak boleh ikut terhapus');
        $this->assertSame(2, $a->media()->count());

        $this->delete('/admin/berita/'.$a->id, [], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame(0, BeritaMedia::where('berita_id', $a->id)->count());
        $this->assertFileDoesNotExist($this->publicDir.'/storage/berita/media/'.$tetap->file);
    }

    public function test_validasi_media_berita(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/admin/berita', $this->payload(['video_url' => ['https://contoh.com/video.mp4']]))->assertStatus(422)->assertJsonValidationErrors('video_url.0');
        $this->postJson('/admin/berita', $this->payload(['video_url' => ['javascript:alert(1)']]))->assertStatus(422)->assertJsonValidationErrors('video_url.0');
        $this->post('/admin/berita', $this->payload(['foto' => [UploadedFile::fake()->create('x.php', 5, 'text/x-php')]]), ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('foto.0');
        $this->post('/admin/berita', $this->payload(['foto' => [UploadedFile::fake()->image('besar.jpg')->size(5000)]]), ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('foto.0');
        $this->post('/admin/berita', $this->payload(['video_file' => [UploadedFile::fake()->create('v.exe', 10, 'application/octet-stream')]]), ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('video_file.0');
        $this->assertSame(0, Berita::count());
    }

    public function test_tautan_video_dikenali_dan_yang_asing_ditolak(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', BeritaMedia::embedDari('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10s'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', BeritaMedia::embedDari('https://youtu.be/dQw4w9WgXcQ?si=x'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', BeritaMedia::embedDari('https://www.youtube.com/shorts/dQw4w9WgXcQ'));
        $this->assertSame('https://player.vimeo.com/video/123456789', BeritaMedia::embedDari('https://vimeo.com/123456789'));
        foreach (['https://evil.com/watch?v=dQw4w9WgXcQ', 'https://youtube.com.evil.com/watch?v=dQw4w9WgXcQ', 'javascript:alert(1)', 'youtube.com/watch?v=dQw4w9WgXcQ'] as $salah) {
            $this->assertNull(BeritaMedia::embedDari($salah), $salah);
        }
    }

    public function test_guru_tidak_bisa_menghapus_media_berita_orang_lain(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/admin/berita', $this->payload(['foto' => [UploadedFile::fake()->image('a.jpg')->size(50)]]), ['Accept' => 'application/json'])->assertCreated();
        $berita = Berita::firstOrFail();

        $this->actingAs(User::factory()->create(['role' => 'guru']))->put('/guru/berita/'.$berita->id, $this->payload(['hapus_media' => [$berita->media()->first()->id]]), ['Accept' => 'application/json'])->assertForbidden();
        $this->assertSame(1, $berita->media()->count());
    }

    public function test_form_berita_menampilkan_pengunggah_foto_dan_video(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get('/admin/berita/create')->assertOk()->assertSee('Galeri Foto')->assertSee('name="foto[]"', false)->assertSee('name="video_url[]"', false)->assertSee('name="video_file[]"', false);
    }

    // ------------------------------------------------------------ jenjang pesantren

    public function test_jenjang_pesantren_tersedia_dan_menentukan_tingkat_akhir(): void
    {
        foreach (['Pesantren', 'Ula', 'Wustha', 'Ulya'] as $j) {
            $this->assertContains($j, Sekolah::JENJANG);
        }
        $this->assertSame(6, Tingkat::akhir(new Sekolah(['jenjang' => 'Ula'])));
        $this->assertSame(9, Tingkat::akhir(new Sekolah(['jenjang' => 'Wustha'])));
        $this->assertSame(12, Tingkat::akhir(new Sekolah(['jenjang' => 'Ulya'])));
        $this->assertSame(12, Tingkat::akhir(new Sekolah(['jenjang' => 'Pesantren'])));
    }

    public function test_ppdb_dibuka_menurut_jam_wib_bukan_utc(): void
    {
        config(['school.ppdb_aktif' => true, 'school.ppdb_buka' => '2026-12-09 07:06', 'school.ppdb_tutup' => '2026-12-31 07:06']);

        // 08:00 WIB = 01:00 UTC: sudah lewat jam buka 07:06 WIB
        $this->assertSame('buka', \App\Support\Ppdb::status(\Illuminate\Support\Carbon::parse('2026-12-09 01:00', 'UTC'))['state']);
        // 06:00 WIB = 23:00 UTC hari sebelumnya: belum buka
        $this->assertSame('belum', \App\Support\Ppdb::status(\Illuminate\Support\Carbon::parse('2026-12-08 23:00', 'UTC'))['state']);
        // setelah 07:06 WIB hari penutupan
        $this->assertSame('tutup', \App\Support\Ppdb::status(\Illuminate\Support\Carbon::parse('2026-12-31 01:00', 'UTC'))['state']);
    }
}
