<?php

/*
| Bawaan pengaturan akademik dan penjadwalan. Admin menimpanya per sekolah di menu Pengaturan > Akademik
| (tersimpan di site_settings, diterapkan oleh App\Http\Middleware\ApplySiteSettings). Baca lewat App\Support\PengaturanAkademik.
| Angka beban mengajar hanya informasi dan tidak pernah memblokir penyimpanan; aturan resminya sering berubah.
*/
return [
    // Kosong = ikuti jenjang sekolah (lihat durasi_jenjang).
    'durasi_jp' => null,
    'durasi_jenjang' => ['SD' => 35, 'MI' => 35, 'SMP' => 40, 'MTs' => 40, 'SMA' => 45, 'SMK' => 45, 'MA' => 45, 'Ula' => 35, 'Wustha' => 40, 'Ulya' => 45, 'Pesantren' => 45],
    'durasi_bawaan' => 40,

    'hari_sekolah' => 7,        // 5 = Senin–Jumat, 6 = Senin–Sabtu, 7 = Senin–Minggu
    'jam_masuk' => '07:00',
    'tampil_beban' => true,
    'target_jp_min' => 24,
    'batas_jp_maks' => 40,
    'maks_jp_per_hari' => 3,    // satu mapel di satu rombel; hanya peringatan
    'mode_pilih_guru' => 'sesuai_mapel', // sesuai_mapel | ketat | bebas
];
