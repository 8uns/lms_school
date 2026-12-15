# Panduan Penggunaan LMS & Asesmen Digital SMP Negeri 1 Halmahera Barat

Dokumen ini merupakan panduan resmi penggunaan fitur-fitur yang **sudah aktif** pada aplikasi **LMS Asesmen Digital SMP Negeri 1 Halmahera Barat** untuk seluruh peran: **SuperAdmin**, **Admin (Tata Usaha/Operator)**, **Guru**, dan **Siswa**.

- **Zona Waktu Sistem:** Seluruh jadwal ujian dan pencatatan waktu menggunakan **WIT (`Asia/Jayapura`, UTC+9)** dari server (tidak bergantung pada jam perangkat pengguna).
- **Perangkat yang Disarankan:** Browser modern terbaru (Google Chrome, Microsoft Edge, Mozilla Firefox, atau Safari) di laptop, komputer sekolah, maupun ponsel pintar.

---

## 1. Panduan Umum (Semua Pengguna)

### 1.1 Masuk (Login)
1. Buka alamat aplikasi LMS di browser (otomatis diarahkan ke halaman `/login`).
2. Masukkan **Username** dan **Password** yang diberikan oleh Admin/Operator sekolah:
   - **Siswa:** Username menggunakan **NISN**.
   - **Guru / Admin:** Username menggunakan nama pendek akun yang terdaftar.
3. Klik tombol **Sign In**.
4. **Keamanan Login:** Jika salah memasukkan username/password sebanyak **5 kali berturut-turut**, akun pada perangkat tersebut akan dikunci sementara selama **5 menit** untuk mencegah percobaan pembobolan.

### 1.2 Wajib Ganti Password (Login Pertama Kali / Setelah Reset)
- Akun baru atau akun yang baru di-reset password-nya oleh Admin wajib mengganti password terlebih dahulu sebelum dapat membuka menu lain.
- Syarat password baru:
  - Minimal **6 karakter** (maksimal 128 karakter).
  - Mengandung minimal **1 huruf besar (`A–Z`)**.
  - Mengandung minimal **1 angka (`0–9`)**.
  - Mengandung minimal **1 simbol** (contoh: `@`, `#`, `!`, `_`, `.`).
- Setelah password baru disimpan, sistem otomatis mengeluarkan sesi lama dan meminta Anda login ulang menggunakan password baru.

### 1.3 Mengganti Tema Gelap / Terang, Pencarian & Paginasi
- Klik tombol **ikon Bulan / Matahari** di pojok kanan atas (tersedia di halaman Login, Navbar Dashboard, dan Header Lembar Ujian). Pilihan tema tersimpan otomatis di browser Anda.
- Seluruh daftar data besar dibatasi **10–15 baris per halaman** dengan navigasi paginasi di bagian bawah tabel. Gunakan kotak pencarian lalu klik **Cari** untuk mencari ke seluruh data di server.
- Untuk peran **Admin**, **Guru**, dan **Siswa**, panduan ini juga tersedia langsung di dalam aplikasi melalui menu **Bantuan → Panduan Penggunaan** (`/panduan`) di sidebar maupun dropdown profil kanan atas.

### 1.4 Keluar (Logout)
- Klik ikon profil di pojok kanan atas navbar, lalu pilih **Keluar**.
- Biasakan selalu klik **Keluar** terutama bila menggunakan komputer lab sekolah bersama.

---

## 2. Panduan SuperAdmin

SuperAdmin memiliki kendali penuh atas pengelolaan akun Admin, audit aktivitas sistem, serta berhak mengakses seluruh menu operasional **Admin**.

### 2.1 Dashboard SuperAdmin (`/administrator/dashboard`)
- Menampilkan Tahun Ajaran aktif, jumlah total Admin, Guru, Siswa aktif, aktivitas log hari ini, 10 riwayat log terbaru, statistik data terhapus (*soft delete*), dan informasi server database.
- Dilengkapi **Akses Pintas Modul** untuk melompat cepat ke Kelola Admin, Log Monitoring, Panel Akademik, dan Tahun Ajaran.

### 2.2 Kelola Akun Admin (`/administrator/user/admin`)
- **Tambah Akun:** Klik **Tambah Akun**, isi Username, Nama Lengkap, Role (`SuperAdmin` / `Admin`), dan Password awal.
- **Ubah Data:** Klik tombol **Ubah** pada baris akun untuk memperbarui nama, username, atau role.
- **Ubah Password:** Klik tombol **Password**, masukkan password baru dan konfirmasinya.
- **Hapus Akun:** Klik tombol **Hapus** (menghapus secara lunak / *soft delete*).

