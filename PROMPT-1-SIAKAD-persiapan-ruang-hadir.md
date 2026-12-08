# PROMPT 1 — SIAKAD: Persiapan untuk aplikasi presensi "Ruang Hadir"

> Jalankan prompt ini di folder **SIAKAD**. Kerjakan prompt ini **sebelum** prompt Ruang Hadir.

## Konteks

Project ini adalah **Ruang Sekolah** (SIAKAD SaaS multi-sekolah, Laravel 13). Kita akan membuat aplikasi presensi terpisah bernama **Ruang Hadir** di folder `../Presensi`. Pola integrasinya **berbeda dengan E-Learning**:

| | E-Learning (`../E-LEARNING`) | Ruang Hadir (`../Presensi`) |
|---|---|---|
| Database | sendiri, sinkron lewat API | **database yang SAMA dengan SIAKAD** |
| Login | SSO OAuth (Passport) | **session dipakai bersama** (cookie di `.{SEKOLAH_DOMAIN_UTAMA}`) |
| Alamat | (diatur E-Learning) | `hadir.{SEKOLAH_DOMAIN_UTAMA}/{subdomain-sekolah}/...` |

Integrasi E-Learning (API, Passport, SSO, webhook) **jangan diubah sama sekali**.

Ruang Hadir hanya **membaca** tabel induk SIAKAD (`sekolah`, `users`, `peran`, `peran_user`, `guru`, `siswa`, `rombel`, `rombel_siswa`, `mapel`, `jadwal`, `semester`, `tahun_ajaran`, tabel langganan/paket/modul). Satu-satunya tabel SIAKAD yang ditulis Ruang Hadir adalah **`absensi`** (rekap harian), supaya Rapor, portal orang tua, dan notifikasi WA tetap berjalan. Tabel milik Ruang Hadir memakai awalan `hadir_` dan migration-nya ada di project Ruang Hadir.

Sebelum mengubah apa pun, baca dulu: `bootstrap/app.php`, `config/session.php`, `config/sekolah.php`, `app/Http/Middleware/IdentifikasiSekolah.php`, `app/Http/Controllers/AuthController.php`, `app/Absensi.php`, `app/Http/Controllers/AbsensiController.php`, `app/Support/Rapor.php`, `app/Observers/WaObserver.php`, `app/Wa/Kabar.php`, `config/admin-menu.php`, `config/modul-akses.php`, `app/Support/Integrasi.php`.

## Tugas

### 1. Cookie session dipakai bersama, tanpa merusak domain kustom
Sekolah bisa diakses lewat subdomain (`smpn1.ruangsekolah.site`) **atau** domain kustom (`sman1contoh.sch.id`). Kalau `SESSION_DOMAIN` di-hardcode `.ruangsekolah.site`, login di domain kustom akan **rusak total**, karena browser menolak cookie domain lain.

- Buat cookie domain **dinamis per request**:
  - Kalau host berakhiran `.{config('sekolah.domain_utama')}` (atau sama dengan domain utama), pakai `config(['session.domain' => '.'.domain_utama])`.
  - Selain itu (domain kustom, localhost, IP), pakai `null`.
- Ini harus berlaku **sebelum** middleware `StartSession` membaca konfigurasi. Pilih tempat yang benar (mis. middleware yang di-prepend sebelum `StartSession` di grup `web`, atau `AppServiceProvider::boot()` berdasarkan host request). Jelaskan pilihanmu.
- Tetapkan nama cookie secara eksplisit lewat `.env`: `SESSION_COOKIE=ruangsekolah_session`. Pastikan `SESSION_DRIVER=database`. Perbarui `.env.example` dengan komentar penjelasan.
- Isi session harus tetap **array/skalar saja**. Cek bahwa tidak ada objek (model, kelas) yang disimpan ke session, karena aplikasi lain tidak punya kelas `App\...` milik SIAKAD. Laporkan kalau ada.
- Catat di README: mengganti nama atau domain cookie akan membuat semua pengguna logout **sekali**.

### 2. Login dan logout untuk Ruang Hadir
- `GET /login?redirect=<url>`: simpan `redirect` sebagai tujuan setelah login **hanya kalau** host-nya ada di daftar aplikasi terhubung. Daftar ini dibuat di config baru `config/sekolah.php` → `aplikasi_terhubung` dari env `RUANG_HADIR_URL` (mis. `https://hadir.ruangsekolah.site`). Selain itu, abaikan (cegah *open redirect*).
- Di `AuthController::postLogin`, sesudah login sukses dan lolos pengecekan yang sudah ada (aktif, punya panel), arahkan ke tujuan itu. Logika SSO E-Learning (`/oauth/authorize?`) jangan sampai rusak.
- Kalau pengguna **sudah login** lalu membuka `/login?redirect=...` yang valid, langsung arahkan ke tujuan.
- Logout: tambahkan dukungan `redirect` yang sama (tervalidasi) setelah logout. Ruang Hadir akan mengirim form POST ke logout SIAKAD dengan CSRF token yang sama, karena session-nya bersama.

