# PROMPT 3 — SIAKAD: Kurikulum, Pembagian Tugas Mengajar, Jam Pelajaran, dan Jadwal

> Jalankan di folder **SIAKAD**, setelah PROMPT 1 selesai. Boleh dikerjakan sebelum atau sesudah Ruang Hadir.
> Kerjakan bertahap sesuai bagian "Tahapan". Sebelum coding, tampilkan dulu **rencana tabel dan perubahan pada tabel `jadwal`**, lalu tunggu persetujuan.

## 1. Tujuan

Sekarang admin mengisi jadwal satu per satu (pilih kelas, mapel, guru, hari, jam). Kita ubah supaya jadwal **dibangun dari data penugasan**:

```
Tahun ajaran baru → Rombel & wali → Struktur kurikulum (JP per tingkat)
  → Pembagian tugas mengajar (guru per rombel × mapel) → Jam pelajaran (bel)
  → Susun jadwal MANUAL oleh admin (dengan cek bentrok) → Terbitkan
  → Guru melihat jadwal mengajarnya (SIAKAD & Ruang Hadir)
```

**Keputusan yang sudah final:**
- Jadwal **disusun manual oleh admin**. **Tidak ada** penyusun otomatis.
- Durasi JP, hari sekolah, dan target beban mengajar **bisa diatur per sekolah**.
- Beban mengajar guru (default min. 24, maks. 40 JP/minggu) **ditampilkan sebagai informasi**, bisa dimatikan, dan tidak pernah memblokir penyimpanan. Aturan pemerintah soal ini sering berubah, jadi angkanya harus berasal dari pengaturan, bukan konstanta.

## 2. Baca dulu
Fitur ini **melanjutkan** yang sudah ada, jangan membuat duplikat:
- `app/Support/ProsesTahunan.php` + `ProsesTahunanController`: membuka TA draf, menyalin rombel, wali, dan **jadwal**.
- `app/Http/Controllers/SetupController.php` + view-nya: wizard "Pengaturan Awal" (identitas, akademik, struktur).
- `app/Http/Controllers/JadwalController.php`: CRUD jadwal + `pastikanTidakBentrok()` + `grid()` + `saya()`.
- `app/Jadwal.php`, `Kelas.php` (tabel `rombel`), `Mapel.php`, `Guru.php` (`guru.mapel_id`), `TahunAjaran.php`, `Semester.php`, `app/Support/Akademik.php`, `app/Support/Periode.php`.
- Semua tempat yang membaca tabel `jadwal` (grep `Jadwal::`, `->jadwal(`, `table('jadwal')`), termasuk dashboard "Jadwal Hari Ini".
- `config/admin-menu.php`, `routes/web.php`, `app/Support/AksesSekolah.php`.

## 3. Pengaturan per sekolah (Pengaturan → Akademik)
Simpan di tempat pengaturan sekolah yang sudah ada (`pengaturan`/`site_settings`, ikuti pola yang ada) atau tabel baru `pengaturan_akademik`:

| Pengaturan | Default |
|---|---|
| Durasi 1 JP (menit) | sesuai jenjang `sekolah.jenjang`: SD 35, SMP 40, SMA/SMK 45 |
| Hari sekolah | Senin–Jumat (5 hari) atau Senin–Sabtu (6 hari) |
| Jam masuk | 07:00 |
| Tampilkan beban mengajar guru | ya |
| Target minimal JP/minggu per guru | 24 |
| Batas maksimal JP/minggu per guru | 40 |
| Maks. JP satu mapel per hari di satu rombel | 3 (hanya peringatan) |
| Pilihan guru di Tugas Mengajar | `sesuai_mapel` (pilihan: `sesuai_mapel` / `ketat` / `bebas`, lihat B2) |

## 4. Fitur

### A. Struktur kurikulum (JP per mapel per tingkat)
- Halaman tabel **mapel × tingkat** (tingkat diambil dari `rombel.tingkat` yang ada di tahun ajaran itu). Setiap sel berisi angka JP/minggu. Kosong atau 0 = mapel tidak diajarkan di tingkat itu.
- Per **tahun ajaran**. Tombol **"Salin dari tahun ajaran sebelumnya"**.
- Tampilkan total JP per tingkat di baris bawah.

