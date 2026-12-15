# Dokumentasi Struktur & Panduan Membaca Kode (`lms_app`)

Dokumen ini menjelaskan cara kerja internal proyek **LMS Asesmen Digital** agar mudah dipelajari, dirawat, dikembangkan ke fitur baru, maupun diadaptasi untuk deployment ke sekolah lain.

---

## 1. Peta Direktori & Tanggung Jawab

| Direktori / File | Tanggung Jawab | Catatan Penting |
|---|---|---|
| `public/index.php` | Gerbang masuk tunggal (*front controller*) | Mengatur timezone WIT, memuat `.env`, header keamanan, global exception handler, lalu memuat `routes/web.php`. |
| `public/.htaccess` | Aturan rewrite Apache | Mematikan directory listing (`Options -Indexes`) dan mengarahkan semua request non-aset ke `index.php`. |
| `public/assets/` | Aset statis publik | Hasil build CSS (`style.css`), Alpine.js (`alpine.min.js`), Remixicon, dan gambar. |
| `routes/web.php` | Daftar seluruh rute URL | Memetakan `METHOD + PATH` → `Controller::method` beserta daftar middleware. |
| `config/` | Konfigurasi global | `App.php` (identitas & env), `Database.php` (baca `$_ENV`), `Auth.php` (sesi & password), `Sidebar.php` (menu tiap role), dan `guides.json` (data panduan penggunaan interaktif). |
| `app/Core/` | Engine MVC custom | Router, Database PDO, Session, Request, Response, Controller dasar, View, Helper, dan fungsi global (`Functions.php`). |
| `app/Middlewares/` | Penyaring keamanan sebelum Controller | `CsrfMiddleware`, `AuthMiddleware`, `RoleMiddleware`. |
| `app/Controllers/` | Pengendali request (tipis) | Validasi input, panggil Service/Model, tulis flash message & `access_logs`, lalu render View atau redirect. **Dilarang ada SQL.** |
| `app/Services/` | Logika bisnis multi-langkah | Autentikasi & rate limit (`AuthService`), impor Excel (`UserService`), ekspor `.xlsx`/`.csv` aman (`ExcelExportService`), upload/download privat (`FileUploadService`), rombel (`StudentclassesService`), bank soal (`QuestionBankService`), siklus asesmen & koreksi (`AssessmentService`), mesin ujian siswa (`ExamService`), paginasi (`PaginationHelper`), manajemen sesi (`SessionManagerService`), dan backup DB PDO murni (`DatabaseBackupService`). |
| `app/Models/` | Satu-satunya lapisan query SQL | Seluruh akses tabel MySQL menggunakan PDO prepared statements (`?` atau `:param`). |
| `app/View/` | Template antarmuka (HTML + Alpine.js) | Hanya menampilkan data. Semua output wajib di-escape (`e()` / `js_attr()`). Nama file memakai `kebab-case.php`. |
| `database/migration/` | Skema & migrasi DB | `schema.sql` (`--no-data`) dan file migrasi bernomor (`YYYY_MM_DD_NNN_deskripsi.sql`). |
| `storage/` | Penyimpanan privat di luar web root | `storage/logs/app.log`, `storage/sessions/`, `storage/cache/login_attempts/`, `storage/uploads/{materials,lesson_plans}/`, dan `storage/backups/`. |

---

## 2. Alur Eksekusi Request (Dari Browser ke Layar)

Setiap request HTTP selalu melewati urutan berikut:

```text
1. public/index.php
   ├── date_default_timezone_set('Asia/Jayapura')
   ├── autoload Composer (PSR-4 App\ & Config\ + app/Core/Functions.php)
   ├── muat .env (Dotenv::safeLoad)
   ├── pasang header keamanan & set_exception_handler (log ke storage/logs/app.log)
   └── require routes/web.php

2. routes/web.php → Router::add(...) → Router::run()
   ├── Router::currentPath() membaca PATH_INFO atau REQUEST_URI (kompatibel php -S, Nginx, Apache)
   ├── Cocokkan regex #^<path>$# + HTTP method (405 jika path cocok tapi method salah, 404 jika tidak cocok)
   ├── Jika method POST/PUT/PATCH/DELETE → otomatis jalankan CsrfMiddleware::before()
   ├── Jalankan setiap middleware rute berurutan:
   │   ├── AuthMiddleware::before()  → cek login + paksa ke /reset-password jika must_reset_password = 1
   │   └── RoleMiddleware::before()  → cek in_array($role, $allowedRoles, true) → 403 jika ditolak
   └── Instansiasi Controller dan panggil method($arg1, $arg2, ...)

3. Controller
   ├── Baca input via $this->request->postString() / postInt() / post()
   ├── Panggil Service atau Model (Database::getConnection() otomatis SET time_zone = '+09:00')
   ├── Catat aktivitas sensitif via AccessLogModel::record()
   └── Redirect (dengan Session::setFlash) ATAU $this->renderDashboard('folder/nama-view', $data)

4. View::render()
   ├── extract($data, EXTR_SKIP)
   └── require app/View/<view>.php (header → sidebar → navbar + flash banner → konten → footer)
```

---

## 3. Penjelasan Kelas Inti (`app/Core/` & `app/Middlewares/`)

### `app/Core/`
- **`Database.php`**: Singleton PDO MySQL (`charset=utf8mb4`, `ATTR_ERRMODE => EXCEPTION`, `ATTR_EMULATE_PREPARES => false`) dan langsung mengeksekusi `SET time_zone = '+09:00'` agar `NOW()` MySQL selalu sinkron dengan WIT.
- **`Router.php`**: Menyimpan dan mencocokkan rute. Menggunakan regex parameter `([0-9]+)` untuk ID numerik. Menjalankan `CsrfMiddleware` otomatis untuk seluruh method yang mengubah state.
- **`Session.php`**:
  - Menyimpan file sesi secara aman di `storage/sessions/` (`0700`), bukan direktori publik/temp luar proyek.
  - Menyetel cookie `HttpOnly`, `SameSite=Lax`, dan `Secure` otomatis saat HTTPS/reverse proxy.
  - Menyediakan `start()`, `regenerate()` (cegah *session fixation*), `writeClose()` (penting untuk *high concurrency* ujian), `set()`/`get()`, `setFlash()`/`getFlash()`, serta `csrfToken()`/`verifyCsrf()`.
- **`Request.php`**: Helper pembaca input `post()`, `postString()`, `postInt()`, `get()`, `header()`, `method()`, dan `isAjax()`. Input disimpan apa adanya (**tidak** di-`htmlspecialchars` saat masuk agar simbol pada password/soal tidak rusak).
- **`Response.php`**: `setStatusCode()` dan `json()` (`application/json; charset=utf-8`).
- **`Controller.php`**: Kelas abstrak induk semua controller; menyediakan `$this->request`, `$this->response`, `view()`, `redirect()`, `renderDashboard()`, dan `renderPage()`.
- **`View.php`**: Memuat file dari `app/View/` dengan pengecekan `is_file()` dan `extract($data, EXTR_SKIP)`.
- **`Helper.php`**: `baseUrl()` (validasi header `Host` & deteksi HTTPS proxy), `redirect()` (cegah *open redirect* ke domain eksternal), `formatRupiah()`, dan `jsonFormat()`.