### 2.3 Monitoring Log System (`/administrator/logs`)
- Menampilkan riwayat aktivitas sensitif sistem (`access_logs`), seperti login berhasil/gagal, ganti password, publikasi asesmen, perubahan nilai, hapus data, serta catatan pelanggaran fokus ujian siswa (`EXAM_VIOLATION` & `EXAM_FORCE_SUBMIT`).
- Gunakan kotak **Cari** (nama/aktivitas/IP) dan dropdown **Filter Level** (`Info`, `Warning`, `Danger/Error`), lalu klik **Detail** untuk melihat payload lengkap (termasuk User-Agent perangkat).

### 2.4 Force Logout User (`/administrator/logout-force`)
- Menampilkan daftar seluruh sesi pengguna yang sedang login aktif (beserta jumlah per role: Siswa, Guru, Admin, SuperAdmin) tanpa mengekspos ID sesi mentah.
- Tersedia tombol darurat untuk mengakhiri sesi **Semua Pengguna Lain (Kecuali Saya)**, **Logout Semua Siswa**, **Logout Semua Guru**, maupun **Keluarkan** pada satu pengguna tertentu.

### 2.5 Restore Deleted Data (`/administrator/restore`)
- Menampilkan data yang terhapus lunak (*soft delete*) dalam 4 tab: **Pengguna**, **Kelas**, **Mata Pelajaran**, dan **Tahun Ajaran** (terpaginasi 15 data/halaman + pencarian).
- Klik **Pulihkan** untuk mengaktifkan kembali data tersebut (khusus Tahun Ajaran dipulihkan dalam status non-aktif agar tidak bentrok dengan periode berjalan).

### 2.6 Backup & Restore Database (`/administrator/backup`)
- Klik **Buat Backup Baru (.sql)** untuk membuat snapshot database penuh secara aman ke folder privat server (`storage/backups/`).
- Tersedia daftar file backup beserta tombol **Unduh** dan **Hapus**. Simpan salinan backup di tempat aman/terenkripsi; proses *restore* database penuh disarankan dilakukan melalui MySQL CLI server (`mysql -u root -p lms_school_db < nama_file.sql`).

---

## 3. Panduan Admin (Tata Usaha / Operator)

Admin bertugas menyiapkan seluruh data akademik pada awal setiap semester. **Ikuti urutan langkah di bawah ini** agar data saling terhubung dengan benar:

### Langkah 1 — Tahun Ajaran (`/admin/tahun-ajaran`)
> **Penting:** Di sistem ini, **1 baris Tahun Ajaran mewakili 1 Semester** (contoh: `2025 / 2026` semester `Ganjil` dan `2025 / 2026` semester `Genap` adalah dua baris berbeda).
1. Tambahkan periode baru (Nama Tahun + Semester `Ganjil`/`Genap`).
2. Aktifkan tepat **satu** periode semester berjalan (sistem otomatis menonaktifkan periode lama saat periode baru diaktifkan).

### Langkah 2 — Master Kelas & Mata Pelajaran (`/admin/kelas`, `/admin/mata-pelajaran`)
- Kelola daftar master kelas (contoh: `VII A`, `VII B`, ..., `IX F`) pada menu **Kelas**.
- Kelola daftar mata pelajaran sekolah pada menu **Mata Pelajaran**.

### Langkah 3 — Kelola Akun Guru & Siswa (`/admin/guru`, `/admin/siswa`)
- **Akun Guru:** Tambah manual, edit, hapus lunak, atau **Reset Password** (mengembalikan password guru menjadi sama dengan username dan memaksa ganti password saat login berikutnya).
- **Akun Siswa:**
  - Dapat ditambah satu per satu (Username = **NISN**) atau secara massal melalui tombol **Impor Excel** (`.xlsx` / `.xls`, ukuran maksimal 5 MB).
  - Akun baru hasil impor otomatis memiliki status wajib ganti password saat login pertama kali.

