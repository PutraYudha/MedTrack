# Dokumentasi Teknis MedTrack

## 1. Deskripsi dan ruang lingkup

MedTrack adalah aplikasi web berbahasa Indonesia untuk mencatat terapi, jadwal obat, laporan konfirmasi konsumsi pasien, dan ringkasan kepatuhan. Aplikasi menggunakan tiga role: Admin, Dokter, dan Pasien. MedTrack bukan alat diagnosis, tidak membuat rekomendasi medis otomatis, dan tidak membuktikan bahwa obat benar-benar dikonsumsi.

## 2. Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP native, PHP 8.3+ |
| Database | MySQL 8+ atau MariaDB 10.6+ melalui PDO MySQL |
| Frontend | PHP-rendered HTML, CSS, JavaScript, Bootstrap lokal |
| Autentikasi | PHP session, `password_hash()` dan `password_verify()` |
| Routing | Router internal, definisi di `routes/web.php` |
| Runtime development terverifikasi | PHP 8.5.13, MariaDB 13.1.2 |

Tidak ada Composer dependency yang diperlukan. Bootstrap disimpan lokal di `public/assets/vendor/bootstrap/`.

## 3. Arsitektur request

```text
Browser
  -> public/index.php
  -> app/Core/bootstrap.php (environment, session, headers, autoload)
  -> routes/web.php dan app/Core/Router.php
  -> AuthMiddleware / RoleMiddleware untuk route terproteksi
  -> Controller
  -> Service dan Repository
  -> PDO MySQL/MariaDB
  -> PHP View di app/Views/
```

Semua route perubahan data menggunakan POST dan pemeriksaan CSRF terpusat di Router. Backend memeriksa role, identitas pasien dari session, serta relasi penugasan Dokter-Pasien; menu frontend bukan kontrol akses.

## 4. Struktur direktori

| Path | Isi |
|---|---|
| `app/Controllers/` | Handler permintaan Admin, Auth, Dokter, Pasien, dan Profil |
| `app/Core/` | Bootstrap, router, session/header security, database, view, logger |
| `app/Middleware/` | Pemeriksaan autentikasi dan role |
| `app/Repositories/` | Query dan perubahan data melalui PDO |
| `app/Services/` | Validasi, autentikasi, rate limiting, generator jadwal, kepatuhan |
| `app/Views/` | Halaman PHP sesuai role dan layout bersama |
| `config/` | Konfigurasi aplikasi dan database dari environment |
| `database/medtrack.sql` | Schema Stage 3 kanonis dan role awal |
| `database/migrations/` | Jalur upgrade schema dari tahapan sebelumnya |
| `public/` | Document root: front controller dan asset publik |
| `routes/web.php` | Daftar method, path, handler, dan role yang diizinkan |
| `scripts/` | Migration, backup, release, Admin awal, demo, dan pengingat |
| `deploy/` | Konfigurasi Nginx dan inisialisasi MySQL untuk container |
| `storage/logs/` | Log aplikasi privat, bukan bagian dari document root |
| `storage/rate-limits/` | Penyimpanan rate limit login privat |
| `storage/backups/` | Lokasi backup lokal privat bila digunakan |
| `tests/` | Runner pemeriksaan, checklist keamanan, dan laporan Stage 11 |
| `docs/` | Panduan deployment, teknis, dan pengguna |

### Request, response, and session wrappers

Controllers read HTTP inputs through Request. Response centralizes status codes, HTML/JSON/CSV output, and safe redirects. Session wraps session state so controllers do not directly access PHP superglobals. CSV output prefixes spreadsheet formulas so downloaded reports open as text.

## 5. Model data / ERD ringkas

Schema memiliki 13 tabel aplikasi (11 inti dan 2 operasional):