### Fungsi Helper Global (`app/Core/Functions.php`)
Selalu tersedia di seluruh Controller dan View karena di-autoload lewat `composer.json`:
- `base_url(string $path = '')` — membangun URL absolut aplikasi.
- `get_flash(string $key)` — membaca lalu menghapus flash message satu kali pakai.
- `e(mixed $value)` — **wajib dipakai** untuk mencetak data ke HTML (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
- `js_attr(mixed $value)` — **wajib dipakai** untuk menyisipkan data PHP ke dalam atribut Alpine.js (`x-show`, `@click`) agar aman dari Stored XSS dan karakter kutip/baris baru.
- `csrf_token()` & `csrf_field()` — menghasilkan token dan `<input type="hidden" name="_csrf_token" ...>` untuk seluruh form `POST`.
- `dd(mixed $data)` — helper debug lokal (otomatis nonaktif saat `APP_ENV=production`).

### `app/Middlewares/`
- **`CsrfMiddleware.php`**: Memvalidasi `_csrf_token` dari body POST atau header `X-CSRF-Token` (mengembalikan HTTP `419` bila tidak valid).
- **`AuthMiddleware.php`**: Memastikan sesi login aktif (jika tidak, redirect ke `/login`), serta mengarahkan paksa pengguna dengan `must_reset_password = 1` ke `/reset-password`.
- **`RoleMiddleware.php`**: Memvalidasi role sesi terhadap daftar role yang diizinkan pada rute (mengembalikan HTTP `403` jika tidak cocok).

---

## 4. Peta Modul Saat Ini (Route → Controller → Service/Model → View)

| Role | Prefix URL | Controller | Service / Model Utama | View (`app/View/`) |
|---|---|---|---|---|
| **Publik / Auth** | `/`, `/login`, `/reset-password`, `/logout` | `Auth\AuthController` | `AuthService`, `UserModel`, `AccessLogModel` | `auth/login.php`, `auth/reset-password.php` |
| **Panduan (Admin/Guru/Siswa)** | `/panduan` | `Auth\GuideController` | `config/guides.json` *(ditolak 403 untuk SuperAdmin)* | `layouts/panduan.php` |
| **SuperAdmin** | `/administrator/dashboard`, `/user/admin`, `/logs` | `SuperAdmin\SuperAdminDashboardController` | `UserModel`, `AccessLogModel`, `AcademicyearsModel`, `SubjectModel` | `superadmin/dashboard.php`, `user-admin.php`, `logs.php` |
| **SuperAdmin** | `/administrator/logout-force`, `/restore`, `/backup` | `SuperAdmin\SuperAdminMaintenanceController` | `SessionManagerService`, `RestoreDataModel`, `DatabaseBackupService`, `AccessLogModel` | `superadmin/force-logout.php`, `restore-data.php`, `backup.php` |
| **Admin & SuperAdmin** | `/admin/dashboard` | `Admin\AdminDashboardController` | `UserModel`, `ClassroomModel`, `SubjectModel`, `AcademicyearsModel`, `TeacherassignmentsModel`, `AssessmentsModel` | `admin/dashboard.php` |
| **Admin & SuperAdmin** | `/admin/guru`, `/admin/siswa` (+ `/import`) | `Admin\AdminGuruController`, `AdminSiswaController` | `UserModel`, `UserService`, `AccessLogModel` | `admin/guru.php`, `admin/siswa.php` |
| **Admin & SuperAdmin** | `/admin/kelas`, `/tahun-ajaran`, `/mata-pelajaran` | `AdminClassroomController`, `AdminAcademicyearsController`, `AdminSubjectController` | `ClassroomModel`, `AcademicyearsModel`, `SubjectModel`, `AccessLogModel` | `admin/kelas.php`, `tahun-ajaran.php`, `mata-pelajaran.php` |
| **Admin & SuperAdmin** | `/admin/penugasan-guru` (+ `/duplicate`), `/rombel-siswa` (+ `/duplicate`) | `AdminTeacherassignmentsController`, `AdminStudentclassesController` | `TeacherassignmentsModel`, `StudentclassesModel`, `StudentclassesService` | `admin/penugasan-guru.php`, `rombel-siswa.php`, `rombel-siswa-kelas.php` |
| **Admin & SuperAdmin** | `/admin/kurikulum-rpp` (+ `/store`, `/{id}/download`, `/delete/{id}`) | `Admin\AdminLessonplanController` | `LessonPlanModel`, `FileUploadService`, `SubjectModel`, `AcademicyearsModel`, `AccessLogModel` | `admin/kurikulum-rpp.php` |
| **Admin & SuperAdmin** | `/admin/rekap-data` (+ `/export`) | `Admin\AdminRecapController` | `StudentclassesModel`, `ExcelExportService`, `ClassroomModel`, `SubjectModel`, `AcademicyearsModel`, `UserModel`, `AccessLogModel` | `admin/rekap-data.php` |
| **Guru** | `/guru/dashboard` | `Guru\GuruDashboardController` | `AssessmentsModel`, `QuestionBankModel`, `TeachingMaterialModel`, `AssessmentSubmissionModel`, `AcademicyearsModel` | `guru/dashboard.php` |
| **Guru** | `/guru/bahan-ajar` (+ `/store`, `/{id}`, `/update/{id}`, `/status/{id}`, `/delete/{id}`, `/{id}/download`, `/{id}/comment`), `/diskusi-materi`, `/akses-perencanaan` (+ `/{id}/download`) | `Guru\GuruMaterialController` | `TeachingMaterialModel`, `MaterialDiscussionModel`, `LessonPlanModel`, `FileUploadService`, `AssessmentsModel`, `AccessLogModel` | `guru/bahan-ajar.php`, `bahan-ajar-detail.php`, `diskusi-materi.php`, `akses-perencanaan.php` |
| **Guru** | `/guru/bank-soal` (+ `/ay/{id}`, `/subject/...`, `/store`, `/update/{id}`, `/duplicate/{id}`, `/delete/{id}`) | `Guru\GuruBanksoalController` | `QuestionBankService`, `QuestionBankModel`, `TeacherassignmentsModel`, `AccessLogModel` | `guru/bank-soal.php`, `guru/bank-soal-detail.php` |
| **Guru** | `/guru/daftar-asesmen` (+ `/store`, `/update/{id}`, `/publish/{id}`, `/delete/{id}`, `/soal/{id}...`), `/monitoring-ujian`, `/koreksi-manual`, `/daftar-nilai` (+ `/{id}/export`), `/jawaban-siswa/{id}` | `Guru\GuruAssessmentController` | `AssessmentService`, `ExcelExportService`, `AssessmentsModel`, `AssessmentItemModel`, `AssessmentSubmissionModel`, `StudentAnswerModel`, `QuestionBankModel`, `AccessLogModel` | `guru/daftar-asesmen.php`, `asesmen-soal.php`, `monitoring-ujian.php`, `koreksi-manual.php`, `daftar-nilai.php`, `jawaban-siswa.php` |
| **Siswa** | `/siswa/dashboard` | `Siswa\SiswaDashboardController` | `StudentclassesModel`, `AcademicyearsModel`, `ExamService`, `TeachingMaterialModel`, `MaterialDiscussionModel` | `siswa/dashboard.php` |
| **Siswa** | `/siswa/materi` (+ `/{id}`, `/{id}/download`, `/{id}/comment`), `/diskusi` (+ `/delete/{id}`) | `Siswa\SiswaMaterialController` | `TeachingMaterialModel`, `MaterialDiscussionModel`, `FileUploadService`, `StudentclassesModel`, `AcademicyearsModel` | `siswa/materi.php`, `materi-detail.php`, `diskusi.php` |
| **Siswa** | `/siswa/assessment` (+ `/{id}`, `/{id}/answer`, `/{id}/violation`, `/{id}/submit`), `/riwayat`, `/nilai`, `/hasil/{id}` | `Siswa\SiswaExamController` | `ExamService`, `AssessmentsModel`, `AssessmentItemModel`, `AssessmentSubmissionModel`, `StudentAnswerModel`, `AccessLogModel`, `AcademicyearsModel` | `siswa/assessment.php`, `kerjakan-ujian.php`, `riwayat.php`, `nilai.php`, `hasil-ujian.php` |

---

## 4.1 Arsitektur Mesin Ujian (*High Concurrency*), Paginasi & Tema Dark/Light

### Mesin Ujian & Pengawas Fokus (`ExamService`, `AssessmentService`, `SiswaExamController`)
- **Satu Sumber Waktu Server:** seluruh jadwal, `started_at`, `submitted_at`, `graded_at`, hitung mundur ujian siswa, dan **Waktu Live** + filter waktu (`?scope=` & `?ay=`) pada Monitoring & Daftar Asesmen Guru dihitung dari `NOW()`/`CURDATE()` MySQL (WIT `+09:00`). Waktu selesai asesmen selalu `DATE_ADD(start_time, INTERVAL duration_minutes MINUTE)` dengan toleransi jaringan tunggal `AssessmentsModel::EXAM_TOLERANCE_MINUTES = 5`.
- **Tanpa Session Lock & N+1:** soal + opsi ujian siswa diambil dalam **satu query JOIN** (`AssessmentItemModel::getQuestionsForStudentExam`) yang **tidak pernah memilih `correct_answer`**. Endpoint `POST /siswa/assessment/{id}/answer` dan `POST /siswa/assessment/{id}/violation` langsung memanggil `Session::writeClose()` agar request paralel tidak saling mengunci sesi.
- **Mode Layar Penuh & Pengawas Fokus:** `kerjakan-ujian.php` menutup soal dengan Gerbang Layar Penuh dan memantau `fullscreenchange`, `visibilitychange`, dan `window.blur` (dengan cooldown 2 detik). Setiap pelanggaran dicatat di server (`access_logs` dengan pola `EXAM_VIOLATION:sub={id}:...`); batas peringatan adalah `ExamService::MAX_VIOLATION_WARNINGS = 2`, dan pelanggaran ke-3 langsung memicu `submitExam()` otomatis di server.
- **Idempoten & Anti-Thundering Herd:** `started_at` diisi sekali (`WHERE started_at IS NULL`); auto-submit JS saat waktu habis memakai jeda acak **0–60 detik**; penutupan siswa *offline* (`closeExpiredById`) dan submit manual bersifat idempoten sehingga penilaian PG hanya berjalan sekali.
- **Gerbang Tampil Hasil (`ExamService::canStudentViewResult`):** untuk Pilihan Ganda hasil & kunci jawaban baru boleh dibuka siswa setelah `NOW() > end_time + 5 menit` dan status `Selesai`; untuk Esai/Portofolio/Proyek baru boleh dibuka setelah status `Sudah Dinilai`.

### Paginasi Server-Side, Upload/Ekspor Aman & Pengerasan Keamanan Produksi
- **Paginasi Bersama (`PaginationHelper` + `layouts/pagination.php`):** seluruh halaman daftar besar (117 rute aktif, 44 menu sidebar) dibatasi `10–15` baris per halaman dengan `LIMIT ? OFFSET ?`, pencarian/filter server-side (`?q=`, `?ay=`, `?scope=`, `?status=`, `?level=`, `?type=`, `?tab=`), dan statistik kartu menggunakan query agregasi SQL.
- **Unggah/Unduh Privat & Ekspor Aman:** `FileUploadService` menyimpan lampiran materi & RPP dengan nama acak di `storage/uploads/` (di luar `public/`), memvalidasi MIME asli (`finfo`), dan menolak *path traversal*; `ExcelExportService` menyanitasi setiap sel (`=`, `+`, `-`, `@`) untuk mencegah *Excel Formula Injection*; `DatabaseBackupService` membuat snapshot `.sql` ke `storage/backups/` menggunakan PDO murni tanpa `exec()`.
- **Pengerasan Pra-Deploy:** `Helper::baseUrl()` memprioritaskan `APP_URL` di produksi (anti Host Header Injection); `public/index.php` mengirim CSP ketat `'self'`, `Cache-Control: no-store`, `Permissions-Policy`, dan HSTS saat HTTPS; `AuthService` memakai *dummy bcrypt hash* (anti timing enumeration) dan rate limit berlapis per akun+IP (`5x/5m`) serta per IP (`25x/5m`); seluruh konfirmasi berbahaya memakai modal Alpine.js (0 inline `onsubmit`).

### Pengalih Tema Dark/Light Manual & Aset Same-Origin
- `public/assets/css/input.css` mendefinisikan `@custom-variant dark (&:where(.dark, .dark *));` untuk Tailwind CSS v4.
- `app/View/layouts/header.php` & `cooming-soon.php` memuat skrip anti-FOUC (dibungkus `try/catch` untuk `localStorage`), favicon `logo-tutwuri.png`, `alpine.min.js` dengan atribut `defer`, serta path aset *same-origin* dengan cache-busting `?v=<filemtime>`.

---

## 5. Panduan Menambah Fitur Baru

Setiap menambah fitur baru, ikuti urutan 5 langkah ini agar arsitektur dan keamanan tetap terjaga:

1. **Daftarkan menu & rute:**
   - Tambahkan item menu (jika perlu) di `config/Sidebar.php`.
   - Tambahkan rute di `routes/web.php` lengkap dengan `[AuthMiddleware::class, RoleMiddleware::class . ':...']`.
   - Gunakan `GET` **hanya** untuk membaca halaman/data; semua aksi tambah/ubah/hapus **wajib `POST`** dengan regex ID `([0-9]+)`.
2. **Buat query di `app/Models/`:**
   - Wajib gunakan prepared statements (`?` atau `:param`).
   - Wajib sertakan `is_deleted = 0` pada tabel yang memiliki soft delete (`users`, `classrooms`, `subjects`, `academic_years`, `question_bank`), termasuk saat di-`JOIN`.
   - Jangan pernah mengambil kolom `users.password` kecuali pada query login.
3. **Pisahkan logika kompleks di `app/Services/`:**
   - Transaksi multi-tabel, penilaian, validasi kepemilikan (cegah IDOR), atau pemrosesan file diletakkan di Service.
4. **Buat Controller tipis di `app/Controllers/<Role>/`:**
   - Baca input melalui `$this->request`, cek kepemilikan data (IDOR), panggil Service/Model, catat aksi sensitif ke `AccessLogModel`, set `Session::setFlash(...)`, lalu redirect atau `renderDashboard(...)`.
5. **Buat View di `app/View/<role>/<nama-halaman>.php`:**
   - Cetak semua data teks dengan `<?= e($var) ?>`.
   - Sisipkan data ke atribut Alpine.js (`x-show`, `@click`, `x-data`) dengan `<?= js_attr($var) ?>` (**dilarang** memakai `addslashes()`).
   - Sertakan `<?= csrf_field() ?>` di dalam setiap `<form method="POST">`.
   - Jika memakai kelas Tailwind baru, jalankan build CSS (`npx tailwindcss -i public/assets/css/input.css -o public/assets/css/style.css`).

---

## 6. Prinsip Keamanan & Kesiapan Multi-Sekolah / Publikasi GitHub

Karena proyek ini dirancang agar dapat dijual/di-deploy ke lebih dari satu sekolah dan berpotensi dibuka ke publik di GitHub:

1. **Pisahkan Data & Konfigurasi Sekolah dari Kode:**
   - Semua kredensial database, nama aplikasi, dan URL disimpan di `.env` (sudah masuk `.gitignore`).
   - Di tahap penyempurnaan produk (white-label), nama sekolah, logo, dan zona waktu pada tampilan (`sidebar.php`, `navbar.php`, `login.php`, `cooming-soon.php`) sebaiknya dibaca dari `config/App.php` / `.env` agar mengganti identitas sekolah tidak perlu mengedit file view satu per satu.
2. **Lindungi Privasi Data Siswa & Guru:**
   - **Jangan pernah** meng-commit `.env`, file dump SQL yang berisi `INSERT` data nyata, maupun isi folder `storage/`.
   - Gunakan `mysqldump --no-data` setiap kali memperbarui `database/migration/schema.sql`.
3. **Verifikasi Sebelum Rilis/Deploy:**
   - Pastikan `APP_ENV=production` pada `.env` server produksi agar stack trace dan `dd()` nonaktif.
   - Jalankan `php -l` untuk setiap file PHP yang diubah dan pastikan folder `storage/` memiliki izin tulis PHP-FPM namun tidak dapat diakses langsung lewat web server.
   - Jika repositori kelak diubah menjadi publik di GitHub, tambahkan file `LICENSE` sesuai model bisnis (mis. lisensi komersial atau open-source) dan pastikan riwayat commit bebas kredensial/data sekolah klien.
