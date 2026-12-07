# SYSTEM_DESIGN.md
## SIM-KEGIATAN PMI — Sistem Informasi Manajemen Kegiatan PMI Provinsi Jawa Tengah

### 1. Ringkasan Arsitektur
**SIM-KEGIATAN PMI** adalah aplikasi web **multi-event** berbasis **PHP Native (PHP 8.2+)** dan **MySQL 8.0 / MariaDB** tanpa framework pihak ketiga (tanpa Laravel/CodeIgniter). Aplikasi menerapkan pola **Modular MVC + Service Layer** dengan **Front Controller** tunggal (`/index.php`) untuk routing halaman web dan internal REST-style JSON API (`/api/...`).

Prinsip inti arsitektur:
1. **Multi-Event Isolation**: Satu instalasi mengelola banyak kegiatan sekaligus. Seluruh tabel transaksi kegiatan menyimpan `kegiatan_id` sebagai kunci isolasi data.
2. **Pemisahan Identitas Induk & Kepesertaan (Master Participant Database)**:
   - Tabel `orang` menyimpan identitas permanen seseorang dengan `no_mis` (Nomor Master Induk Sistem) unik permanen yang tidak pernah berubah lintas kegiatan dan tidak diturunkan dari NIK.
   - Tabel `peserta` menyimpan keikutsertaan seseorang pada kegiatan tertentu, lengkap dengan *snapshot* identitas saat pendaftaran agar laporan historis kegiatan lama tidak berubah apabila orang tersebut pindah jabatan atau pindah PMI Kabupaten/Kota di masa depan.
3. **Individual Participant Identity**: Setiap peserta—baik mendaftar mandiri, didaftarkan kolektif oleh Admin PMI Kabupaten/Kota, maupun diinput manual oleh panitia—memiliki satu record `peserta` individual, satu `no_registrasi` unik kegiatan, satu `qr_token` acak kriptografis, satu ID Card individual, serta dokumen foto & surat tugas terpisah.
4. **Single-Source Transaction Truth**: Presensi QR dan presensi manual menulis ke tabel `presensi` yang sama dengan aturan `UNIQUE (kegiatan_id, agenda_id, peserta_id)`. Check-in/registrasi ulang dan distribusi perlengkapan memakai transaksi database (`SELECT ... FOR UPDATE`) untuk mencegah presensi/distribusi ganda dan *over-capacity* kamar maupun stok.

---

### 2. Stack Teknologi
- **Backend**: PHP 8.4 (kompatibel >= 8.2), PDO MySQL (`ATTR_EMULATE_PREPARES => false`), Session hardening (`HttpOnly`, `SameSite=Lax`, regenerate ID saat login).
- **Database**: MySQL 8.0 / MariaDB (InnoDB, `utf8mb4_unicode_ci`, Foreign Keys, Composite Indexes, Transactions).
- **Frontend**: Bootstrap 5, HTML5, CSS3 (Tema resmi PMI: Merah `#C8102E`, Putih `#FFFFFF`, Abu-abu `#F4F6F9`), JavaScript (ES6+), jQuery, DataTables (server-side processing), SweetAlert2, Chart.js.
- **Library Pendukung**:
  - `phpoffice/phpspreadsheet` — Import peserta Excel & Export seluruh laporan ke `.xlsx`.
  - `dompdf/dompdf` — Generate PDF bukti pendaftaran, rooming list hotel, ID Card siap cetak, sertifikat, dan 24 laporan ber-kop PMI Provinsi Jawa Tengah.
  - `chillerlan/php-qrcode` (atau `endroid/qr-code`) — Generate QR Code SVG/PNG server-side untuk peserta, agenda, dan verifikasi sertifikat.
  - `@zxing/library` (via CDN/lokal JS) — Pemindaian QR Code berbasis kamera HP/webcam untuk registrasi ulang, presensi agenda, dan distribusi perlengkapan.
  - `pdfjs-dist` (PDF.js) — Preview surat tugas dan materi PDF langsung di browser tanpa download bebas.
  - Interact.js / HTML5 Drag-and-Drop custom engine — Editor template ID Card visual (sisi depan/belakang, posisi X/Y, ukuran, font, warna, orientasi portrait/landscape).

---