### 3. Tabel `absensi`: tandai sumber data
Buat migration baru (**jangan** ubah migration lama):
- `absensi.sumber` string(20) default `'manual'` (nilai: `manual` | `ruang_hadir`), diberi index.
- `absensi.notifikasi_wa_at` timestamp nullable (lihat poin 5).
- Index `(sekolah_id, tanggal)` kalau belum ada.

Aturan yang harus dipegang kedua aplikasi:
- Input manual dari SIAKAD (menu Absensi) **selalu menang**. Ruang Hadir tidak menimpa baris `sumber = manual`.
- Saat admin atau guru mengoreksi baris `sumber = ruang_hadir` dari SIAKAD, ubah `sumber` menjadi `manual`.
- Di halaman Absensi dan rekap SIAKAD, tampilkan label kecil sumbernya (mis. ikon "Ruang Hadir").
- `Rapor` dan rekap tetap membaca tabel `absensi` seperti sekarang, tanpa perlu perubahan lain.

### 4. Menu dan tombol "Ruang Hadir"
- Tambahkan helper `App\Support\RuangHadir::url(?string $path = null)` yang menghasilkan `{RUANG_HADIR_URL}/{subdomain-sekolah-aktif}/{path}`, atau `null` bila `RUANG_HADIR_URL` kosong.
- Di `config/admin-menu.php`, tambahkan item **"Ruang Hadir"** (ikon `qr-code-scan`, buka di tab yang sama) untuk panel **admin, guru, kepsek, dan siswa**. Item ini hanya muncul bila modul `absensi` aktif **dan** `RuangHadir::url()` tidak null. Ikuti pola `'syarat' => 'elearning'` yang sudah ada (tambahkan syarat `ruang_hadir` di `AksesSekolah::saringMenu`).
- Menu "Absensi" yang lama **tetap ada**. Ganti labelnya menjadi **"Rekap & Koreksi Absensi"** untuk admin dan guru. Input manual tetap bisa sebagai cadangan.
- Tambahkan kartu "Ruang Hadir" di halaman Aplikasi (`AplikasiSekolah::daftar`) bila tersedia.
- Untuk sekolah yang memakai **domain kustom**: tombol ke Ruang Hadir tetap mengarah ke `hadir.{domain_utama}`. Kalau belum login di domain utama, Ruang Hadir akan mengarahkan ke `{subdomain}.{domain_utama}/login`. Pastikan alur ini bekerja.

### 5. Notifikasi WA kehadiran tetap jalan
Baris `absensi` yang ditulis Ruang Hadir masuk lewat query builder di database yang sama, jadi **observer model SIAKAD tidak terpicu**.
- Cek `WaObserver`/`Kabar`: apakah ada notifikasi ke orang tua saat siswa alpa, izin, atau tidak hadir?
- Kalau ada: buat command terjadwal (mis. `absensi:kabari-ruang-hadir`, tiap 10 menit) yang mengirim notifikasi untuk baris `sumber = ruang_hadir` dengan `notifikasi_wa_at IS NULL`, lalu mengisi `notifikasi_wa_at`. Pakai template dan pengecekan modul `notifikasi_wa` yang sudah ada. Notifikasi tidak boleh dobel.
- Kalau tidak ada notifikasi absensi sama sekali, laporkan saja dan lewati poin ini.

### 6. Pengembangan lokal (Laragon)
Tuliskan di README bagian "Menjalankan bersama Ruang Hadir di lokal":
- Virtual host Laragon: `smpn1.ruangsekolah.test` → SIAKAD/public, `hadir.ruangsekolah.test` → Presensi/public.
- `.env` SIAKAD: `SEKOLAH_DOMAIN_UTAMA=ruangsekolah.test`, `RUANG_HADIR_URL=http://hadir.ruangsekolah.test`, `SESSION_COOKIE=ruangsekolah_session`, `SESSION_DRIVER=database`.
- **`APP_KEY` Ruang Hadir harus sama persis dengan SIAKAD** (cookie session dienkripsi dengan key ini).

## Batasan
- Jangan menyentuh kode E-Learning, Passport, atau API `api/v1`.
- Jangan mengubah migration yang sudah ada. Buat migration baru saja.
- Jangan menjalankan `migrate:fresh` / `migrate:refresh` / `db:wipe` di database pengembangan.
- Semua teks antarmuka berbahasa Indonesia, mengikuti gaya kode yang sudah ada.

## Selesai bila
- [ ] Test yang sudah ada tetap lulus.
- [ ] Test baru untuk: domain cookie dinamis (subdomain vs domain kustom), redirect login yang valid dan yang ditolak (open redirect), sumber manual tidak ditimpa, menu Ruang Hadir muncul/hilang sesuai modul dan env, serta command WA tidak mengirim dobel.
- [ ] `.env.example` dan README diperbarui.
- [ ] Ringkasan perubahan ditulis di akhir, termasuk hal yang perlu disamakan di `.env` Ruang Hadir.
