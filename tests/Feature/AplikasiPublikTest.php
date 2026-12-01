<?php

namespace Tests\Feature;

use App\Setting;
use App\Support\AplikasiSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AplikasiPublikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_halaman_aplikasi_menampilkan_bawaan_dan_tambahan(): void
    {
        Setting::put(['aplikasi' => "E-Rapor | https://erapor.contoh.sch.id | Rapor digital | journal-check\nCBT | https://cbt.contoh.sch.id"]);

        $this->get('/aplikasi')->assertOk()
            ->assertSee('Portal SIAKAD')
            ->assertSee('E-Rapor')
            ->assertSee('https://cbt.contoh.sch.id', false)
            ->assertSee('bi-journal-check', false);
    }

    public function test_baris_tidak_sah_dilewati_dan_ikon_dibersihkan(): void
    {
        $hasil = AplikasiSekolah::urai("Jahat | javascript:alert(1)\nTanpa tautan\n | https://tanpa-nama.id\n\r\nBaik | https://baik.id |  | \"><script>");

        $this->assertCount(1, $hasil);
        $this->assertSame('Baik', $hasil[0]['nama']);
        $this->assertSame(AplikasiSekolah::IKON_BAWAAN, $hasil[0]['ikon']);
    }
}