| Tabel | Fungsi dan relasi utama |
|---|---|
| `roles` | Daftar tetap `admin`, `doctor`, `patient`; satu role memiliki banyak user |
| `users` | Akun, identitas login, hash password, role, dan status aktif/nonaktif |
| `doctors` | Profil Dokter, satu-ke-satu dengan user Dokter |
| `patients` | Profil Pasien, satu-ke-satu dengan user Pasien |
| `doctor_patients` | Relasi penugasan many-to-many Dokter dan Pasien; menyimpan waktu/aktor penugasan |
| `medications` | Katalog obat yang dikelola Admin |
| `therapies` | Terapi milik Pasien dan dibuat Dokter; memiliki periode dan status |
| `therapy_medications` | Obat, dosis, instruksi, frekuensi, dan periode dalam terapi |
| `medication_schedules` | Jadwal per tanggal dan waktu; unik per item obat, tanggal, dan waktu |
| `medication_logs` | Satu laporan `taken` atau `skipped` untuk jadwal; `schedule_id` unik |
| `audit_logs` | Aktor, tindakan, objek, waktu, dan IP jika tersedia |
| `password_reset_tokens` | Hash token sekali pakai, waktu kedaluwarsa, dan status pemakaian |
| `reminder_deliveries` | Status dan jumlah percobaan email pengingat unik per jadwal |

