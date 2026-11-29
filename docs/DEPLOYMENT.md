# Panduan Deployment MedTrack

## Status dan lingkungan yang diverifikasi

Saat panduan ini dibuat, yang diverifikasi adalah lingkungan demo lokal. Tidak ada target kampus, VPS, cloud, atau domain publik yang dikonfigurasi.

| Komponen | Kondisi yang diketahui |
|---|---|
| Lingkungan | Development/demo lokal |
| Web server yang diuji | PHP built-in development server |
| PHP | 8.5.13; ekstensi `pdo_mysql`, `mbstring`, `session`, dan `openssl` tersedia |
| Database | MariaDB 13.1.2; koneksi dan tabel MedTrack terdeteksi |
| Alamat demo | `http://127.0.0.1:8000` pada komputer yang menjalankan server |
| HTTPS/domain publik | Belum dikonfigurasi |
| Lokasi backup | `storage/backups/`, di luar `public/`; uji pemulihan belum dilakukan |

Dokumen ini tidak menyatakan aplikasi telah dipasang di server produksi. Tahap 11 masih mencatat skenario autentikasi lintas role, IDOR, HTTPS, dan alur browser yang belum dijalankan di lingkungan terisolasi. Lihat [laporan keamanan](../tests/security-report.md) sebelum mempertimbangkan penggunaan publik.

## Persyaratan runtime

- PHP 8.3 atau lebih baru dengan `pdo_mysql`, `mbstring`, `session`, dan `openssl`.
- MySQL 8 atau MariaDB 10.6 atau lebih baru.
- Apache dengan `mod_rewrite`, Nginx dengan PHP-FPM, atau server setara.
- Document root web server harus diarahkan ke direktori `public/`.
- Hak tulis hanya diperlukan untuk `storage/logs/`, `storage/rate-limits/`, dan `storage/backups/` jika backup lokal digunakan.

## Menjalankan dengan Docker Compose

1. Salin .env.example menjadi .env. Isi MEDTRACK_DB_PASSWORD dengan 64 karakter hex (dapat dibuat dengan openssl rand -hex 32) dan atur password unik untuk MEDTRACK_DB_ROOT_PASSWORD; jangan gunakan akun MySQL root sebagai akun aplikasi.
2. Jalankan stack dari root repository dengan docker compose up --build -d.
3. Buka http://127.0.0.1:8080. Atur MEDTRACK_HTTP_PORT bila port lokal itu sudah terpakai dan samakan MEDTRACK_APP_URL dengan alamat yang dipakai browser.

Stack berisi PHP-FPM, Nginx, dan MySQL 8.4, dengan health check antar layanan serta volume persisten untuk database dan storage. Schema canonical diimpor otomatis hanya ketika volume database kosong. Skrip inisialisasi membuat akun aplikasi dengan hak CRUD saja; akun root MySQL tidak diberikan ke PHP. Perintah docker compose down mempertahankan volume. Stack ini melayani HTTP lokal saja; gunakan reverse proxy HTTPS yang dikelola operator untuk trafik eksternal.

Untuk membuat Admin pertama, buka shell dengan docker compose exec app sh. Gunakan prompt password dari panduan setup README, lalu jalankan php scripts/create_admin.php. Jangan simpan password pada file compose atau shell history.

## Menjalankan demo lokal

1. Salin `.env.example` menjadi `.env` dan isi koneksi database lokal. Jangan commit `.env`.
2. Impor schema dengan akun database administrator pada database kosong atau database demo yang memang disiapkan untuk MedTrack:

   ```bash
   mysql -u root -p < database/medtrack.sql
   ```

3. Buat akun aplikasi khusus dengan hak minimum. Schema diimpor oleh administrator; aplikasi tidak memerlukan hak membuat atau mengubah schema.

   ```sql
   CREATE USER 'medtrack_app'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_ACAK';
   GRANT SELECT, INSERT, UPDATE, DELETE ON medtrack.* TO 'medtrack_app'@'localhost';
   ```

4. Atur `MEDTRACK_DB_HOST`, `MEDTRACK_DB_PORT`, `MEDTRACK_DB_NAME`, `MEDTRACK_DB_USER`, dan `MEDTRACK_DB_PASSWORD` di `.env`.
5. Verifikasi koneksi sekaligus kelengkapan 13 tabel aplikasi:

   ```bash
   php scripts/check_database.php
   ```