### Langkah 4 — Susun Rombel Siswa (`/admin/rombel-siswa`)
1. Pilih periode **Tahun Ajaran / Semester** yang ingin diatur.
2. Pilih kelas tujuan lalu tambahkan siswa ke kelas tersebut (satu siswa hanya bisa masuk ke **1 kelas** pada semester yang sama), atau gunakan tombol **Duplikasi Semester** untuk menyalin seluruh rombel aktif dari semester sebelumnya tanpa membuat duplikat.
3. Klik kelas untuk melihat daftar siswa terdaftar dan menghapus keanggotaan bila siswa pindah kelas.

### Langkah 5 — Susun Penugasan Guru (`/admin/penugasan-guru`)
- Tentukan guru mana mengajar **Mata Pelajaran** apa di **Kelas** mana pada **Semester** aktif.
- Saat pergantian semester, klik tombol **Duplikasi** untuk menyalin seluruh penugasan aktif dari semester sebelumnya secara cepat.
- Penugasan ini menjadi dasar agar Guru dapat membuat **Bahan Ajar**, **Bank Soal**, dan **Asesmen** untuk kelas tersebut.

### Langkah 6 — Kelola Kurikulum / RPP (`/admin/kurikulum-rpp`)
- Klik **Unggah Dokumen RPP**, pilih Semester, Mata Pelajaran, dan lampirkan dokumen `PDF`, `DOC`, atau `DOCX` (maks. 10 MB).
- Dokumen tersimpan di folder privat server dan otomatis hanya dapat diunduh oleh guru yang mengampu mata pelajaran tersebut pada semester terkait.

### Langkah 7 — Rekapitulasi Data & Ekspor Excel / CSV (`/admin/rekap-data`)
- Pantau total siswa per tingkat (`VII`, `VIII`, `IX`) serta sebaran per kelas untuk setiap semester.
- Saring berdasarkan Semester, Kelas, atau pencarian nama/NISN (paginasi 15 data/halaman), lalu klik **Ekspor Excel (.xlsx)** atau **Ekspor CSV** untuk mengunduh laporan.

---

## 4. Panduan Guru

Seluruh fitur evaluasi dan ujian Guru sudah aktif penuh. Guru hanya dapat melihat dan mengelola soal, asesmen, serta nilai pada kelas dan mata pelajaran yang ditugaskan kepadanya.

### 4.1 Dashboard Guru (`/guru/dashboard`)
- Menampilkan periode semester aktif, jumlah kelas diampu, total soal di bank soal, jumlah jawaban esai/proyek yang menunggu koreksi manual, serta akses cepat ke menu utama.

### 4.2 Bank Soal (`/guru/bank-soal`)
1. Pilih semester (default semester aktif), lalu klik kartu **Mata Pelajaran & Kelas** yang ingin dikelola.
2. **Tambah Soal:** Tersedia 4 tipe soal:
   - **Pilihan Ganda:** Isi teks soal, opsi `A`–`D` (opsi `E` opsional), dan pilih **Kunci Jawaban**.
   - **Esai**, **Portofolio**, dan **Proyek:** Isi teks instruksi/pertanyaan (dinilai secara manual).
3. **Filter, Ubah, Salin, & Hapus Soal:**
   - Gunakan filter tipe soal dan pencarian teks untuk menemukan soal cepat.
   - **Proteksi Penguncian Otomatis:** Soal yang sudah dipakai pada asesmen berstatus **Publish** atau sudah memiliki jawaban siswa otomatis berstatus **Terkunci** (tidak dapat diubah/dihapus agar nilai siswa tidak rusak). Gunakan tombol **Salin** untuk membuat duplikat soal baru yang bisa diedit bebas.

### 4.3 Daftar Asesmen & Kelola Butir Soal (`/guru/daftar-asesmen`)
1. Klik **Buat Asesmen**, pilih **Penugasan (Mapel & Kelas)** pada semester aktif, isi **Judul**, **Tipe** (`Awal`, `Formatif`, `Sumatif`), **Kategori** (`Pilihan Ganda`, `Esai`, `Portofolio`, `Proyek`), **Waktu Mulai (WIT)**, dan **Durasi (menit)**.
2. Asesmen baru tersimpan sebagai **Draft** dan otomatis membuka halaman **Kelola Soal Asesmen** (`/guru/daftar-asesmen/soal/{id}`):
   - Centang soal dari Bank Soal yang bertipe sama dengan kategori asesmen (soal duplikat dicegah otomatis).
   - Atur **Bobot Poin** per soal sesuai kebutuhan (default `1.00`). Nilai akhir siswa otomatis dikonversi ke **skala 0–100** dengan rumus `(Total Poin Diperoleh ÷ Total Bobot Poin) × 100`.