### B. Pembagian tugas mengajar (inti)
- Halaman tabel **rombel × mapel** untuk **semester** yang dipilih (default semester aktif, atau semester draf hasil Proses Tahunan).
  - Hanya mapel yang punya JP > 0 di struktur kurikulum tingkat rombel itu.
  - Setiap sel = **dropdown guru** (dengan pencarian). JP diambil otomatis dari kurikulum, tapi boleh diubah per sel (mis. kelas khusus).
  - Sel kosong ditandai **"belum ada guru"**.
- Bantuan input cepat:
  - **"Isi satu kolom"**: satu guru untuk mapel itu di beberapa rombel sekaligus (pilih rombel lewat checkbox).
  - **"Salin dari semester sebelumnya"** (Ganjil → Genap, atau dari tahun lalu dengan pemetaan rombel lewat hasil Proses Tahunan).
- **Panel beban guru** di samping tabel (bila diaktifkan): setiap guru → total JP, mapel, dan rombel. Warna: kurang dari target = kuning, di atas maksimal = merah, sesuai = hijau. Tambahkan juga JP yang sudah **terjadwal** dibanding JP **ditugaskan** (mis. "20/24 JP · terjadwal 18").
- Simpan per sel (autosave) dengan indikator tersimpan, atau tombol simpan per tabel. Pilih yang paling sesuai dengan pola UI SIAKAD yang sudah ada dan jelaskan pilihanmu.
### B2. Satu guru bisa mengampu beberapa mapel ("Mapel yang Diampu")
- Di **Data Guru** (form tambah/edit), ganti pilihan satu mapel menjadi **multi-pilih "Mapel yang Diampu"** (mis. Pak Budi: Matematika, Informatika). Salah satunya bisa ditandai **mapel utama**.
- Simpan di tabel baru `guru_mapel` (`sekolah_id`, `guru_id`, `mapel_id`, `utama` boolean), unik `(guru_id, mapel_id)`.
- Tampilkan mapel yang diampu sebagai badge di daftar guru, dengan filter "guru per mapel".
- **Impor Excel guru**: kolom mapel menerima **beberapa mapel dipisah koma** (`Matematika, Informatika`). Perbarui templat impor di `docs/templat-impor` dan `app/Support/Impor.php`. Mapel yang tidak dikenal → pesan galat per baris, seperti pola yang ada.
- **Migrasi data lama:** isi `guru_mapel` dari `guru.mapel_id` yang ada (sebagai mapel utama). Kolom `guru.mapel_id` **jangan dihapus**: jadikan nullable dan selalu diselaraskan dengan mapel utama, supaya kode lama dan API tidak rusak.
- **Pengaturan sekolah** (Pengaturan → Akademik): **"Pilihan guru di Tugas Mengajar"**
  - `sesuai_mapel` (default): dropdown guru di sel Tugas Mengajar **mendahulukan** guru yang mengampu mapel itu. Guru lain tetap bisa dipilih di bagian "Guru lain" dengan peringatan kuning "tidak mengampu mapel ini" (untuk kasus guru mengisi kekosongan).
  - `ketat`: hanya guru yang mengampu mapel itu yang bisa dipilih.
  - `bebas`: semua guru tampil tanpa pengelompokan.
- Saat admin memilih guru yang belum mengampu mapel itu (mode `sesuai_mapel`), tawarkan tombol cepat **"Tambahkan mapel ini ke guru"**.
- **Perbaiki semua tempat yang mengandalkan `guru.mapel_id`** untuk otorisasi atau penyaringan (mis. guru hanya boleh menginput nilai mapel tertentu). Urutan sumber kebenaran:
  1. **Tugas mengajar** semester itu (guru menilai mapel yang ia ajar di rombel itu)
  2. bila belum ada tugas mengajar → `guru_mapel`
  3. bila kosong → `guru.mapel_id` (perilaku lama)

  Sebutkan setiap tempat yang kamu ubah.

