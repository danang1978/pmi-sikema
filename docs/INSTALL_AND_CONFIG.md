# Panduan Instalasi & Konfigurasi — SIM-KEGIATAN PMI

## 1. Persyaratan Lingkungan
- **PHP**: 8.2 atau lebih baru (teruji pada PHP 8.4.11) dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `zip`, `intl`, `json`, `openssl`.
- **Database**: MySQL 8.0+ atau MariaDB 10.6+.
- **Web Server**: Apache (MAMP/LAMP dengan `mod_rewrite` aktif) atau PHP Built-in Server untuk pengembangan.
- **Composer**: 2.x.

## 2. Langkah Instalasi
1. Masuk ke direktori aplikasi:
   ```bash
   cd /Applications/MAMP/htdocs/simgiat
   ```
2. Install dependensi PHP:
   ```bash
   composer install --no-interaction
   ```
3. Salin `.env.example` menjadi `.env` dan sesuaikan koneksi database serta `APP_KEY`:
   ```bash
   cp .env.example .env
   ```
   Parameter penting pada `.env`:
   - `APP_URL`: URL dasar aplikasi.
   - `APP_KEY`: Kunci rahasia acak produksi.
   - `DB_HOST`, `DB_PORT`, `DB_SOCKET`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
   - `UPLOAD_MAX_PHOTO_MB`, `UPLOAD_MAX_PDF_MB`, `UPLOAD_MAX_MATERI_MB`.
   - `MIS_PREFIX`, `MIS_SEPARATOR`, `MIS_DIGITS`.
4. Jalankan migrasi database dan seed awal (36 unit PMI, 12 Role, 66 Permission, Master Data, Pengaturan):
   ```bash
   php database/migrate.php --all
   ```
5. Pastikan izin tulis folder:
   - `storage/private/`, `storage/exports/`, `storage/logs/`, `storage/backups/`, dan `uploads/` dapat ditulis oleh user web server.

## 3. Setup Akun Super Admin Awal (Aman)
Aplikasi **tidak** menyertakan password default yang tertanam di kode. Pilih salah satu metode berikut:

### Cara A — Melalui Halaman Setup Web (`/setup`)
1. Jalankan server atau akses melalui Apache/MAMP.
2. Buka `http://localhost:8000/setup` (atau `/setup`).
3. Isi Nama Lengkap, Username, Email, dan Password Super Admin minimal 8 karakter.
4. Setelah akun dibuat, halaman `/setup` **otomatis terkunci** dan mengarahkan ke `/login`.

### Cara B — Melalui CLI
```bash
php database/migrate.php --all \
  --admin-user=superadmin \
  --admin-pass="GantiDenganPasswordKuat!" \
  --admin-email=admin@pmi-jateng.or.id \
  --admin-name="Super Admin PMI Jateng"
```

## 4. Menjalankan Aplikasi (Pengembangan Lokal)
```bash
php -S 127.0.0.1:8000 index.php
```
Atau akses langsung melalui MAMP Apache di `http://localhost/simgiat/`.

## 5. Pengujian Otomatis
Jalankan skrip pengujian integrasi untuk memverifikasi 20 skenario alur kerja + keamanan RBAC:
```bash
php tests/integration_test.php
```