6. Buat Admin pertama melalui CLI. Prompt password tidak menampilkan inputnya dan skrip menyimpan hash password.

   ```bash
   read -r -p "Username Admin awal: " MEDTRACK_INITIAL_ADMIN_USERNAME
   read -r -p "Email Admin awal: " MEDTRACK_INITIAL_ADMIN_EMAIL
   read -r -p "Nama Admin awal: " MEDTRACK_INITIAL_ADMIN_NAME
   read -r -s -p "Password Admin awal (minimal 12 karakter): " MEDTRACK_INITIAL_ADMIN_PASSWORD
   printf '\n'
   export MEDTRACK_INITIAL_ADMIN_USERNAME MEDTRACK_INITIAL_ADMIN_EMAIL MEDTRACK_INITIAL_ADMIN_NAME MEDTRACK_INITIAL_ADMIN_PASSWORD
   php scripts/create_admin.php
   unset MEDTRACK_INITIAL_ADMIN_PASSWORD
   ```

   Skrip hanya membuat Admin awal jika belum ada akun Admin. Pastikan koneksi menunjuk ke database yang benar sebelum menjalankannya.

7. Jalankan demo dari direktori root proyek:

   ```bash
   php -S 127.0.0.1:8000 -t public public/router.php
   ```

8. Buka `http://127.0.0.1:8000`. Buat akun Dokter dan Pasien, buat penugasan, masukkan data obat, lalu buat terapi serta jadwal menggunakan akun uji simulasi.

Server bawaan PHP hanya untuk development/demo lokal. Jangan gunakan server ini untuk menerima trafik publik.

## Konfigurasi development dan production

Konfigurasi dibaca dari environment variable atau `.env` yang berada di root proyek, di luar document root:

| Variable | Kegunaan | Nilai production |
|---|---|---|
| `MEDTRACK_ENV` | Penanda lingkungan aplikasi | `production` |
| `MEDTRACK_DEBUG` | Menampilkan error PHP untuk development | `false` |
| `MEDTRACK_APP_NAME` | Nama tampilan aplikasi | Nama aplikasi yang disetujui |
| `MEDTRACK_TIMEZONE` | Zona waktu jadwal dan waktu aplikasi | `Asia/Jakarta` atau zona yang dipilih operator |
| `MEDTRACK_DB_HOST` | Host database | Host privat database |
| `MEDTRACK_DB_PORT` | Port database | Port internal yang benar |
| `MEDTRACK_DB_NAME` | Nama database | Database khusus MedTrack |
| `MEDTRACK_DB_USER` | Akun aplikasi database | Akun khusus dengan hak minimum |
| `MEDTRACK_DB_PASSWORD` | Password akun database | Secret privat dari environment server |
| `MEDTRACK_FORCE_SECURE_COOKIES` | Paksa atribut Secure saat TLS berada di reverse proxy | `true` jika diperlukan oleh topologi TLS |

Pada `MEDTRACK_ENV=production`, PHP error display dimatikan walaupun `MEDTRACK_DEBUG=true`. Tetap atur PHP/web server agar `display_errors=Off`, `log_errors=On`, dan `expose_php=Off`; arahkan log ke lokasi privat. Kesalahan aplikasi yang ditangani router ditampilkan sebagai pesan umum.

Jangan menambahkan password, private key, session ID, token, atau dump data ke repository. Batasi permission `.env` ke akun proses yang memerlukannya, misalnya `chmod 600 .env`. Hindari menyalin secret production ke komputer demo.

## Email dan pengingat

Atur MEDTRACK_MAIL_FROM dan salah satu transport email: host SMTP dengan port 587/STARTTLS atau 465/TLS, atau PHP mail() yang didukung MTA sistem. Kredensial SMTP harus memakai TLS. Untuk reset password, relay harus dapat mengirim ke alamat email pengguna.

Pemulihan password memakai token acak sekali pakai, berlaku 30 menit, dan menyimpan hash token saja. Formulir memberikan pesan umum untuk akun yang ada dan tidak ada. Aktifkan MEDTRACK_REMINDERS_ENABLED=true hanya setelah transport email siap. Pengingat dikirim melalui CLI dan tidak mencantumkan nama atau dosis obat.

Untuk menjalankan worker setiap lima menit, pasang cron pada host atau container scheduler:

    */5 * * * * cd /srv/medtrack/current && php scripts/send_reminders.php >> /var/log/medtrack-reminders.log 2>&1