### C. Jam pelajaran (template bel)
- Admin membuat **template jam pelajaran**: daftar slot berurutan, masing-masing berjenis `pelajaran` (jam ke-n), `istirahat`, `upacara/kegiatan` (tanpa mapel), lengkap dengan jam mulai dan selesai.
- Tombol **"Buat otomatis"**: dari jam masuk + durasi JP + jumlah jam + posisi dan panjang istirahat, hasilkan slot yang lalu bisa diedit.
- Satu sekolah bisa punya **beberapa template**, lalu tiap hari diberi template (mis. Senin "Ada upacara", Jumat "Jumat pendek", lainnya "Normal").
- Per tahun ajaran, dengan tombol "Salin dari tahun lalu".
- Validasi: slot tidak bertumpuk dan berurutan.

### D. Susun jadwal MANUAL
- Jadwal disusun di **draf** (lihat bagian 5) dan baru berlaku setelah **Terbitkan**.
- **Tampilan grid per rombel**: kolom = hari sekolah, baris = slot template hari itu (istirahat/upacara tampil sebagai baris abu-abu yang tidak bisa diisi).
  - Klik sel → pilih dari **daftar tugas mengajar rombel itu** (mapel + guru), lengkap dengan **sisa JP** (mis. "Matematika – Pak Budi · sisa 3 JP").
  - Bisa mengisi **beberapa jam berurutan** sekaligus (mis. jam ke-1 s/d 2).
  - Field **ruang** opsional.
  - Hapus/pindah isi sel. Drag & drop boleh bila mudah. Kalau tidak, cukup tombol pindah.
- **Cek bentrok langsung** (sebelum simpan, ditampilkan merah dengan penjelasan):
  - guru yang sama sudah mengajar di rombel lain pada hari + jam yang bertumpuk → **ditolak**
  - rombel sudah terisi di slot itu → **ditolak**
  - JP mapel melebihi JP tugas mengajar → **peringatan**
  - mapel melebihi batas JP per hari → **peringatan**
  - guru punya hari tidak bisa mengajar (bila diisi, lihat poin berikut) → **peringatan**
- **Ketersediaan guru** (opsional): admin menandai hari atau jam guru tidak bisa mengajar (guru honorer yang mengajar di sekolah lain). Tampil sebagai sel bergaris di grid.
- **Tampilan per guru**: grid mingguan satu guru di semua rombel, plus total JP terjadwal. Bisa juga untuk cek bentrok.
- **Ringkasan kelengkapan**: rombel mana yang JP-nya belum terjadwal penuh, dan tugas mengajar mana yang sisa JP-nya > 0.
- Gunakan kembali logika `pastikanTidakBentrok()` yang sudah ada (pindahkan ke satu service, mis. `App\Support\CekBentrokJadwal`, lalu dipakai oleh draf dan terbit).

### E. Terbitkan & perubahan di tengah semester
- Tombol **"Terbitkan jadwal"** per semester, dengan pilihan **"berlaku mulai tanggal"** (default: tanggal mulai semester, atau hari ini bila semester sudah berjalan).
  - Sebelum terbit, tampilkan ringkasan: bentrok (harus 0), JP belum terjadwal, guru di bawah target (informasi).
  - Saat terbit, isi draf disalin ke tabel `jadwal` dengan `berlaku_mulai`.
- **Perubahan setelah terbit** (guru pindah, jadwal ditukar): admin mengedit draf lalu terbit lagi dengan tanggal berlaku baru.
  - Baris `jadwal` lama yang berubah atau hilang **tidak dihapus**, cukup diberi `berlaku_sampai = tanggal_baru − 1`.
  - Baris baru dibuat dengan `berlaku_mulai = tanggal_baru`. Baris yang tidak berubah dibiarkan.
  - Dengan begitu riwayat presensi dan nilai yang menunjuk `jadwal_id` lama tetap benar.
- Notifikasi ke guru yang jadwalnya berubah (notifikasi di aplikasi; WA bila modul `notifikasi_wa` aktif dan template tersedia). Isinya cukup "Jadwal mengajar Anda berubah mulai {tanggal}" + tautan.
- Riwayat penerbitan (siapa, kapan, berlaku mulai, ringkasan perubahan).

