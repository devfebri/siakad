<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Memperbarui jawaban otomatis bawaan ke bahasa yang lebih mudah. Jawaban yang sudah diubah admin tidak disentuh. */
return new class extends Migration
{
    private const LAMA = [
        ['Jam & alamat sekolah', 'jam, buka, tutup, alamat, lokasi, dimana, di mana, kantor, layanan', "{nama_sekolah}\nAlamat: {alamat}\nJam layanan: {jam_layanan}\nTelepon: {telepon}"],
        ['Cara mendaftar PPDB', 'ppdb, daftar, pendaftaran, penerimaan, siswa baru, syarat, jalur, zonasi', "Pendaftaran siswa baru dilakukan online. Syarat, jalur, dan jadwal lengkap ada di halaman PPDB:\n{ppdb_url}"],
        ['Surat & administrasi', 'surat, legalisir, ijazah, keterangan, administrasi, mutasi, pindah, rapor, transkrip', 'Untuk surat keterangan, legalisir ijazah, atau mutasi, silakan datang ke ruang tata usaha pada jam layanan ({jam_layanan}) dengan membawa berkas pendukung. Informasi lain bisa ditanyakan ke petugas.'],
        ['Jadwal kegiatan', 'jadwal, kegiatan, agenda, acara, kalender, ujian, libur', "Agenda dan kegiatan sekolah terbaru ada di halaman Agenda:\n{agenda_url}"],
        ['Menghubungi petugas', 'petugas, admin, bantuan, bicara, kontak, telepon, whatsapp, hubungi, email', 'Anda bisa menghubungi kami lewat telepon {telepon}, WhatsApp {whatsapp}, atau email {email}. Kontak lengkap: {kontak_url}'],
    ];

    private const BARU = [
        ['Jam & alamat sekolah', 'jam, buka, tutup, alamat, lokasi, dimana, di mana, kantor, layanan', "Berikut informasi {nama_sekolah}:\n📍 Alamat: {alamat}\n🕒 Jam layanan: {jam_layanan}\n📞 Telepon: {telepon}"],
        ['Cara mendaftar PPDB', 'ppdb, daftar, pendaftaran, penerimaan, siswa baru, syarat, jalur, zonasi', "Daftar siswa baru bisa dari HP, caranya:\n1. Buka halaman PPDB lewat tautan di bawah.\n2. Baca syarat dan jadwalnya.\n3. Jika pendaftaran sedang dibuka, isi formulir lalu tekan \"Kirim Pendaftaran\".\n4. Simpan nomor pendaftaran untuk mengecek hasilnya.\n\n{ppdb_url}"],
        ['Surat & administrasi', 'surat, legalisir, ijazah, keterangan, administrasi, mutasi, pindah, rapor, transkrip', "Untuk surat keterangan, legalisir ijazah, atau pindah sekolah:\n1. Datang ke ruang Tata Usaha (TU) pada jam layanan.\n2. Bawa berkas pendukung.\n3. Sampaikan keperluan Anda kepada petugas.\n\n🕒 Jam layanan: {jam_layanan}\nBelum tahu berkas apa yang harus dibawa? Tanyakan saja lewat chat, nanti kami bantu."],
        ['Jadwal kegiatan', 'jadwal, kegiatan, agenda, acara, kalender, ujian, libur', "Jadwal kegiatan, ujian, dan libur yang terbaru bisa dilihat di halaman Agenda. Tekan tautan di bawah ini:\n\n{agenda_url}"],
        ['Menghubungi petugas', 'petugas, admin, bantuan, bicara, kontak, telepon, whatsapp, hubungi, email', "Anda bisa menghubungi kami lewat:\n📞 Telepon: {telepon}\n💬 WhatsApp: {whatsapp}\n✉️ Email: {email}\n\nKontak lengkap ada di sini:\n{kontak_url}\n\nAtau tanyakan langsung lewat chat ini."],
    ];

    public function up(): void
    {
        $this->ganti(self::LAMA, self::BARU);
    }

    public function down(): void
    {
        $this->ganti(self::BARU, self::LAMA);
    }

    private function ganti(array $dari, array $ke): void
    {
        foreach ($dari as $i => [$pertanyaan, , $jawaban]) {
            // Dibandingkan di PHP: kesamaan di database bisa mengabaikan huruf besar-kecil.
            DB::table('chat_faqs')->where('pertanyaan', $pertanyaan)->get(['id', 'jawaban'])
                ->filter(fn ($f) => str_replace("\r\n", "\n", $f->jawaban) === $jawaban)
                ->each(fn ($f) => DB::table('chat_faqs')->where('id', $f->id)->update(['jawaban' => $ke[$i][2], 'updated_at' => now()]));
        }
    }
};