3. Selama masih **Draft**, guru bebas mengedit jadwal/durasi, menambah/menghapus soal, atau menghapus asesmen.
4. Klik **Publish Asesmen** bila sudah siap (syarat: jadwal mulai terisi, durasi > 0 menit, dan minimal ada 1 soal). Setelah **Publish**, asesmen langsung muncul pada daftar ujian siswa di kelas tersebut.
5. **Filter & Riwayat Semester:** gunakan dropdown **T.A.** untuk melihat riwayat asesmen semester tahun-tahun sebelumnya, tab waktu (**Semua**, **Sedang Berlangsung**, **Hari Ini**, **Akan Datang**, **Selesai**), filter **Draft/Publish**, pencarian, serta paginasi 12 data/halaman (urutan prioritas: sedang berlangsung & Draft terbaru di halaman 1).

### 4.4 Monitoring Ujian (`/guru/monitoring-ujian`)
- **Jam Server Live (WIT):** Ditampilkan berdetak di bagian atas halaman.
- **Filter Periode & Tab Prioritas Waktu:**
  - Secara *default* pada semester aktif, halaman menampilkan tab **Prioritas (Berlangsung / Hari Ini)** agar guru langsung fokus pada ujian hari ini. Tersedia pula tab **Sedang Berlangsung**, **Hari Ini**, dan **Semua Semester Ini**.
  - Gunakan dropdown **T.A.** di kanan atas untuk beralih ke semester/tahun ajaran sebelumnya guna melihat riwayat asesmen dan jawaban siswa tahun-tahun lalu.
- **Kartu Waktu Live Setiap Asesmen:** Menampilkan status dan hitung mundur waktu berjalan setiap asesmen `Publish` secara langsung dalam 4 fase:
  1. **Belum Dimulai** — hitung mundur menuju jadwal mulai.
  2. **Sedang Berlangsung** — sisa waktu ujian (otomatis merah bila sisa ≤ 5 menit).
  3. **Masa Toleransi (5 Menit)** — jendela toleransi pengiriman otomatis bagi siswa yang waktunya baru habis.
  4. **Waktu Habis** — seluruh pengerjaan ditutup; siswa yang *offline* otomatis ditutup dan dinilai oleh server saat halaman dimuat.
- **Tabel Peserta (15 baris/halaman):** Menampilkan status pengerjaan (`Belum Dikerjakan`, `Sedang Mengerjakan`, `Selesai`, `Sudah Dinilai`), **Waktu Live**, kolom **Pelanggaran** fokus/layar (`0`, `1/2`, `2/2`, atau `3 (Auto-Selesai)`), waktu mulai & kumpul, nilai sementara/akhir, serta tombol **Lihat Jawaban**.
- Gunakan dropdown **Pilih Asesmen** (atau klik **Fokus Kelas Ini** pada kartu) untuk memantau satu asesmen tertentu, dan klik **Muat Ulang** untuk menyegarkan status peserta terbaru.

### 4.5 Koreksi Manual (`/guru/koreksi-manual`)
- Khusus untuk asesmen kategori **Esai**, **Portofolio**, dan **Proyek**.
- Panel kiri menampilkan antrean siswa yang sudah mengumpulkan (**Perlu Koreksi** berada di urutan teratas).
- Pilih siswa → baca jawaban tiap soal → masukkan **Poin Diperoleh** (`0` hingga bobot maksimal soal) dan **Catatan / Umpan Balik** (opsional) → klik **Simpan Nilai & Tandai Sudah Dinilai**.
- Sistem otomatis menghitung nilai akhir skala `0–100`, mengubah status menjadi **Sudah Dinilai**, dan membuka hasil nilai tersebut agar dapat dilihat siswa.

### 4.6 Daftar Nilai & Detail Jawaban Siswa (`/guru/daftar-nilai`)
- Menampilkan ringkasan seluruh asesmen `Publish` (jumlah siswa dinilai, rata-rata, nilai tertinggi, dan nilai terendah).
- Klik **Lihat Siswa** untuk melihat tabel nilai seluruh siswa pada kelas tersebut:
  - Untuk **Pilihan Ganda**, status `Selesai` sudah langsung dihitung sebagai nilai akhir oleh server.
  - Klik **Lihat Jawaban** (`/guru/jawaban-siswa/{submission_id}`) pada baris siswa mana pun (baik Pilihan Ganda maupun Esai/Portofolio/Proyek) untuk memeriksa jawaban per soal, sorotan **Jawaban Siswa vs Kunci Jawaban**, status *Benar/Salah/Tidak Dijawab*, poin per soal, dan catatan umpan balik.
  - Klik **Ekspor Excel (.xlsx)** di kanan atas halaman detail nilai kelas untuk mengunduh rekap nilai seluruh siswa dalam format Microsoft Excel.