## 5. Perubahan data (usulan, finalkan sebelum coding)
Tabel baru (semua punya `sekolah_id` + trait `BelongsToSekolah`):
- `guru_mapel`: `guru_id`, `mapel_id`, `utama`. Unik `(guru_id, mapel_id)`.
- `struktur_kurikulum`: `tahun_ajaran_id`, `tingkat`, `mapel_id`, `jp_per_minggu`. Unik `(tahun_ajaran_id, tingkat, mapel_id)`.
- `tugas_mengajar`: `semester_id`, `rombel_id`, `mapel_id`, `guru_id` (nullable = belum ada guru), `jp_per_minggu`. Unik `(semester_id, rombel_id, mapel_id)`.
- `jam_pelajaran_template`: `tahun_ajaran_id`, `nama`, `hari` (JSON daftar hari yang memakai template ini).
- `jam_pelajaran_slot`: `template_id`, `urutan`, `jenis` (pelajaran|istirahat|kegiatan), `jam_ke` (nullable), `label`, `mulai`, `selesai`.
- `ketersediaan_guru`: `guru_id`, `semester_id`, `hari`, `mulai`, `selesai`, `keterangan`.
- `jadwal_draf`: `semester_id`, `rombel_id`, `tugas_mengajar_id`, `hari`, `jam_ke_mulai`, `jam_ke_selesai`, `jam_mulai`, `jam_selesai`, `ruang`.
- `jadwal_terbit_log`: `semester_id`, `berlaku_mulai`, `oleh`, `ringkasan` (JSON).

Perubahan tabel `jadwal` (migration baru, data lama tetap valid):
- tambah `tugas_mengajar_id` (nullable), `jam_ke_mulai`, `jam_ke_selesai` (nullable), `berlaku_mulai` (date, nullable), `berlaku_sampai` (date, nullable).
- Jadwal lama (nullable semua) dianggap **berlaku sepanjang semesternya**.
- Tambahkan scope `Jadwal::berlakuPada($tanggal)` dan `Jadwal::berlakuSekarang()`, lalu **pakai di semua tempat yang membaca jadwal** (grid guru/siswa, dashboard, Proses Tahunan salin jadwal, rapor bila ada). Sebutkan setiap tempat yang kamu ubah.
- Jangan ubah arti kolom yang sudah ada (`kelas_id`, `mapel_id`, `guru_id`, `hari`, `jam_mulai`, `jam_selesai`, `semester_id`) karena aplikasi **Ruang Hadir** dan E-Learning (lewat API `api/v1`) membacanya. Pastikan endpoint API jadwal hanya mengirim jadwal yang berlaku (cek `docs/api.md`).

**Migrasi data lama:** untuk jadwal yang sudah ada di semester aktif, buat command satu kali `jadwal:bangun-tugas-mengajar` yang membuat `tugas_mengajar` dari kombinasi unik `(semester_id, kelas_id, mapel_id, guru_id)` + jumlah JP dihitung dari durasi, lalu mengisi `jadwal.tugas_mengajar_id` dan `jadwal_draf`. Sekolah yang sudah berjalan langsung punya data awal.

## 6. Alur & menu
- Ubah menu "Kelas & Jadwal" admin menjadi kelompok **Akademik → Penjadwalan** dengan sub-halaman: **Kurikulum**, **Tugas Mengajar**, **Jam Pelajaran**, **Susun Jadwal**.
- **Wizard Tahun Ajaran Baru**: sambungkan ke Proses Tahunan yang ada. Setelah TA draf dibuka dan rombel siap, tampilkan checklist langkah dengan status selesai/belum dan tautan ke tiap halaman:
  1. Tahun ajaran & semester
  2. Rombel & wali kelas
  3. Kurikulum
  4. Tugas mengajar
  5. Jam pelajaran
  6. Susun jadwal
  7. Terbitkan

  Opsi "Salin jadwal" di Proses Tahunan sekarang menyalin **draf + tugas mengajar**, bukan langsung jadwal terbit.
