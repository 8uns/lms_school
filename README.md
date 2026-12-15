# LMS Asesmen Digital — SMP Negeri 1 Halmahera Barat (`lms_app`)

Aplikasi web **Learning Management System (LMS) & Asesmen Digital** untuk **SMP Negeri 1 Halmahera Barat**. Dirancang menggunakan arsitektur **Custom PHP MVC** tanpa framework, dengan fokus pada keamanan, pemisahan hak akses berbasis peran, dan kesiapan *high concurrency* saat ujian sekolah berlangsung (target hingga 500 siswa bersamaan).

- **Zona Waktu:** WIT (`Asia/Jayapura`, `UTC+9`)
- **Database:** MySQL 8.0 (`lms_school_db`, InnoDB, `utf8mb4`)

---

## Tech Stack

- **Backend:** PHP 8.5 (Custom MVC, PDO prepared statements)
- **Dependensi PHP (Composer):**
  - `vlucas/phpdotenv` — manajemen konfigurasi `.env`
  - `phpoffice/phpspreadsheet` — impor data siswa dari Excel (`.xlsx`/`.xls`)
- **Frontend:** Tailwind CSS v4, Alpine.js v3, Remixicon (seluruh aset disajikan lokal untuk keandalan jaringan LAN/offline sekolah)
- **Web Server:** Nginx + PHP-FPM (produksi), `php -S` (pengembangan lokal)

---

## Ringkasan Struktur Direktori

```text
lms_app/
├── app/
│   ├── Controllers/     # Penerima request per peran (Auth, SuperAdmin, Admin, Guru, Siswa)
│   ├── Core/            # Engine inti (Router, Database, Session, Request, Response, View, Helper, Functions)
│   ├── Middlewares/     # Filter keamanan (AuthMiddleware, RoleMiddleware, CsrfMiddleware)
│   ├── Models/          # Satu-satunya lapisan query SQL (PDO)
│   ├── Services/        # Logika bisnis multi-langkah (Auth, Impor Siswa, Rombel, Bank Soal, Asesmen, Mesin Ujian)
│   └── View/            # Template antarmuka per peran & layouts/ bersama (kebab-case.php)
├── config/              # Konfigurasi aplikasi, database, autentikasi, dan menu sidebar per role
├── database/
│   ├── migration/       # Skema database & file migrasi bernomor
│   └── seeders/         # Seeder akun awal (khusus CLI)
├── public/              # Document root (index.php, .htaccess, aset CSS/JS/gambar)
├── routes/              # Definisi seluruh rute aplikasi (web.php)
├── storage/             # Log aplikasi, sesi PHP, cache rate-limit, dan file privat
└── tests/               # Pengujian
```

### Alur Kerja Request

```text
Browser → public/index.php → routes/web.php → Router
       → CsrfMiddleware (otomatis untuk POST/PUT/PATCH/DELETE)
       → AuthMiddleware (+ cek wajib ganti password)
       → RoleMiddleware (cek hak akses role)
       → Controller → (Service) → Model (PDO) → View
```

---

## Peran & Hak Akses

| Peran | Ruang Lingkup Utama |
|---|---|
| **SuperAdmin** | Pengelolaan akun Admin, monitoring log akses (`access_logs`), pemulihan/maintenance sistem, serta seluruh menu operasional **Admin** |
| **Admin** | Tahun ajaran (per semester), kelas, mata pelajaran, akun Guru & Siswa (termasuk impor Excel), rombel siswa, penugasan guru, RPP, dan rekapitulasi data |
| **Guru** | Bank soal, pembuatan & publikasi asesmen, monitoring ujian, koreksi manual, daftar nilai, bahan ajar, diskusi materi, dan akses RPP |
| **Siswa** | Melihat materi & diskusi, mengerjakan asesmen sesuai jadwal server, riwayat ujian, dan melihat nilai |

---

## Status Pengembangan