### 4.7 Bahan Ajar, Diskusi Materi & Akses Perencanaan (RPP)
- **Bahan Ajar (`/guru/bahan-ajar`):** Buat materi berbasis teks dan/atau lampiran file (PDF, Word, PPT, Excel, gambar maks. 10 MB), atur status `Draft`/`Publish`, lalu buka **Detail** untuk memantau **Jejak Baca Siswa** (daftar siswa yang telah membuka materi) serta membalas atau memoderasi komentar.
- **Diskusi Materi (`/guru/diskusi-materi`):** Pantau seluruh komentar siswa terbaru lintas bahan ajar Anda pada satu halaman (terpaginasi 15 data/halaman).
- **Akses Perencanaan (`/guru/akses-perencanaan`):** Lihat dan unduh dokumen RPP yang diunggah Admin khusus untuk mata pelajaran yang Anda ampu.

---

## 5. Panduan Siswa

### 5.1 Dashboard Siswa (`/siswa/dashboard`)
- Menampilkan identitas kelas aktif dan semester berjalan, jumlah ujian aktif, rata-rata nilai yang sudah dirilis, serta daftar asesmen terbaru.

### 5.2 Daftar Ujian Aktif (`/siswa/assessment`)
- Menampilkan seluruh asesmen `Publish` untuk kelas Anda pada semester aktif lengkap dengan jadwal mulai–selesai (WIT), durasi, jumlah soal, dan status:
  - **Belum Dimulai:** Tunggu hingga waktu mulai (WIT) tiba.
  - **Sedang Berlangsung:** Klik **Mulai Ujian** (atau **Lanjutkan Ujian** jika sempat keluar/refresh).
  - **Selesai / Sudah Dinilai:** Klik **Lihat di Riwayat**.
- **Aturan Keterlambatan:** Jika masuk terlambat, batas waktu selesai tetap mengikuti jadwal asesmen (`waktu mulai + durasi`), sehingga Anda hanya memperoleh sisa waktu yang tersisa.

### 5.3 Mengerjakan Ujian (`/siswa/assessment/{id}`)
1. **Gerbang Layar Penuh (Mode Pengawasan):**
   - Saat lembar ujian dibuka, soal tertutup layar tata tertib. Klik **Aktifkan Layar Penuh & Kerjakan Ujian** agar browser masuk ke mode *Fullscreen* dan soal tampil.
2. **Aturan Pengawas Fokus (Wajib Dipatuhi!):**
   - Selama ujian berlangsung, **dilarang keluar dari layar penuh (`ESC`), membuka tab baru/tab lain, atau berpindah ke aplikasi lain (`Alt+Tab` / tombol *Home* HP)**.
   - Sistem mencatat pelanggaran langsung di server (tidak hilang walau halaman di-refresh):
     - **Pelanggaran ke-1:** Peringatan `1 / 2` (layar soal ditutup, klik **Kembali ke Layar Penuh & Lanjutkan**).
     - **Pelanggaran ke-2:** Peringatan `2 / 2` (**Peringatan Terakhir**).
     - **Pelanggaran ke-3:** Ujian **langsung otomatis diakhiri dan dikumpulkan** oleh server walaupun soal belum selesai dikerjakan!
3. **Menjawab Soal & Penyimpanan Otomatis:**
   - **Pilihan Ganda:** Klik opsi `A`–`E`; jawaban langsung tersimpan otomatis ke server (cek indikator **Tersimpan** di bagian atas).
   - **Esai / Portofolio / Proyek:** Ketik jawaban pada kotak teks; jawaban tersimpan otomatis setelah berhenti mengetik atau saat menekan tombol **Simpan Jawaban**.
   - Gunakan panel **Navigasi Nomor Soal** untuk melompat ke nomor tertentu (hijau = terjawab, biru = soal aktif, abu = belum dijawab).