- Wizard "Pengaturan Awal" (sekolah baru) mendapat langkah tambahan yang sama setelah struktur mapel dan rombel.
- **Guru**: halaman "Jadwal Mengajar Saya" (grid mingguan, sudah ada di `jadwal.saya`) memakai jadwal yang berlaku. Tambahkan ringkasan "Total X JP/minggu" dan daftar tugas mengajar.
- **Kepala sekolah**: baca saja untuk Tugas Mengajar (dengan beban guru) dan Jadwal (per rombel/per guru).
- Semua aksi tulis memakai pengecekan **baca-saja langganan** dan `Periode::pastikanTerbuka` yang sudah ada (semester yang ditutup tidak bisa diubah).

## 7. Batasan
- Jangan menyentuh E-Learning, Passport, dan alur SSO. API `api/v1` hanya boleh berubah sebatas menyaring jadwal yang berlaku.
- Jangan mengubah migration lama. Jangan `migrate:fresh`/`refresh`/`db:wipe` di database pengembangan (dipakai bersama Ruang Hadir).
- Teks antarmuka berbahasa Indonesia, mengikuti gaya UI SIAKAD yang ada.

## 8. Test
- Struktur kurikulum: unik per TA/tingkat/mapel, salin dari TA lalu.
- Tugas mengajar: unik per semester/rombel/mapel, JP default dari kurikulum, beban guru dihitung benar dan memakai pengaturan (bukan angka 24 tertulis di kode).
- Mapel yang Diampu: guru bisa punya beberapa mapel, satu mapel utama selaras dengan `guru.mapel_id`, migrasi dari `guru.mapel_id` idempoten, dan impor Excel dengan mapel dipisah koma berhasil (mapel tak dikenal → galat per baris).
- Mode pilihan guru: `ketat` menolak guru yang tidak mengampu mapel, `sesuai_mapel` mengizinkan dengan peringatan, `bebas` tanpa pembatasan.
- Guru dengan beberapa mapel bisa ditugaskan, dan fitur yang dulu memakai `guru.mapel_id` (mis. input nilai) masih benar mengikuti urutan sumber kebenaran.
- Template jam: generator menghasilkan slot benar untuk durasi 35/40/45, slot bertumpuk ditolak.
- Draf jadwal: bentrok guru dan bentrok rombel ditolak, kelebihan JP memberi peringatan, slot istirahat tidak bisa diisi.
- Terbitkan: ditolak bila masih ada bentrok. Terbit ulang di tengah semester mengisi `berlaku_sampai` pada baris lama, membuat baris baru, dan tidak menghapus apa pun.
- `Jadwal::berlakuPada()` benar untuk jadwal lama (tanpa tanggal) dan jadwal baru.
- Command migrasi data lama idempoten.
- Isolasi sekolah untuk semua tabel baru.
- Semester ditutup / mode baca-saja → perubahan ditolak.

## 9. Tahapan
1. Pengaturan akademik + struktur kurikulum.
2. Mapel yang Diampu (`guru_mapel`, form & impor guru, migrasi data lama) + tugas mengajar + panel beban guru + lepas ketergantungan `guru.mapel_id`.
3. Template jam pelajaran.
4. Draf jadwal (grid per rombel dan per guru) + cek bentrok + ketersediaan guru.
5. Terbitkan + `berlaku_mulai/sampai` + scope di semua pembaca jadwal + notifikasi guru.
6. Wizard Tahun Ajaran Baru (sambungan ke Proses Tahunan dan Pengaturan Awal) + menu.
7. Command migrasi data lama + README + ringkasan perubahan.

## 10. Selesai bila
- [ ] Test lama dan test baru lulus.
- [ ] Alur lengkap bisa dicoba: buka TA baru → kurikulum → tugas mengajar (beban guru terlihat) → jam pelajaran → susun jadwal tanpa bentrok → terbitkan → guru melihat jadwal mengajarnya → ubah jadwal di tengah semester → riwayat lama tetap ada.
- [ ] Ringkasan akhir: tabel baru, perubahan `jadwal`, daftar tempat yang memakai `berlakuPada`, dan hal yang perlu disesuaikan di Ruang Hadir.