### Fondasi, Keamanan, Optimasi & UI
- [x] Autentikasi login, rate limiting berlapis (`5x/5 mnt` per akun+IP & `25x/5 mnt` per IP), *timing-safe* dummy bcrypt hash, batas panjang input, regenerasi ID sesi, dan wajib ganti password (`must_reset_password`)
- [x] Otorisasi berbasis role (`AuthMiddleware`, `RoleMiddleware`), proteksi IDOR, proteksi Host Header Injection (`APP_URL` di produksi), serta `TRUSTED_PROXIES` untuk `X-Forwarded-For`
- [x] Proteksi CSRF otomatis pada seluruh endpoint mutasi (`CsrfMiddleware` + `csrf_field()` + header `X-CSRF-Token`)
- [x] Header keamanan produksi (`Content-Security-Policy`, `Permissions-Policy`, `Cache-Control: no-store`, `X-Frame-Options`, `HSTS` saat HTTPS, hapus `X-Powered-By`), perlindungan XSS (`e()` & `js_attr()`), cookie `HttpOnly`/`SameSite=Lax`/`Secure`, sinkronisasi waktu WIT (`+09:00`), dan log audit `access_logs`
- [x] Validasi upload Excel impor siswa (MIME asli, ekstensi, batas ukuran 5 MB, batas baris)
- [x] **Optimasi Paginasi Server-Side (`10–15` baris/halaman)** pada seluruh 14 halaman daftar/tabel besar beserta pencarian server dan statistik agregasi SQL
- [x] **Tema Dark/Light manual** (anti-FOUC + cache-busting `?v=`), favicon Tut Wuri Handayani, halaman login berlatar foto sekolah dengan efek blur, serta **Halaman Panduan Penggunaan (`/panduan`) berbasis JSON** (`config/guides.json`) untuk Admin, Guru, dan Siswa

### Fitur per Peran
- **SuperAdmin**
  - [x] Dashboard statistik riil, manajemen akun Admin (paginasi 15/hal), Monitoring Log System (`access_logs`, paginasi 15/hal + filter level), serta akses penuh seluruh menu Admin
  - [ ] Force Logout User, Restore Deleted Data, Backup & Restore Database
- **Admin**
  - [x] Master data: Tahun Ajaran, Kelas, Mata Pelajaran, Akun Guru (paginasi 15/hal), Akun Siswa (paginasi 15/hal + impor Excel)
  - [x] Penugasan Guru (paginasi 15/hal), Rombel Siswa (paginasi 15/hal per kelas), dan Halaman Panduan (`/panduan`)
  - [ ] Duplikasi rombel & penugasan antar semester, CRUD Kurikulum/RPP (`lesson_plans`), Rekapitulasi Data & ekspor laporan
- **Guru**
  - [x] **Bank Soal Lengkap:** 4 tipe soal (`Pilihan Ganda`, `Esai`, `Portofolio`, `Proyek`), CRUD, salin/duplikasi soal, penguncian otomatis soal `Publish`, serta paginasi 12/hal
  - [x] **Daftar Asesmen:** buat/ubah/hapus `Draft`, kelola soal & bobot poin, `Publish`, filter **Tahun Ajaran/Semester** (termasuk riwayat), 5 tab filter waktu, urutan prioritas, dan paginasi 12/hal
  - [x] **Monitoring Ujian:** jam server WIT live, kartu hitung mundur **waktu live tiap asesmen** (4 fase), filter **Tahun Ajaran/Semester** & 4 tab prioritas waktu, kolom **Pelanggaran** fokus siswa, penutupan otomatis submission kedaluwarsa, paginasi 15/hal, serta akses lihat jawaban siswa
  - [x] **Koreksi Manual:** penilaian per soal untuk `Esai`/`Portofolio`/`Proyek` + umpan balik guru, skala `0–100`, paginasi antrean 12/hal
  - [x] **Daftar Nilai & Detail Jawaban Siswa:** rekap nilai per kelas/asesmen (paginasi 15/hal) serta halaman review detail jawaban & kunci per siswa (PG maupun Non-PG)
  - [ ] Bahan Ajar (`teaching_materials`), Diskusi Materi (`material_discussions`), dan Akses Perencanaan / RPP (`lesson_plans`)