Hubungan inti: Pasien dan Dokter memiliki terapi; terapi memiliki item obat; item obat menghasilkan banyak jadwal; satu jadwal memiliki nol atau satu log konfirmasi. Log tanpa record berarti belum ada laporan, bukan otomatis berarti obat dilewati.

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    USERS ||--o| DOCTORS : profile
    USERS ||--o| PATIENTS : profile
    DOCTORS ||--o{ DOCTOR_PATIENTS : assigned
    PATIENTS ||--o{ DOCTOR_PATIENTS : receives
    DOCTORS ||--o{ THERAPIES : creates
    PATIENTS ||--o{ THERAPIES : receives
    THERAPIES ||--o{ THERAPY_MEDICATIONS : includes
    MEDICATIONS ||--o{ THERAPY_MEDICATIONS : catalog_item
    THERAPY_MEDICATIONS ||--o{ MEDICATION_SCHEDULES : schedules
    MEDICATION_SCHEDULES ||--o| MEDICATION_LOGS : confirmed_as
    PATIENTS ||--o{ MEDICATION_LOGS : reports
    USERS ||--o{ AUDIT_LOGS : acts
```

## 6. Matriks role dan hak akses

| Fitur | Admin | Dokter | Pasien |
|---|---|---|---|
| Dashboard role sendiri | Ya | Ya | Ya |
| Membuat/mengelola akun dan role | Ya | Tidak | Tidak |
| Mengatur penugasan Dokter-Pasien | Ya | Tidak | Tidak |
| Membaca/memperbarui katalog obat | Ya | Tidak | Tidak |
| Membaca audit log | Ya | Tidak | Tidak |
| Membaca pasien dan terapi | Bukan bagian akses klinis Admin | Pasien dalam cakupan penugasan | Data akun sendiri |
| Membuat/mengelola terapi dan jadwal | Tidak | Terapi pasien yang ditugaskan kepada Dokter | Tidak |
| Melaporkan konsumsi jadwal | Tidak | Tidak | Jadwal sendiri yang sudah jatuh tempo |
| Melihat kepatuhan/riwayat konsumsi | Tidak | Pasien dalam cakupan penugasan | Data sendiri |

Admin mengelola akses dan katalog, bukan isi klinis terapi. Dokter hanya dapat membuka pasien melalui penugasan yang sah. Pasien tidak dapat mengubah terapi atau laporan setelah konfirmasi tersimpan.

## 7. Route utama

Semua route POST harus membawa token CSRF. Role route ditentukan di `routes/web.php`.

| Method | Route | Role/fungsi |
|---|---|---|
| GET | `/` | Publik: halaman utama |
| GET/POST | `/login` | Publik: form dan autentikasi |
| POST | `/logout` | User login: keluar dan menghancurkan session |
| GET | `/profile` | Semua role login |
| GET | `/admin`, `/admin/users`, `/admin/users/create`, `/admin/users/{id}/edit` | Admin: dashboard dan akun |
| POST | `/admin/users`, `/admin/users/{id}`, `/admin/users/{id}/status` | Admin: perubahan akun/status |
| GET/POST | `/admin/assignments` | Admin: daftar dan membuat penugasan |
| POST | `/admin/assignments/{id}/revoke` | Admin: mencabut penugasan |
| GET/POST | `/admin/medications`, `/admin/medications/{id}` | Admin: katalog obat |
| GET | `/admin/roles`, `/admin/audit-logs` | Admin: role dan audit log |
| GET | `/doctor`, `/doctor/patients`, `/doctor/patients/{id}` | Dokter: dashboard dan pasien yang ditugaskan |
| GET/POST | `/doctor/therapies/create`, `/doctor/therapies`, `/doctor/therapies/{id}` | Dokter: buat/baca/perbarui terapi |
| POST | `/doctor/therapies/{id}/medications` | Dokter: tambah katalog obat ke terapi |
| POST | `/doctor/therapies/{id}/medications/{itemId}/schedules` | Dokter: buat jadwal |
| GET | `/patient`, `/patient/schedules`, `/patient/history`, `/patient/profile` | Pasien: dashboard, jadwal, riwayat, profil |
| POST | `/patient/schedules/{id}/confirm` | Pasien: konfirmasi jadwal milik sendiri |

Route pasien/dokter yang tidak terdaftar tidak boleh ditambahkan di web server sebagai file statis atau alias yang melewati Router.

### Additional public and report routes

| Method | Route | Role/fungsi |
|---|---|---|
| GET/POST | /forgot-password | Publik: meminta email reset password dengan respons generik |
| GET/POST | /reset-password | Publik: menampilkan dan menyelesaikan reset dengan token sekali pakai |
| GET | /health | Publik: readiness minimal yang memeriksa koneksi database |
| GET | /admin/audit-logs.csv | Admin: ekspor audit sesuai filter dengan batas baris |
| GET | /doctor/reports/adherence.csv | Dokter: ekspor ringkasan pasien sesuai penugasan |

## 8. Kontrol keamanan

- Password disimpan sebagai hash; login memakai pesan generik dan pembatasan percobaan.
- Session memakai strict mode, cookie-only, HttpOnly, SameSite=Lax, rotasi saat login, timeout idle, dan penghancuran saat logout. Atribut Secure aktif pada HTTPS atau saat `MEDTRACK_FORCE_SECURE_COOKIES=true`.
- POST dilindungi CSRF; route terproteksi memeriksa role di backend.
- Query memakai PDO native prepared statements. Input divalidasi dan output HTML di-escape dengan helper `e()`.
- Pemeriksaan akses pasien, terapi, dan jadwal membatasi data menurut session dan assignment.
- Header keamanan meliputi CSP, `X-Content-Type-Options`, `X-Frame-Options`, Referrer-Policy, Permissions-Policy, serta cache privat/no-store.
- Error umum ditampilkan kepada pengguna; log aplikasi berada di luar web root.
- Konfirmasi konsumsi adalah laporan Pasien, bukan verifikasi fisik atau penilaian klinis.

Rincian pengujian dan skenario yang belum dijalankan ada di [laporan keamanan](../tests/security-report.md) dan [checklist keamanan](../tests/security-checklist.md).

## 9. Konfigurasi dan pemeriksaan

Environment variable yang dibaca tercantum pada `.env.example`. Gunakan `.env` di root proyek atau environment server privat. Panduan deployment menjelaskan hak database, permission, web server, backup/restore, dan smoke test: [DEPLOYMENT.md](DEPLOYMENT.md).

```bash
php tests/run.php
find app config public scripts tests -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php scripts/check_database.php
```

`scripts/check_database.php` melakukan `SELECT 1` dan memeriksa 13 tabel wajib. Skrip tersebut tidak mengubah database.