### 3. Struktur Direktori Modular
```text
/simgiat
├── index.php                  # Front controller & router
├── .htaccess                  # URL rewriting & proteksi file sensitif
├── .env                       # Konfigurasi environment (gitignored)
├── .env.example               # Template konfigurasi environment
├── composer.json              # Dependensi PHP
├── config/
│   ├── app.php                # Konfigurasi aplikasi, upload, MIS, keamanan
│   ├── database.php           # Koneksi PDO
│   └── routes.php             # Definisi rute web & API
├── core/
│   ├── App.php                # Bootstrap container & dispatcher
│   ├── Database.php           # Singleton PDO wrapper & transaction helper
│   ├── Router.php             # URL matcher & middleware pipeline
│   ├── Controller.php         # Base controller (view, json, validate, authorize)
│   ├── Model.php              # Base model dengan query helpers
│   ├── Auth.php               # Autentikasi, session security, password hashing
│   ├── Rbac.php               # Pengecekan role, permission, dan scope Kab/Kota
│   ├── Csrf.php               # CSRF token generator & validator
│   ├── Validator.php          # Server-side input validation
│   ├── AuditLogger.php        # Pencatatan audit trail otomatis
│   └── Helpers.php            # Fungsi helper global (e(), maskPhone(), formatTanggal(), dll)
├── middleware/
│   ├── AuthMiddleware.php
│   ├── PermissionMiddleware.php
│   ├── CsrfMiddleware.php
│   └── RateLimitMiddleware.php
├── controllers/               # Controller inti / dispatch ke modul
├── models/                    # Model bersama lintas modul
├── services/
│   ├── FileStorageService.php # Upload aman, MIME check, private streaming
│   ├── MisService.php         # Generator nomor MIS & deteksi duplikasi orang
│   ├── QrCodeService.php      # Generator token acak & gambar QR Code
│   ├── ExcelService.php       # Import & Export PhpSpreadsheet
│   ├── PdfService.php         # Generator PDF Dompdf + Kop PMI Jateng
│   ├── IdCardRenderService.php# Rendering HTML/CSS & PDF ID Card sesuai ukuran fisik
│   ├── CertificateService.php # Generator nomor & PDF sertifikat + verifikasi
│   └── BackupService.php      # Backup & restore database SQL
├── modules/                   # Modul bisnis terstruktur (Controller/Service/Action per domain)
│   ├── dashboard/
│   ├── kegiatan/
│   ├── master/
│   ├── peserta/               # Termasuk Database Induk Peserta (orang), merge, history
│   ├── pendaftaran/           # Mandiri, Kolektif, Import Excel
│   ├── dokumen/               # Verifikasi dokumen & preview
│   ├── registrasi/            # Check-in / Registrasi ulang
│   ├── agenda/                # Pengelolaan agenda & QR agenda
│   ├── presensi/              # Presensi QR & manual
│   ├── akomodasi/             # Hotel, kamar, penghuni, rooming list
│   ├── perlengkapan/          # Master barang, paket meeting, stok, distribusi
│   ├── idcard/                # Template editor drag-and-drop & cetak massal
│   ├── materi/                # Repository materi, hak akses, preview, statistik
│   ├── pengumuman/            # Pengumuman kegiatan & portal publik
│   ├── sertifikat/            # Template, generate, & validasi publik
│   ├── laporan/               # 24 laporan lengkap + Excel/PDF/Print
│   ├── pengguna/              # Users, Roles, Permissions
│   └── pengaturan/            # Konfigurasi sistem, format MIS, backup/restore
├── views/
│   ├── layouts/               # main.php (admin/panitia), portal.php (peserta), public.php
│   ├── components/            # sidebar, navbar, breadcrumb, modal_cari_orang, kop_surat
│   ├── admin/
│   ├── panitia/
│   ├── peserta/
│   └── public/
├── assets/
│   ├── css/                   # pmi-theme.css, idcard-editor.css
│   ├── js/                    # app.js, mis-search.js, qr-scanner.js, idcard-editor.js
│   └── images/                # logo-pmi.png, placeholder-avatar.png
├── uploads/                   # Hanya aset publik non-sensitif (logo/banner kegiatan)
├── storage/
│   ├── private/               # Foto peserta, surat tugas PDF, materi privat, template (.htaccess Deny)
│   ├── exports/               # Temporary/cached export files
│   └── logs/                  # Application & security logs
├── database/
│   ├── migrations/            # SQL terstruktur per tahap
│   └── seeds/                 # Data awal: 35 Kab/Kota + Provinsi, roles, permissions, master data
└── docs/                      # Dokumentasi sistem, DB, ERD, instalasi, user guide
```

---

