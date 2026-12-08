<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Data bawaan platform: modul, paket & harga, peran, FAQ/balasan cepat chatbot. */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('modul')->insert(array (
  0 => 
  array (
    'id' => 1,
    'kode' => 'absensi',
    'nama' => 'Absensi',
    'deskripsi' => 'Absensi harian dan rekap kehadiran',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  1 => 
  array (
    'id' => 2,
    'kode' => 'nilai_rapor',
    'nama' => 'Nilai & Rapor',
    'deskripsi' => 'Penilaian, bobot, dan rapor cetak',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  2 => 
  array (
    'id' => 3,
    'kode' => 'konten_web',
    'nama' => 'Konten Website',
    'deskripsi' => 'Berita, galeri, pengumuman, agenda, dan program unggulan',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  3 => 
  array (
    'id' => 4,
    'kode' => 'ppdb',
    'nama' => 'PPDB Online',
    'deskripsi' => 'Pendaftaran peserta didik baru dan verifikasi',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  4 => 
  array (
    'id' => 5,
    'kode' => 'konsultasi_online',
    'nama' => 'Konsultasi Online',
    'deskripsi' => 'Live chat, chatbot FAQ, dan riwayat konsultasi',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  5 => 
  array (
    'id' => 6,
    'kode' => 'unduhan',
    'nama' => 'Unduhan',
    'deskripsi' => 'Berkas yang dapat diunduh pengunjung',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  6 => 
  array (
    'id' => 7,
    'kode' => 'portal_orang_tua',
    'nama' => 'Portal Orang Tua',
    'deskripsi' => 'Orang tua memantau kehadiran dan nilai anak',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  7 => 
  array (
    'id' => 8,
    'kode' => 'integrasi_elearning',
    'nama' => 'Integrasi E-Learning',
    'deskripsi' => 'API data induk, webhook, dan login tunggal (SSO) ke aplikasi E-Learning',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  8 => 
  array (
    'id' => 9,
    'kode' => 'keuangan',
    'nama' => 'Keuangan & SPP',
    'deskripsi' => 'Tagihan SPP, pembayaran, kuitansi, dan panel bendahara',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  9 => 
  array (
    'id' => 10,
    'kode' => 'notifikasi_wa',
    'nama' => 'Notifikasi WhatsApp',
    'deskripsi' => 'Pesan WhatsApp otomatis ke orang tua: alpa, tagihan, pembayaran, dan pengumuman',
    'created_at' => $now,
    'updated_at' => $now,
  ),
));

        DB::table('paket')->insert(array (
  0 => 
  array (
    'id' => 1,
    'kode' => 'basic',
    'nama' => 'Basic',
    'deskripsi' => 'Akademik inti, absensi, nilai, dan konten website.',
    'urutan' => 1,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
  ),
  1 => 
  array (
    'id' => 2,
    'kode' => 'pro',
    'nama' => 'Pro',
    'deskripsi' => 'Basic ditambah PPDB, Konsultasi Online, dan Unduhan.',
    'urutan' => 2,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
  ),
  2 => 
  array (
    'id' => 3,
    'kode' => 'premium',
    'nama' => 'Premium',
    'deskripsi' => 'Semua modul termasuk Portal Orang Tua.',
    'urutan' => 3,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
  ),
));

        DB::table('paket_harga')->insert(array (
  0 => 
  array (
    'id' => 1,
    'paket_id' => 1,
    'durasi_bulan' => 1,
    'harga' => 70000,
    'created_at' => $now,
    'updated_at' => $now,
  ),
  1 => 
  array (
    'id' => 2,
    'paket_id' => 1,
    'durasi_bulan' => 6,
    'harga' => 150000,
    'created_at' => $now,
    'updated_at' => $now,
  ),
  2 => 
  array (
    'id' => 3,
    'paket_id' => 1,
    'durasi_bulan' => 12,
    'harga' => 700000,
    'created_at' => $now,
    'updated_at' => $now,
  ),
  3 => 
  array (
    'id' => 4,
    'paket_id' => 2,
    'durasi_bulan' => 1,
    'harga' => 150000,
    'created_at' => $now,
    'updated_at' => $now,
  ),
  4 => 
  array (
    'id' => 5,
    'paket_id' => 2,
    'durasi_bulan' => 6,
    'harga' => 700000,
    'created_at' => $now,
    'updated_at' => $now,
  ),
  5 => 
  array (
    'id' => 6,
    'paket_id' => 2,
    'durasi_bulan' => 12,
    'harga' => 1200000,
    'created_at' => $now,
    'updated_at' => $now,
  ),
  6 => 
  array (
    'id' => 7,
    'paket_id' => 3,
    'durasi_bulan' => 1,
    'harga' => 350000,
    'created_at' => $now,
    'updated_at' => $now,
  ),
  7 => 
  array (
    'id' => 8,
    'paket_id' => 3,
    'durasi_bulan' => 6,
    'harga' => 1200000,
    'created_at' => $now,
    'updated_at' => $now,
  ),
  8 => 
  array (
    'id' => 9,
    'paket_id' => 3,
    'durasi_bulan' => 12,
    'harga' => 2200000,
    'created_at' => $now,
    'updated_at' => $now,
  ),
));

        DB::table('paket_modul')->insert(array (
  0 => 
  array (
    'id' => 1,
    'paket_id' => 1,
    'modul_id' => 1,
  ),
  1 => 
  array (
    'id' => 2,
    'paket_id' => 1,
    'modul_id' => 2,
  ),
  2 => 
  array (
    'id' => 3,
    'paket_id' => 1,
    'modul_id' => 3,
  ),
  3 => 
  array (
    'id' => 4,
    'paket_id' => 2,
    'modul_id' => 1,
  ),
  4 => 
  array (
    'id' => 5,
    'paket_id' => 2,
    'modul_id' => 2,
  ),
  5 => 
  array (
    'id' => 6,
    'paket_id' => 2,
    'modul_id' => 3,
  ),
  6 => 
  array (
    'id' => 7,
    'paket_id' => 2,
    'modul_id' => 4,
  ),
  7 => 
  array (
    'id' => 8,
    'paket_id' => 2,
    'modul_id' => 5,
  ),
  8 => 
  array (
    'id' => 9,
    'paket_id' => 2,
    'modul_id' => 6,
  ),
  9 => 
  array (
    'id' => 10,
    'paket_id' => 3,
    'modul_id' => 1,
  ),
  10 => 
  array (
    'id' => 11,
    'paket_id' => 3,
    'modul_id' => 2,
  ),
  11 => 
  array (
    'id' => 12,
    'paket_id' => 3,
    'modul_id' => 3,
  ),
  12 => 
  array (
    'id' => 13,
    'paket_id' => 3,
    'modul_id' => 4,
  ),
  13 => 
  array (
    'id' => 14,
    'paket_id' => 3,
    'modul_id' => 5,
  ),
  14 => 
  array (
    'id' => 15,
    'paket_id' => 3,
    'modul_id' => 6,
  ),
  15 => 
  array (
    'id' => 16,
    'paket_id' => 3,
    'modul_id' => 7,
  ),
  16 => 
  array (
    'id' => 17,
    'paket_id' => 3,
    'modul_id' => 8,
  ),
  17 => 
  array (
    'id' => 18,
    'paket_id' => 2,
    'modul_id' => 9,
  ),
  18 => 
  array (
    'id' => 19,
    'paket_id' => 3,
    'modul_id' => 9,
  ),
  19 => 
  array (
    'id' => 20,
    'paket_id' => 2,
    'modul_id' => 10,
  ),
  20 => 
  array (
    'id' => 21,
    'paket_id' => 3,
    'modul_id' => 10,
  ),
));

        DB::table('peran')->insert(array (
  0 => 
  array (
    'id' => 1,
    'kode' => 'super_admin',
    'nama' => 'Super Admin',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  1 => 
  array (
    'id' => 2,
    'kode' => 'admin',
    'nama' => 'Admin Sekolah',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  2 => 
  array (
    'id' => 3,
    'kode' => 'kepsek',
    'nama' => 'Kepala Sekolah',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  3 => 
  array (
    'id' => 4,
    'kode' => 'guru',
    'nama' => 'Guru',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  4 => 
  array (
    'id' => 5,
    'kode' => 'wali_kelas',
    'nama' => 'Wali Kelas',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  5 => 
  array (
    'id' => 6,
    'kode' => 'bendahara',
    'nama' => 'Bendahara',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  6 => 
  array (
    'id' => 7,
    'kode' => 'siswa',
    'nama' => 'Siswa',
    'created_at' => $now,
    'updated_at' => $now,
  ),
  7 => 
  array (
    'id' => 8,
    'kode' => 'orang_tua',
    'nama' => 'Orang Tua',
    'created_at' => $now,
    'updated_at' => $now,
  ),
));

        DB::table('chat_faqs')->insert(array (
  0 => 
  array (
    'id' => 1,
    'pertanyaan' => 'Jam & alamat sekolah',
    'kata_kunci' => 'jam, buka, tutup, alamat, lokasi, dimana, di mana, kantor, layanan',
    'jawaban' => 'Berikut informasi {nama_sekolah}:
📍 Alamat: {alamat}
🕒 Jam layanan: {jam_layanan}
📞 Telepon: {telepon}',
    'urutan' => 1,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
    'sekolah_id' => NULL,
  ),
  1 => 
  array (
    'id' => 2,
    'pertanyaan' => 'Cara mendaftar PPDB',
    'kata_kunci' => 'ppdb, daftar, pendaftaran, penerimaan, siswa baru, syarat, jalur, zonasi',
    'jawaban' => 'Daftar siswa baru bisa dari HP, caranya:
1. Buka halaman PPDB lewat tautan di bawah.
2. Baca syarat dan jadwalnya.
3. Jika pendaftaran sedang dibuka, isi formulir lalu tekan "Kirim Pendaftaran".
4. Simpan nomor pendaftaran untuk mengecek hasilnya.

{ppdb_url}',
    'urutan' => 2,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
    'sekolah_id' => NULL,
  ),
  2 => 
  array (
    'id' => 3,
    'pertanyaan' => 'Surat & administrasi',
    'kata_kunci' => 'surat, legalisir, ijazah, keterangan, administrasi, mutasi, pindah, rapor, transkrip',
    'jawaban' => 'Untuk surat keterangan, legalisir ijazah, atau pindah sekolah:
1. Datang ke ruang Tata Usaha (TU) pada jam layanan.
2. Bawa berkas pendukung.
3. Sampaikan keperluan Anda kepada petugas.

🕒 Jam layanan: {jam_layanan}
Belum tahu berkas apa yang harus dibawa? Tanyakan saja lewat chat, nanti kami bantu.',
    'urutan' => 3,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
    'sekolah_id' => NULL,
  ),
  3 => 
  array (
    'id' => 4,
    'pertanyaan' => 'Jadwal kegiatan',
    'kata_kunci' => 'jadwal, kegiatan, agenda, acara, kalender, ujian, libur',
    'jawaban' => 'Jadwal kegiatan, ujian, dan libur yang terbaru bisa dilihat di halaman Agenda. Tekan tautan di bawah ini:

{agenda_url}',
    'urutan' => 4,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
    'sekolah_id' => NULL,
  ),
  4 => 
  array (
    'id' => 5,
    'pertanyaan' => 'Menghubungi petugas',
    'kata_kunci' => 'petugas, admin, bantuan, bicara, kontak, telepon, whatsapp, hubungi, email',
    'jawaban' => 'Anda bisa menghubungi kami lewat:
📞 Telepon: {telepon}
💬 WhatsApp: {whatsapp}
✉️ Email: {email}

Kontak lengkap ada di sini:
{kontak_url}

Atau tanyakan langsung lewat chat ini.',
    'urutan' => 5,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
    'sekolah_id' => NULL,
  ),
));

        DB::table('chat_quick_replies')->insert(array (
  0 => 
  array (
    'id' => 1,
    'judul' => 'Salam',
    'isi' => 'Halo, terima kasih telah menghubungi kami. Ada yang bisa kami bantu?',
    'urutan' => 1,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
    'sekolah_id' => NULL,
  ),
  1 => 
  array (
    'id' => 2,
    'judul' => 'Mohon menunggu',
    'isi' => 'Baik, mohon ditunggu sebentar, kami cek dulu informasinya.',
    'urutan' => 2,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
    'sekolah_id' => NULL,
  ),
  2 => 
  array (
    'id' => 3,
    'judul' => 'Jam layanan',
    'isi' => 'Layanan kami buka Senin–Jumat, pukul 07.30–15.30 WIB.',
    'urutan' => 3,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
    'sekolah_id' => NULL,
  ),
  3 => 
  array (
    'id' => 4,
    'judul' => 'Info PPDB',
    'isi' => 'Informasi PPDB lengkap (jadwal, jalur, dan persyaratan) ada di halaman PPDB pada menu utama website.',
    'urutan' => 4,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
    'sekolah_id' => NULL,
  ),
  4 => 
  array (
    'id' => 5,
    'judul' => 'Penutup',
    'isi' => 'Apakah masih ada yang ingin ditanyakan? Jika tidak, percakapan akan kami akhiri. Terima kasih.',
    'urutan' => 5,
    'aktif' => 1,
    'created_at' => $now,
    'updated_at' => $now,
    'sekolah_id' => NULL,
  ),
));

    }

    public function down(): void
    {
        foreach (['chat_quick_replies', 'chat_faqs', 'peran', 'paket_modul', 'paket_harga', 'paket', 'modul'] as $t) {
            DB::table($t)->delete();
        }
    }
};
