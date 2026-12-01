<?php

namespace App\Support;

use App\ChatFaq;
use App\ChatQuickReply;
use App\Sekolah;

/**
 * Data bawaan Konsultasi Online untuk sebuah sekolah: 5 FAQ chatbot dan 5 template balasan cepat.
 * Dipanggil saat sekolah baru dibuat (seeder, panel platform). Aman dipanggil berulang: tidak menimpa yang sudah ada.
 */
class ChatDefault
{
    public const FAQ = [
        ['Jam & alamat sekolah', 'jam, buka, tutup, alamat, lokasi, dimana, di mana, kantor, layanan', "Berikut informasi {nama_sekolah}:\n📍 Alamat: {alamat}\n🕒 Jam layanan: {jam_layanan}\n📞 Telepon: {telepon}"],
        ['Cara mendaftar PPDB', 'ppdb, daftar, pendaftaran, penerimaan, siswa baru, syarat, jalur, zonasi', "Daftar siswa baru bisa dari HP, caranya:\n1. Buka halaman PPDB lewat tautan di bawah.\n2. Baca syarat dan jadwalnya.\n3. Jika pendaftaran sedang dibuka, isi formulir lalu tekan \"Kirim Pendaftaran\".\n4. Simpan nomor pendaftaran untuk mengecek hasilnya.\n\n{ppdb_url}"],
        ['Surat & administrasi', 'surat, legalisir, ijazah, keterangan, administrasi, mutasi, pindah, rapor, transkrip', "Untuk surat keterangan, legalisir ijazah, atau pindah sekolah:\n1. Datang ke ruang Tata Usaha (TU) pada jam layanan.\n2. Bawa berkas pendukung.\n3. Sampaikan keperluan Anda kepada petugas.\n\n🕒 Jam layanan: {jam_layanan}\nBelum tahu berkas apa yang harus dibawa? Tanyakan saja lewat chat, nanti kami bantu."],
        ['Jadwal kegiatan', 'jadwal, kegiatan, agenda, acara, kalender, ujian, libur', "Jadwal kegiatan, ujian, dan libur yang terbaru bisa dilihat di halaman Agenda. Tekan tautan di bawah ini:\n\n{agenda_url}"],
        ['Menghubungi petugas', 'petugas, admin, bantuan, bicara, kontak, telepon, whatsapp, hubungi, email', "Anda bisa menghubungi kami lewat:\n📞 Telepon: {telepon}\n💬 WhatsApp: {whatsapp}\n✉️ Email: {email}\n\nKontak lengkap ada di sini:\n{kontak_url}\n\nAtau tanyakan langsung lewat chat ini."],
    ];

    public const BALASAN_CEPAT = [
        ['Salam', 'Halo, terima kasih telah menghubungi kami. Ada yang bisa kami bantu?'],
        ['Mohon menunggu', 'Baik, mohon ditunggu sebentar, kami cek dulu informasinya.'],
        ['Jam layanan', 'Layanan kami buka Senin–Jumat, pukul 07.30–15.30 WIB.'],
        ['Info PPDB', 'Informasi PPDB lengkap (jadwal, jalur, dan persyaratan) ada di halaman PPDB pada menu utama website.'],
        ['Penutup', 'Apakah masih ada yang ingin ditanyakan? Jika tidak, percakapan akan kami akhiri. Terima kasih.'],
    ];

    public static function pasang(Sekolah $sekolah): void
    {
        SekolahAktif::jalankan($sekolah, function () {
            if (! ChatFaq::exists()) {
                foreach (self::FAQ as $i => [$tanya, $kunci, $jawab]) {
                    ChatFaq::create(['pertanyaan' => $tanya, 'kata_kunci' => $kunci, 'jawaban' => $jawab, 'urutan' => $i + 1, 'aktif' => true]);
                }
            }
            if (! ChatQuickReply::exists()) {
                foreach (self::BALASAN_CEPAT as $i => [$judul, $isi]) {
                    ChatQuickReply::create(['judul' => $judul, 'isi' => $isi, 'urutan' => $i + 1, 'aktif' => true]);
                }
            }
        });
    }
}