### 4. Arsitektur Keamanan & Privasi
1. **Autentikasi**: Password di-hash menggunakan `password_hash()` (`PASSWORD_ARGON2ID` dengan fallback `PASSWORD_BCRYPT`), verifikasi `password_verify()`, session ID diregenerasi setiap login, cookie `HttpOnly` dan `SameSite=Lax`.
2. **CSRF Protection**: Token 32-byte acak per sesi disisipkan pada seluruh form HTML (`_csrf_token`) dan dikirim pada AJAX (`X-CSRF-Token`), divalidasi dengan `hash_equals()`.
3. **XSS Protection**: Seluruh output dinamis di view memakai `e($str)` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
4. **SQL Injection Protection**: 100% query menggunakan PDO Prepared Statements.
5. **File Upload & Private Storage**:
   - Validasi MIME nyata dengan `finfo_file()`, validasi ekstensi, validasi ukuran maksimum terkonfigurasi.
   - Nama file disimpan acak (`random_bytes(16)`), path asli disimpan di `file_storage`.
   - File pribadi (`foto`, `surat_tugas`, `materi` privat) disimpan di `/storage/private/` (dilindungi `.htaccess` `Require all denied`) dan hanya disajikan melalui endpoint `/file/serve/{uuid}` setelah memeriksa sesi, role, hak akses kegiatan, serta kepemilikan Kab/Kota.
6. **QR Code Token**: Token acak kriptografis 40 karakter hex (`bin2hex(random_bytes(20))`), tidak pernah memuat NIK atau ID urut sederhana.
7. **Privacy & Masking**: Nomor HP pada hasil pencarian peserta disamarkan (`0812****7890`) untuk pengguna tanpa izin lihat kontak penuh. NIK opsional tidak pernah dijadikan Nomor MIS atau primary key.
8. **Scope Isolation**: `Admin PMI Kabupaten/Kota` secara otomatis terfilter oleh `pmi_kabupaten_id` miliknya di seluruh endpoint peserta, pendaftaran kolektif, import, verifikasi, dan laporan.
9. **Rate Limiting**: Pembatasan percobaan pada `/login`, `/event/{slug}/daftar`, `/api/orang/search`, dan `/verifikasi-sertifikat`.
10. **Audit Trail & Transaksi**: Perubahan data `orang`, `peserta`, `verifikasi_dokumen`, `registrasi_ulang`, `presensi`, `kamar_penghuni`, `distribusi_barang`, `idcard_log`, `orang_merge_log` tercatat lengkap di `audit_log` dan tabel log domain masing-masing.

---

### 5. Alur Integrasi Database Induk Peserta (`orang`)
1. Pada seluruh formulir pendaftaran (Mandiri publik jika diizinkan, Kolektif Kab/Kota, Manual Admin), tersedia fitur **"CARI DATABASE PESERTA"** berdasarkan **Nomor MIS** atau **Nama Lengkap** (+ filter opsional PMI Kab/Kota, Jenis Kelamin, Nomor HP).
2. Jika ditemukan beberapa kandidat bernama sama, daftar menampilkan informasi pembeda (Nama, Nomor MIS, Asal PMI Kab/Kota, Jenis Kelamin, Nomor HP tersamar) agar petugas/pendaftar tidak salah pilih.
3. Tombol **"GUNAKAN DATA INI"** mengisi otomatis biodata dasar & foto profil dari `orang` ke formulir, lalu petugas hanya melengkapi atribut kegiatan (kategori, ukuran kaos, kamar, kedatangan/kepulangan, surat tugas kegiatan).
4. Jika tidak ditemukan, tombol **"DAFTARKAN PESERTA BARU"** menjalankan deteksi kemungkinan duplikasi (Nama + Tanggal Lahir / No HP / Asal PMI). Jika ada kecocokan potensial, sistem menampilkan peringatan dan opsi memakai profil yang sudah ada; jika memang baru, sistem membuat record `orang` dengan Nomor MIS otomatis baru, lalu membuat record `peserta` dengan *snapshot* identitas, `no_registrasi`, dan `qr_token`.
5. Modul **Pengelolaan Data Ganda** memungkinkan Super Admin membandingkan dua profil `orang`, memilih profil utama, dan menggabungkan seluruh relasi `peserta`, `peserta_dokumen`, `presensi`, `sertifikat`, dll. ke profil utama sambil menandai profil lama sebagai `merged` (Nomor MIS lama dinonaktifkan dan tidak pernah dipakai ulang) serta mencatat seluruh perubahan di `orang_merge_log` dan `audit_log`.
