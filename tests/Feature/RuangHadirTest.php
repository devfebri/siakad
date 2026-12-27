<?php

namespace Tests\Feature;

use App\Absensi;
use App\Kelas;
use App\Langganan;
use App\OrangTua;
use App\Paket;
use App\PengaturanWa;
use App\Sekolah;
use App\Siswa;
use App\Support\AksesSekolah;
use App\Support\AplikasiSekolah;
use App\Support\RuangHadir;
use App\User;
use App\Wa\Driver\FakeSender;
use App\WaLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Persiapan SIAKAD untuk aplikasi presensi Ruang Hadir. */
class RuangHadirTest extends TestCase
{
    use RefreshDatabase;

    private const HADIR = 'https://hadir.ruangsekolah.test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'sekolah.domain_utama' => 'ruangsekolah.test',
            'sekolah.ruang_hadir_url' => self::HADIR,
            'sekolah.aplikasi_terhubung' => [self::HADIR],
            'session.cookie' => 'ruangsekolah_session',
        ]);
    }

    private function akun(string $peran = 'admin'): User
    {
        return User::factory()->create(['role' => $peran, 'username' => 'uji_'.$peran, 'password' => bcrypt('rahasia123')]);
    }

    private function masuk(string $alamat = '/login', array $tambahan = []): TestResponse
    {
        return $this->post($alamat, ['username' => 'uji_admin', 'password' => 'rahasia123'] + $tambahan);
    }

    private function domainKustom(): void
    {
        $this->sekolah->forceFill(['domain_kustom' => 'sman1contoh.sch.id'])->save();
        $this->sekolah->forceFill(['domain_terverifikasi_pada' => now()])->save();
    }

    // ------------------------------------------------------------ 1. cookie session

    public function test_domain_cookie_mengikuti_alamat_yang_diakses(): void
    {
        $this->domainKustom();

        // Bergantian dalam satu aplikasi: domain dari request sebelumnya tidak boleh terbawa.
        foreach ([
            'http://uji.ruangsekolah.test/login' => '.ruangsekolah.test',
            'http://sman1contoh.sch.id/login' => null,
            'http://UJI.RuangSekolah.test/login' => '.ruangsekolah.test',
            'http://localhost/login' => null,
            'http://127.0.0.1/login' => null,
            'http://evilruangsekolah.test/login' => null,
        ] as $alamat => $domain) {
            $res = $this->get($alamat)->assertOk();
            foreach (['ruangsekolah_session', 'XSRF-TOKEN'] as $nama) {
                $cookie = $res->getCookie($nama, decrypt: false);
                $this->assertNotNull($cookie, "$nama pada $alamat");
                $this->assertSame($domain, $cookie->getDomain(), "$nama pada $alamat");
            }
        }
    }

    public function test_cookie_ingat_saya_memakai_domain_yang_sama(): void
    {
        $this->akun();
        $res = $this->masuk('http://uji.ruangsekolah.test/login', ['remember' => 1]);

        $ingat = collect($res->headers->getCookies())->first(fn ($c) => str_starts_with($c->getName(), 'remember_web_'));
        $this->assertSame('.ruangsekolah.test', $ingat?->getDomain());
    }

    public function test_domain_utama_kosong_atau_tanpa_titik_tidak_memakai_domain_cookie(): void
    {
        config(['sekolah.domain_utama' => null]);
        $this->assertNull(\App\Http\Middleware\DomainCookieSesi::untukHost('uji.ruangsekolah.test'));

        config(['sekolah.domain_utama' => 'localhost']);
        $this->assertNull(\App\Http\Middleware\DomainCookieSesi::untukHost('uji.localhost'));
    }

    public function test_isi_sesi_setelah_login_hanya_skalar_dan_array(): void
    {
        $this->assertSame('json', config('session.serialization'));
        $this->akun();
        $this->get('/login?redirect='.urlencode(self::HADIR.'/uji'));
        $this->masuk();

        $isi = session()->all();
        array_walk_recursive($isi, fn ($nilai) => $this->assertFalse(is_object($nilai)));
    }

    // ------------------------------------------------------------ 2. login dan logout

    public function test_login_dengan_redirect_sah_menuju_ruang_hadir(): void
    {
        $this->akun();
        $tujuan = self::HADIR.'/uji/pindai?kelas=1';

        $this->get('/login?redirect='.urlencode($tujuan))->assertOk();
        $this->masuk()->assertRedirect($tujuan);
        $this->assertNull(session('tujuan_aplikasi'));
    }

    public function test_redirect_tidak_sah_diabaikan(): void
    {
        $admin = $this->akun();
        $jahat = [
            'https://jahat.test', 'https://hadir.ruangsekolah.test.jahat.test/x', 'https://jahat.test/'.self::HADIR,
            '//hadir.ruangsekolah.test', '/admin/dashboard', 'javascript:alert(1)', 'data:text/html,x',
            'https://hadir.ruangsekolah.test@jahat.test', 'https://jahat.test@hadir.ruangsekolah.test', 'https://jahat.test\\@hadir.ruangsekolah.test',
            'http://hadir.ruangsekolah.test', 'https://hadir.ruangsekolah.test:8443', 'https://uji.ruangsekolah.test', " https://jahat.test\n",
        ];

        foreach ($jahat as $url) {
            $this->assertNull(RuangHadir::tujuanSah($url), $url);
        }
        $this->assertNull(RuangHadir::tujuanSah(['a']));
        $this->assertNotNull(RuangHadir::tujuanSah('https://HADIR.ruangsekolah.test:443/uji'));

        $this->get('/login?redirect='.urlencode('https://jahat.test'))->assertOk();
        $this->masuk()->assertRedirect($admin->fresh()->dashboardUrl());
    }

    public function test_login_biasa_membuang_tujuan_yang_tertinggal(): void
    {
        $admin = $this->akun();
        $this->get('/login?redirect='.urlencode(self::HADIR.'/uji'));
        $this->get('/login');

        $this->masuk()->assertRedirect($admin->fresh()->dashboardUrl());
    }

    public function test_pengguna_yang_sudah_masuk_langsung_diteruskan(): void
    {
        $admin = $this->akun();
        $this->actingAs($admin);

        $this->get('/login?redirect='.urlencode(self::HADIR.'/uji'))->assertRedirect(self::HADIR.'/uji');
        $this->get('/login?redirect='.urlencode('https://jahat.test'))->assertRedirect($admin->dashboardUrl());
    }

    public function test_permintaan_sso_elearning_tetap_didahulukan(): void
    {
        $this->akun();
        $sso = 'http://localhost/oauth/authorize?client_id=abc';

        $this->withSession(['url.intended' => $sso, 'tujuan_aplikasi' => self::HADIR.'/uji'])->masuk()->assertRedirect($sso);
        $this->assertNull(session('tujuan_aplikasi'));
    }

    public function test_logout_hanya_mengikuti_redirect_yang_sah(): void
    {
        $admin = $this->akun();

        $this->actingAs($admin)->post('/logout', ['redirect' => self::HADIR.'/uji'])->assertRedirect(self::HADIR.'/uji');
        $this->assertGuest();

        $res = $this->actingAs($admin)->post('/logout', ['redirect' => 'https://jahat.test']);
        $this->assertStringNotContainsString('jahat.test', $res->headers->get('Location'));
        $this->assertGuest();
    }

    public function test_sekolah_domain_kustom_bisa_masuk_lewat_subdomain_untuk_ruang_hadir(): void
    {
        $this->domainKustom();
        $this->akun();
        $tujuan = self::HADIR.'/uji';

        $res = $this->get('http://uji.ruangsekolah.test/login?redirect='.urlencode($tujuan))->assertOk(); // tidak dialihkan ke domain kustom
        $this->assertSame('.ruangsekolah.test', $res->getCookie('ruangsekolah_session', decrypt: false)->getDomain());
        $this->masuk('http://uji.ruangsekolah.test/login')->assertRedirect($tujuan);

        // Tombol di domain kustom tetap mengarah ke hadir.{domain utama}.
        $this->assertSame($tujuan, RuangHadir::url());
    }

    public function test_domain_kustom_terdaftar_cukup_sekali_login(): void
    {
        config(['sekolah.ruang_hadir_domain_kustom' => ['sman1contoh.sch.id']]);
        $this->domainKustom();
        $this->akun();
        $tujuan = 'https://hadir.sman1contoh.sch.id/uji';

        $res = $this->get('http://sman1contoh.sch.id/login?redirect='.urlencode($tujuan))->assertOk();
        $this->assertSame('.sman1contoh.sch.id', $res->getCookie('ruangsekolah_session_bersama', decrypt: false)->getDomain());
        $this->masuk('http://sman1contoh.sch.id/login')->assertRedirect($tujuan);
        $this->assertSame($tujuan, RuangHadir::url());
        $this->assertNull(RuangHadir::tujuanSah('https://hadir.domainlain.sch.id/uji'));

        // Dibuka lewat subdomain platform: tetap seperti semula.
        $res = $this->get('http://uji.ruangsekolah.test/login');
        $this->assertSame('.ruangsekolah.test', $res->getCookie('ruangsekolah_session', decrypt: false)->getDomain());
        $this->assertSame(self::HADIR.'/uji', RuangHadir::url());
    }

    public function test_nama_subdomain_domain_kustom_mengikuti_ruang_hadir_url(): void
    {
        config(['sekolah.ruang_hadir_url' => 'https://presensi.ruangsekolah.test', 'sekolah.ruang_hadir_domain_kustom' => ['sman1contoh.sch.id']]);
        $this->domainKustom();

        $this->assertNotNull(RuangHadir::tujuanSah('https://presensi.sman1contoh.sch.id/uji'));
        $this->assertNull(RuangHadir::tujuanSah('https://hadir.sman1contoh.sch.id/uji'));
        $this->get('http://sman1contoh.sch.id/login')->assertOk();
        $this->assertSame('https://presensi.sman1contoh.sch.id/uji', RuangHadir::url());
    }

    public function test_subdomain_hadir_tidak_bisa_dipakai_sekolah(): void
    {
        $this->assertContains('hadir', Sekolah::SUBDOMAIN_DICADANGKAN);
    }

    // ------------------------------------------------------------ 3. sumber absensi

    /** @return array{0: Kelas, 1: Siswa} */
    private function kelasDanSiswa(): array
    {
        $kelas = Kelas::create(['nama_kelas' => 'VII A', 'tingkat' => 7]);
        $siswa = Siswa::create(['user_id' => User::factory()->create(['role' => 'siswa'])->id, 'nisn' => '0012345678', 'nama_siswa' => 'Andi', 'agama' => 'Islam', 'jenis_kelamin' => 'Laki-Laki', 'tanggal_lahir' => '2010-01-01', 'kelas_id' => $kelas->id]);

        return [$kelas, $siswa];
    }

    /** Meniru Ruang Hadir: menulis lewat query builder, tanpa observer SIAKAD. */
    private function dariRuangHadir(Kelas $kelas, Siswa $siswa, string $status, ?string $keterangan = null, ?string $tanggal = null): int
    {
        return DB::table('absensi')->insertGetId([
            'sekolah_id' => $this->sekolah->id, 'siswa_id' => $siswa->id, 'kelas_id' => $kelas->id, 'tanggal' => $tanggal ?? today()->toDateString(),
            'status' => $status, 'keterangan' => $keterangan, 'sumber' => 'ruang_hadir', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function simpanManual(Kelas $kelas, Siswa $siswa, string $status, ?string $keterangan = null): void
    {
        $this->postJson('/admin/absensi', ['kelas_id' => $kelas->id, 'tanggal' => today()->toDateString(), 'items' => [['siswa_id' => $siswa->id, 'status' => $status, 'keterangan' => $keterangan]]])->assertOk();
    }

    public function test_input_manual_bawaan_bersumber_manual(): void
    {
        [$kelas, $siswa] = $this->kelasDanSiswa();
        $this->actingAs($this->akun());
        $this->simpanManual($kelas, $siswa, 'hadir');

        $this->assertDatabaseHas('absensi', ['siswa_id' => $siswa->id, 'sumber' => 'manual']);
    }

    public function test_menyimpan_tanpa_koreksi_membiarkan_baris_ruang_hadir(): void
    {
        [$kelas, $siswa] = $this->kelasDanSiswa();
        $this->dariRuangHadir($kelas, $siswa, 'hadir', 'Masuk 06.55');
        $this->actingAs($this->akun());

        $this->simpanManual($kelas, $siswa, 'hadir'); // formulir mengirim keterangan kosong untuk "hadir"

        $this->assertDatabaseHas('absensi', ['siswa_id' => $siswa->id, 'sumber' => 'ruang_hadir', 'keterangan' => 'Masuk 06.55']);
    }

    public function test_koreksi_manual_mengubah_sumber_dan_tidak_kembali_lagi(): void
    {
        [$kelas, $siswa] = $this->kelasDanSiswa();
        $this->dariRuangHadir($kelas, $siswa, 'alpa');
        $this->actingAs($this->akun());

        $this->simpanManual($kelas, $siswa, 'izin', 'Ada surat');
        $this->assertDatabaseHas('absensi', ['siswa_id' => $siswa->id, 'status' => 'izin', 'sumber' => 'manual']);

        $this->simpanManual($kelas, $siswa, 'izin', 'Ada surat'); // disimpan ulang tetap manual
        $this->assertDatabaseHas('absensi', ['siswa_id' => $siswa->id, 'sumber' => 'manual']);
        $this->assertDatabaseCount('absensi', 1);
    }

    public function test_sumber_tampil_di_daftar_dan_rekap(): void
    {
        [$kelas, $siswa] = $this->kelasDanSiswa();
        $this->dariRuangHadir($kelas, $siswa, 'hadir');
        $this->actingAs($this->akun());

        $this->getJson("/admin/absensi/siswa?kelas_id={$kelas->id}&tanggal=".today()->toDateString())->assertOk()->assertJsonPath('siswa.0.sumber', 'ruang_hadir');
        $this->getJson("/admin/absensi/rekap?kelas_id={$kelas->id}&bulan=".today()->format('Y-m'))->assertOk()->assertJsonPath('baris.0.ruang_hadir', 1)->assertJsonPath('baris.0.hadir', 1);
        $this->get('/admin/absensi')->assertOk()->assertSee('Ruang Hadir');
    }

    // ------------------------------------------------------------ 4. menu

    private function labelMenu(string $panel = 'admin'): array
    {
        AksesSekolah::lupakan();

        return array_column(AksesSekolah::saringMenu(config("admin-menu.$panel")), 'label');
    }

    public function test_menu_ruang_hadir_mengikuti_env_dan_modul(): void
    {
        foreach (['admin', 'guru', 'kepsek', 'siswa'] as $panel) {
            $this->assertContains('Ruang Hadir', $this->labelMenu($panel), $panel);
        }
        foreach (['ortu', 'bendahara'] as $panel) {
            $this->assertNotContains('Ruang Hadir', $this->labelMenu($panel), $panel);
        }
        $this->assertContains('Rekap & Koreksi Absensi', $this->labelMenu('guru'));
        $this->assertContains('Ruang Hadir', array_column(AplikasiSekolah::daftar(), 'nama'));

        config(['sekolah.ruang_hadir_url' => '']);
        $this->assertNull(RuangHadir::url());
        $this->assertNotContains('Ruang Hadir', $this->labelMenu());
        $this->assertNotContains('Ruang Hadir', array_column(AplikasiSekolah::daftar(), 'nama'));
    }

    public function test_tanpa_modul_absensi_menu_dan_alamat_ruang_hadir_tidak_tersedia(): void
    {
        $paket = Paket::where('kode', 'basic')->firstOrFail();
        $paket->modul()->sync(\App\Modul::whereIn('kode', ['konten_web'])->pluck('id'));
        $this->sekolah->update(['tanpa_batas' => false]);
        Langganan::create(['sekolah_id' => $this->sekolah->id, 'paket_id' => $paket->id, 'durasi_bulan' => 1, 'mulai' => today()->subDay(), 'berakhir' => today()->addMonth(), 'status' => 'aktif']);

        $this->assertNotContains('Ruang Hadir', $this->labelMenu());
        $this->assertNotContains('Ruang Hadir', array_column(AplikasiSekolah::daftar(), 'nama'));
        $this->actingAs($this->akun())->get('/ruang-hadir')->assertNotFound();
    }

    public function test_alamat_ruang_hadir_meneruskan_peran_yang_berhak(): void
    {
        $this->assertSame(self::HADIR.'/uji/pindai/qr', RuangHadir::url('/pindai/qr'));

        $this->actingAs($this->akun())->get('/ruang-hadir')->assertRedirect(self::HADIR.'/uji');
        $this->actingAs($this->akun('bendahara'))->get('/ruang-hadir')->assertNotFound();
    }

    // ------------------------------------------------------------ 5. notifikasi WhatsApp

    private function nyalakanWa(Siswa $siswa): void
    {
        FakeSender::reset();
        RateLimiter::clear('wa:'.$this->sekolah->id);
        $ortu = OrangTua::create(['user_id' => User::factory()->create(['role' => 'orang_tua'])->id, 'nama' => 'Bapak Andi', 'no_hp' => '081234567890']);
        $ortu->hubungkan($siswa, 'ayah');
        PengaturanWa::milikSekolahAktif()->forceFill(['aktif' => true, 'driver' => 'fake'])->save();
    }

    public function test_command_mengabari_alpa_ruang_hadir_satu_kali(): void
    {
        [$kelas, $siswa] = $this->kelasDanSiswa();
        $this->nyalakanWa($siswa);
        $id = $this->dariRuangHadir($kelas, $siswa, 'alpa');
        $this->assertSame(0, WaLog::count(), 'observer tidak terpicu oleh query builder');

        $this->artisan('absensi:kabari-ruang-hadir')->assertSuccessful();
        $this->artisan('absensi:kabari-ruang-hadir')->assertSuccessful();
        $this->assertSame(1, WaLog::count());
        $this->assertNotNull(Absensi::find($id)->notifikasi_wa_at);

        // Penanda hilang pun tidak mengirim ulang (referensi unik di wa_log).
        DB::table('absensi')->where('id', $id)->update(['notifikasi_wa_at' => null]);
        $this->artisan('absensi:kabari-ruang-hadir')->assertSuccessful();
        $this->assertSame(1, WaLog::count());
    }

    public function test_command_melewati_baris_manual_hadir_dan_data_lama(): void
    {
        [$kelas, $siswa] = $this->kelasDanSiswa();
        $this->nyalakanWa($siswa);
        $hadir = $this->dariRuangHadir($kelas, $siswa, 'hadir');
        $this->dariRuangHadir($kelas, $siswa, 'alpa', null, today()->subDays(10)->toDateString());

        $this->artisan('absensi:kabari-ruang-hadir')->assertSuccessful();
        $this->assertSame(0, WaLog::count());

        // Baris "hadir" tidak ditandai, jadi masih dikabarkan bila Ruang Hadir mengubahnya menjadi alpa.
        DB::table('absensi')->where('id', $hadir)->update(['status' => 'alpa']);
        $this->artisan('absensi:kabari-ruang-hadir')->assertSuccessful();
        $this->assertSame(1, WaLog::count());
    }

    public function test_koreksi_manual_sebelum_command_tetap_mengabari_dan_tidak_dobel(): void
    {
        [$kelas, $siswa] = $this->kelasDanSiswa();
        $this->nyalakanWa($siswa);
        $this->dariRuangHadir($kelas, $siswa, 'alpa');
        $this->actingAs($this->akun());

        $this->simpanManual($kelas, $siswa, 'alpa', 'Tanpa kabar'); // status sama, sumber menjadi manual
        $this->artisan('absensi:kabari-ruang-hadir')->assertSuccessful();

        $this->assertSame(1, WaLog::count());
    }
}