- **Siswa**
  - [x] **Dashboard & Daftar Ujian Aktif:** asesmen `Publish` sesuai kelas aktif (`student_classes`) dengan jadwal server WIT (paginasi 10/hal)
  - [x] **Mesin Pengerjaan Ujian High-Concurrency + Pengawas Fokus:** timer sinkron server, `started_at = NOW()` sekali isi, auto-save `fetch` (`INSERT ... ON DUPLICATE KEY UPDATE` + `Session::writeClose()`), **Gerbang Layar Penuh & deteksi keluar fullscreen/pindah tab/pindah aplikasi** (maks 2x peringatan, pelanggaran ke-3 otomatis selesai di server), auto-submit jitter acak 0–60 detik, penilaian PG 100% di server, dan nol `correct_answer` di browser saat ujian
  - [x] **Riwayat Ujian, Lihat Nilai & Detail Pembahasan:** gerbang server ketat (PG tampil setelah `waktu selesai + 5 menit` & `Selesai`; Non-PG tampil setelah `Sudah Dinilai`), paginasi 12/hal
  - [ ] Materi Pembelajaran (`teaching_materials` + `material_views`) dan Diskusi Saya (`material_discussions`)

---

## Instalasi & Menjalankan Lokal

### Prasyarat
- PHP 8.5+ dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `zip`
- MySQL 8.0+
- Composer & Node.js (npm)

### Langkah Setup
1. **Pasang dependensi PHP & frontend:**
   ```bash
   composer install
   npm install
   ```
2. **Konfigurasi environment:**
   Buat file `.env` di root proyek (jangan di-commit ke Git) dengan variabel berikut:
   ```env
   APP_NAME="LMS SMP N 1 Halbar"
   APP_URL=http://localhost:8888
   APP_ENV=local

   DB_HOST=127.0.0.1
   DB_USER=root
   DB_PASS=
   DB_NAME=lms_school_db
   # Opsional jika server di balik reverse proxy/Cloudflare non-localhost (pisah koma):
   # TRUSTED_PROXIES=10.0.0.1,10.0.0.2
   ```
3. **Siapkan database MySQL:**
   Buat database `lms_school_db` (charset `utf8mb4`), lalu impor struktur tabel dari `database/migration/schema.sql`.
4. **Buat akun SuperAdmin awal (opsional, via CLI):**
   ```bash
   php database/seeders/UserSeeder.php <username> <password>
   ```
5. **Jalankan server lokal (terminal 1):**
   ```bash
   php -S localhost:8888 -t public
   ```
6. **Build CSS Tailwind saat mengubah tampilan (terminal 2):**
   ```bash
   npx tailwindcss -i public/assets/css/input.css -o public/assets/css/style.css --watch
   ```

### Perintah Berguna Lainnya
- Cek sintaks PHP: `php -l <path/file.php>`
- Build CSS satu kali (produksi): `npx tailwindcss -i public/assets/css/input.css -o public/assets/css/style.css`
- Ekspor skema DB tanpa data: `mysqldump -u root -p --no-data lms_school_db > database/migration/schema.sql`

---

## Dokumentasi Lanjutan
- [docs/PANDUAN-PENGGUNAAN.md](docs/PANDUAN-PENGGUNAAN.md) — panduan penggunaan lengkap untuk **SuperAdmin**, **Admin**, **Guru**, dan **Siswa** (termasuk alur persiapan semester, pembuatan asesmen, monitoring waktu live, aturan pengawas layar ujian, koreksi manual, dan FAQ).
- [docs/STRUKTUR-KODE.md](docs/STRUKTUR-KODE.md) — panduan membaca kode, penjelasan engine `app/Core/` & middleware, peta lengkap modul, cara menambah fitur baru, serta catatan deployment multi-sekolah.
