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

### Fondasi, Keamanan & UI
- [x] Autentikasi login, rate limiting login, regenerasi ID sesi, dan wajib ganti password (`must_reset_password`)
- [x] Otorisasi berbasis role (`AuthMiddleware`, `RoleMiddleware`) dan proteksi IDOR pada manajemen user, bank soal, asesmen, serta jawaban siswa
- [x] Proteksi CSRF otomatis pada seluruh endpoint mutasi (`CsrfMiddleware` + `csrf_field()` + header `X-CSRF-Token`)
- [x] Perlindungan XSS (`e()` & `js_attr()`), `HttpOnly`/`SameSite=Lax`/`Secure` cookie sesi, sinkronisasi waktu WIT (`+09:00`), dan pencatatan aktivitas sensitif ke `access_logs`
- [x] Validasi upload Excel impor siswa (MIME asli, ekstensi, batas ukuran 5 MB, batas baris)
- [x] Pengalih tema **Mode Gelap / Mode Terang (Dark/Light)** manual dengan anti-FOUC tersimpan di `localStorage`

### Fitur per Peran
- **SuperAdmin**
  - [x] Dashboard statistik riil, manajemen akun Admin, Monitoring Log System (`access_logs`), serta akses penuh seluruh menu Admin
  - [ ] Force Logout User, Restore Deleted Data, Backup & Restore Database
- **Admin**
  - [x] Master data: Tahun Ajaran, Kelas, Mata Pelajaran, Akun Guru, Akun Siswa (+ impor Excel)
  - [x] Penugasan Guru, Rombel Siswa, dan tampilan dasar Rekapitulasi Data
  - [ ] Duplikasi rombel & penugasan antar semester, CRUD Kurikulum/RPP (`lesson_plans`), ekspor laporan
- **Guru**
  - [x] **Bank Soal Lengkap:** 4 tipe soal (`Pilihan Ganda`, `Esai`, `Portofolio`, `Proyek`), CRUD, salin/duplikasi soal, dan penguncian otomatis untuk soal yang sudah dipakai di asesmen `Publish` atau memiliki jawaban siswa
  - [x] **Daftar Asesmen:** buat/ubah/hapus `Draft`, pilih soal dari Bank Soal dengan validasi tipe & bobot poin (`assessment_items.points`), dan `Publish`
  - [x] **Monitoring Ujian:** jam server WIT live, kartu hitung mundur **waktu live tiap asesmen** (4 fase: Belum Dimulai, Berlangsung, Masa Toleransi 5 menit, Waktu Habis), penutupan otomatis submission kedaluwarsa, serta akses lihat jawaban siswa
  - [x] **Koreksi Manual:** penilaian per soal untuk `Esai`/`Portofolio`/`Proyek` + umpan balik guru, otomatis menghitung nilai skala `0–100`
  - [x] **Daftar Nilai & Detail Jawaban Siswa:** rekap nilai per kelas/asesmen serta halaman review detail jawaban & kunci per siswa (PG maupun Non-PG)
  - [ ] Bahan Ajar (`teaching_materials`), Diskusi Materi (`material_discussions`), dan Akses Perencanaan / RPP (`lesson_plans`)
- **Siswa**
  - [x] **Dashboard & Daftar Ujian Aktif:** asesmen `Publish` sesuai kelas aktif (`student_classes`) dengan jadwal server WIT
  - [x] **Mesin Pengerjaan Ujian High-Concurrency:** timer sinkron server, `started_at = NOW()` sekali isi (idempoten), simpan jawaban ringan via `fetch` (`INSERT ... ON DUPLICATE KEY UPDATE` + `Session::writeClose()`), auto-submit dengan jeda acak 0–60 detik, penilaian PG 100% di server, dan tanpa pernah mengirim `correct_answer` ke browser saat ujian
  - [x] **Riwayat Ujian, Lihat Nilai & Detail Pembahasan:** gerbang server ketat (PG tampil setelah `waktu selesai + 5 menit` & `Selesai`; Non-PG tampil setelah `Sudah Dinilai`)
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