4. **Mengumpulkan Ujian:**
   - **Kumpul Manual:** Klik tombol **Kumpulkan Ujian** → periksa jumlah soal terjawab pada modal konfirmasi → klik **Ya, Kumpulkan**.
   - **Waktu Habis Otomatis:** Saat *countdown* mencapai `00:00`, input dikunci dan sistem otomatis mengumpulkan jawaban dengan jeda antre acak `0–60 detik` agar server tetap stabil saat ratusan siswa selesai bersamaan. Jangan tutup halaman hingga diarahkan ke Riwayat Ujian.

### 5.4 Riwayat Ujian, Lihat Nilai & Pembahasan (`/siswa/riwayat`, `/siswa/nilai`, `/siswa/hasil/{id}`)
- **Riwayat Ujian:** Menampilkan seluruh asesmen yang pernah Anda kerjakan beserta statusnya.
- **Kapan Nilai & Kunci Jawaban Bisa Dilihat?**
  - **Pilihan Ganda:** Nilai akhir dan tombol **Pembahasan** (beserta kunci jawaban) baru terbuka setelah **seluruh waktu ujian + masa toleransi 5 menit berakhir** DAN status Anda **Selesai** (menjaga keadilan bagi peserta lain).
  - **Esai / Portofolio / Proyek:** Nilai akhir, poin per soal, dan catatan guru baru terbuka setelah Guru selesai melakukan koreksi manual (status **Sudah Dinilai**).
- **Lihat Nilai:** Menampilkan ringkasan rata-rata nilai Pilihan Ganda, Esai/Proyek, rata-rata keseluruhan, dan tautan **Lihat Pembahasan** untuk setiap asesmen yang nilainya sudah dirilis.

### 5.5 Materi Pembelajaran & Diskusi Kelas (`/siswa/materi`, `/siswa/diskusi`)
- **Materi Pembelajaran (`/siswa/materi`):** Menampilkan seluruh bahan ajar berstatus `Publish` untuk kelas Anda pada semester aktif (dilengkapi filter mata pelajaran & pencarian). Membuka materi atau mengunduh lampiran otomatis mencatat **Jejak Baca** sehingga status berubah dari **Baru** menjadi **Sudah Dibaca**.
- **Diskusi Kelas (`/siswa/diskusi`):** Bertanya atau berdiskusi langsung di bagian bawah setiap materi, memantau aktivitas diskusi terbaru kelas Anda, serta menghapus komentar yang Anda tulis sendiri bila diperlukan.

---

## 6. Pertanyaan Umum & Penanganan Masalah (FAQ)

| Masalah | Penyebab & Solusi |
|---|---|
| **Tidak bisa login — muncul pesan tunggu 5 menit** | Terjadi 5x percobaan login gagal berturut-turut. Tunggu 5 menit lalu pastikan username (NISN untuk siswa) dan huruf besar/kecil password sudah benar. |
| **Siswa lupa password** | Minta Admin/Operator sekolah melakukan reset password atau pembaruan password akun melalui menu **Akun Siswa** (`/admin/siswa`). |
| **Ujian tidak muncul di akun Siswa** | Pastikan Admin sudah memasukkan siswa ke **Rombel Siswa** pada **Tahun Ajaran aktif**, dan Guru sudah mengubah status asesmen dari **Draft** menjadi **Publish** pada kelas yang sama. |
| **Nilai Pilihan Ganda belum tampil setelah kumpul** | Sesuai aturan keamanan ujian, nilai & kunci jawaban PG baru terbuka setelah waktu selesai asesmen **+ 5 menit masa toleransi** berakhir. |
| **Ujian siswa tiba-tiba berakhir otomatis** | Bisa disebabkan waktu ujian telah habis, atau siswa telah mencapai **pelanggaran ke-3** (keluar layar penuh / pindah tab / pindah aplikasi). Guru dapat memeriksa kolom **Pelanggaran** di **Monitoring Ujian** dan SuperAdmin dapat melihat rinciannya di **Monitoring Log System**. |
| **Soal di Bank Soal tidak bisa diedit / dihapus** | Soal tersebut sudah dipakai pada asesmen berstatus **Publish** atau sudah pernah dijawab siswa. Gunakan tombol **Salin** untuk membuat salinan soal baru yang dapat diedit. |
| **Halaman error `419` / sesi CSRF tidak valid** | Halaman dibuka terlalu lama hingga sesi habis. Muat ulang halaman (`F5`), login kembali bila diminta, lalu ulangi aksi. |