Ganti path dan user proses sesuai host yang sebenarnya.

Jika memakai Docker Compose dan PHP tidak terpasang pada host, cron dapat memanggil worker dalam container: docker compose exec -T app php scripts/send_reminders.php. Simpan log di lokasi privat.

## Web server dan file permission

### Apache

Atur `DocumentRoot` ke path proyek `public/`, aktifkan `mod_rewrite`, dan izinkan aturan `.htaccess` pada direktori publik. Source PHP, `.env`, `database/`, `storage/`, serta `tests/` tetap berada di luar document root.

### Nginx dengan PHP-FPM

Gunakan contoh berikut sebagai pola awal dan sesuaikan domain, path socket PHP-FPM, sertifikat, dan versi PHP pada server yang benar-benar dipilih:

```nginx
server {
    listen 443 ssl;
    server_name medtrack.example.invalid;
    root /srv/medtrack/current/public;
    index index.php;

    # Configure a valid TLS certificate and key for the selected host.

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /router.php {
        return 404;
    }

    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }

    location ~ /\. {
        deny all;
    }
}
```

`medtrack.example.invalid` dan socket PHP-FPM di atas adalah placeholder dokumentasi, bukan konfigurasi yang sudah aktif. Konfigurasi Apache/Nginx produksi perlu diperiksa operator sebelum dibuka ke jaringan. Pastikan backup dan log tidak berada di bawah `public/`, directory listing nonaktif, serta hanya direktori storage yang perlu dapat ditulis oleh proses PHP.

## Database dan akun awal

Untuk database Stage 3 yang sudah berjalan, buat backup kemudian jalankan scripts/migrate.php agar fitur pemulihan password dan pengingat tersedia. Jalankan migrasi dengan kredensial admin sementara yang memiliki CREATE dan ALTER; ekspor MEDTRACK_MIGRATION_DB_USER dan MEDTRACK_MIGRATION_DB_PASSWORD sebelum menjalankan perintah, lalu hapus keduanya dari environment. Kredensial migrasi tidak perlu disimpan di file aplikasi.

- Schema kanonis adalah `database/medtrack.sql`; schema membuat 13 tabel aplikasi serta role `admin`, `doctor`, dan `patient`.
- Buat backup sebelum mengimpor schema atau menjalankan migration pada database berisi data.
- Gunakan akun administrator database hanya untuk instalasi/migration. Jangan dipakai sebagai `MEDTRACK_DB_USER` aplikasi.
- Aplikasi memerlukan hak CRUD (`SELECT`, `INSERT`, `UPDATE`, `DELETE`) pada database MedTrack. Hak schema seperti `CREATE`, `ALTER`, dan `DROP` tidak dibutuhkan saat runtime.
- Setelah membuat Admin awal, simpan kredensial di password manager dan buat akun lain dari halaman Admin. Jangan mencatat password pada laporan.

## Backup dan pemulihan

Skrip backup membuat snapshot SQL bertimestamp di storage/backups, dengan permission direktori 0700 dan file 0600. Password DB diberikan ke mysqldump melalui file opsi sementara berpermission privat; skrip menghapus file kredensial itu saat selesai. Skrip tidak menghapus backup lama. Tetapkan jadwal, retensi, lokasi terlindungi, enkripsi saat disimpan/ditransfer, dan penanggung jawab sebelum menggunakan server permanen.

Jalankan backup manual dengan php scripts/backup_database.php.

Pada Docker Compose, gunakan klien MySQL yang sudah tersedia di container database. Perintah ini mengalirkan dump langsung ke file privat pada host:

```bash
install -d -m 700 storage/backups
umask 077
backup_file="storage/backups/medtrack-$(date +%Y%m%d-%H%M%S).sql"
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_APP_PASSWORD" mysqldump --single-transaction --skip-lock-tables --no-tablespaces --default-character-set=utf8mb4 -h 127.0.0.1 -u "$MYSQL_APP_USER" medtrack' > "$backup_file"
test -s "$backup_file"
chmod 600 "$backup_file"
```

Gunakan skrip PHP untuk instalasi host dengan klien dump yang kompatibel. Tetapkan proses terpisah untuk retensi dan salinan backup di lokasi terlindungi.

Contoh jadwal backup harian pada host:

    15 2 * * * cd /srv/medtrack/current && php scripts/backup_database.php >> /var/log/medtrack-backup.log 2>&1

