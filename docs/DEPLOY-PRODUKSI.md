# Panduan Deploy Produksi & Tuning High-Concurrency (500 Siswa Bersamaan)

Dokumen ini berisi panduan instalasi produksi, pengamanan server, dan tuning **Nginx + PHP-FPM + MySQL 8.0** agar aplikasi LMS & Asesmen Digital berjalan stabil saat **hingga 500 siswa mengerjakan ujian bersamaan**.

---

## 1. Spesifikasi Server Disarankan (Target 500 Siswa Bersamaan)
- **CPU:** 4–8 vCPU
- **RAM:** 8 GB (minimal 4 GB bila hanya ujian teks/PG)
- **Storage:** SSD / NVMe ≥ 40 GB (ruang untuk log, lampiran materi/RPP, dan snapshot backup)
- **OS:** Ubuntu 22.04 / 24.04 LTS
- **Runtime:** Nginx + PHP 8.4/8.5-FPM + MySQL 8.0 (InnoDB, `utf8mb4`)

---

## 2. Langkah Deploy Awal
1. Salin kode aplikasi ke `/var/www/lms_app` (hindari meng-upload folder `vendor/`, `node_modules/`, `.env`, dan `storage/`).
2. Pasang dependensi produksi PHP & bangun CSS:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npx tailwindcss -i public/assets/css/input.css -o public/assets/css/style.css
   ```
3. Salin `.env.example` menjadi `.env` dan isi nilai produksi:
   ```env
   APP_NAME="LMS SMP N 1 Halbar"
   SCHOOL_NAME="SMP Negeri 1 Halmahera Barat"
   APP_SHORT_NAME="SMP N 1 Halbar"
   APP_URL=https://lms.sekolahanda.sch.id
   APP_ENV=production
   DB_HOST=127.0.0.1
   DB_USER=lms_user
   DB_PASS=<password_kuat_acak>
   DB_NAME=lms_school_db
   ```
4. Atur hak akses folder `storage/` dan `.env` agar aman:
   ```bash
   mkdir -p storage/{logs,sessions,cache,uploads/materials,uploads/lesson_plans,backups}
   chown -R www-data:www-data storage
   chmod -R 750 storage
   chmod 700 storage/sessions
   chmod 640 .env
   ```
5. Impor skema database (`database/migration/schema.sql`), lalu buat akun `SuperAdmin` pertama melalui CLI:
   ```bash
   php database/seeders/UserSeeder.php superadmin '<PasswordKuat#2026>'
   ```
6. Jalankan verifikasi otomatis sebelum dibuka ke siswa:
   ```bash
   php tests/SmokeTest.php
   ```

---

## 3. Contoh Konfigurasi Nginx (`/etc/nginx/sites-available/lms_app`)

> **Penting:** Document root **wajib** mengarah ke folder `public/`, bukan root proyek, agar `.env`, `app/`, `config/`, dan `storage/` tidak pernah dapat diakses langsung dari internet.

```nginx
server {
    listen 80;
    server_name lms.sekolahanda.sch.id;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name lms.sekolahanda.sch.id;

    root /var/www/lms_app/public;
    index index.php;

    # Sertifikat TLS (mis. Let's Encrypt Certbot)
    ssl_certificate     /etc/letsencrypt/live/lms.sekolahanda.sch.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/lms.sekolahanda.sch.id/privkey.pem;

    # Batas unggah file lampiran materi & RPP (aplikasi membatasi 10 MB)
    client_max_body_size 15M;
    server_tokens off;

    # Blokir file tersembunyi (.env, .git, .htaccess)
    location ~ /\. {
        deny all;
        return 404;
    }

    # Cache aset statis lokal (CSS/JS/ikon/gambar) agar meringankan beban saat ujian
    location ~* \.(?:css|js|png|jpg|jpeg|webp|svg|woff2|woff|ttf|ico)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        access_log off;
        try_files $uri =404;
    }

    # Arahkan seluruh request aplikasi ke front controller public/index.php
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_read_timeout 60;
    }
}
```

---

## 4. Tuning PHP-FPM & OPcache (Target 500 Siswa)

### A. Pool PHP-FPM (`/etc/php/8.5/fpm/pool.d/www.conf`)
Asumsi RAM 8 GB (alokasi ±4 GB untuk PHP-FPM dengan ~50 MB/proses):
```ini
pm = dynamic
pm.max_children = 80
pm.start_servers = 16
pm.min_spare_servers = 12
pm.max_spare_servers = 32
pm.max_requests = 500
```

### B. PHP & OPcache (`/etc/php/8.5/fpm/conf.d/99-lms.ini`)
```ini
date.timezone = Asia/Jayapura
upload_max_filesize = 12M
post_max_size = 15M
memory_limit = 128M
expose_php = Off

opcache.enable = 1
opcache.memory_consumption = 128
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 10000
opcache.validate_timestamps = 0
```
*(Jalankan `sudo systemctl reload php8.5-fpm` setiap kali setelah update kode jika `validate_timestamps = 0`.)*

---

## 5. Tuning MySQL 8.0 (`/etc/mysql/mysql.conf.d/mysqld.cnf`)
```ini
[mysqld]
default-time-zone = '+09:00'
character-set-server = utf8mb4
collation-server = utf8mb4_0900_ai_ci

max_connections = 300
innodb_buffer_pool_size = 2G
innodb_flush_log_at_trx_commit = 2
slow_query_log = 1
long_query_time = 1
```

---

## 6. Checklist Pra-Ujian Massal (500 Siswa)
- [ ] `APP_ENV=production` dan `APP_URL` di `.env` sudah persis sama dengan domain HTTPS yang diakses siswa.
- [ ] Jam sistem server (`timedatectl`) sinkron NTP dan zona waktu `Asia/Jayapura` (WIT).
- [ ] Database telah di-backup melalui `/administrator/backup` sebelum ujian dimulai.
- [ ] Seluruh siswa peserta ujian sudah masuk ke **Rombel Siswa** pada **Tahun Ajaran aktif**.
- [ ] Guru sudah mempublikasikan asesmen (`Publish`) dan memeriksa jadwal mulai + durasi (WIT).
- [ ] Folder `storage/sessions/` bersih dari sesi lama (bisa dibersihkan lewat **Force Logout Semua Siswa** bila diperlukan sebelum sesi baru).
- [ ] Uji cepat 1 akun uji `test_` (login → mulai ujian → auto-save → kumpul → cek nilai), lalu hapus akun `test_`.