Contoh backup database menggunakan prompt password:

```bash
install -d -m 700 storage/backups
mysqldump --single-transaction -h 127.0.0.1 -u medtrack_app -p medtrack > "storage/backups/medtrack-$(date +%Y%m%d-%H%M%S).sql"
chmod 600 storage/backups/medtrack-*.sql
```

Uji pemulihan ke database terpisah. Jangan menimpa database aktif sebagai bagian dari latihan restore:

```bash
mysql -u root -p -e "CREATE DATABASE medtrack_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p medtrack_restore < storage/backups/medtrack-YYYYMMDD-HHMMSS.sql
```

Setelah import ke database uji, periksa tabel, akun simulasi, relasi, dan jadwal. Uji restore belum dilakukan pada lingkungan ini karena tidak ada backup simulasi khusus yang disediakan.

| Tanggal | Jenis backup | Lokasi terlindungi | Status | Catatan |
|---|---|---|---|---|
| Belum dilakukan | Database | Belum ditentukan | Belum diuji | Isi setelah backup dan restore terpisah benar-benar dijalankan. |

Endpoint /health mengembalikan status 200 dengan {"status":"ok"} saat database siap dan 503 dengan {"status":"unavailable"} jika pemeriksaan gagal. Respons tidak memuat nama database, host, atau detail exception.

## Pembaruan dan rollback

1. Cadangkan database dan file konfigurasi privat sebelum rilis.
2. Siapkan versi kode baru di direktori rilis terpisah dan validasi `php tests/run.php`, lint, koneksi/schema, serta smoke test pada staging.
3. Pastikan migration kompatibel dengan versi kode yang sedang berjalan. Schema Stage 3 menjadi acuan aplikasi.
4. Alihkan document root/symlink release hanya setelah pemeriksaan lulus.
5. Jika rilis gagal, kembalikan document root ke rilis kode sebelumnya. Pulihkan database hanya bila perubahan schema/data mengharuskannya dan restore sudah diuji pada salinan.

Repository saat ini tidak menyediakan migration rollback otomatis. Jangan menjalankan `git reset --hard` atau menghapus database sebagai prosedur rollback.

## Smoke test setelah pemasangan

Jalankan di lingkungan terisolasi dengan akun dan data simulasi. Pengujian lintas role dan IDOR masih tercatat sebagai terbuka pada [laporan Stage 11](../tests/security-report.md).

| ID | Pengujian | Hasil yang diharapkan |
|---|---|---|
| DEP-01 | Buka halaman utama dan Login | HTTP 200; tidak ada detail internal |
| DEP-02 | Jalankan `php scripts/check_database.php` | Koneksi dan semua tabel inti terdeteksi |
| DEP-03 | Login Admin, Dokter, dan Pasien | Dashboard sesuai role tampil |
| DEP-04 | Dokter membuka pasien yang ditugaskan | Data sesuai cakupan akses tampil |
| DEP-05 | Dokter membuka pasien di luar penugasan | Akses ditolak |
| DEP-06 | Pasien membuka jadwal sendiri dan mencoba ID pasien lain | Data sendiri tampil; data lain ditolak |
| DEP-07 | Pasien mengirim konfirmasi jadwal jatuh tempo | Hasil baru tampil setelah backend menyimpan konfirmasi |
| DEP-08 | Bandingkan monitoring kepatuhan dengan data simulasi | Periode dan angka sesuai rumus Stage 9 |
| DEP-09 | Logout, lalu buka route terproteksi | Session berakhir dan akses dialihkan ke Login |
| DEP-10 | Periksa log error dan header | Tidak ada stack trace, secret, atau token pada respons/log publik |
| DEP-11 | Akses lewat HTTPS jika digunakan | Sertifikat valid dan cookie memakai Secure |

Jika ada smoke test gagal, hentikan pemakaian rilis itu dan periksa penyebabnya sebelum membuka akses.

## Monitoring dan pemeliharaan

Pantau log aplikasi pada `storage/logs/`, log web server/PHP-FPM, error database, kapasitas disk/database, aktivitas login, audit log, hasil backup, dan masa berlaku sertifikat TLS. Batasi akses log; jangan menambahkan password, token, session ID, atau catatan klinis yang tidak diperlukan. Perbarui PHP, database, OS, dan web server melalui prosedur staging serta rollback.
