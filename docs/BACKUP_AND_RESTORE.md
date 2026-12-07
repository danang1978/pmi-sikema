# Panduan Backup & Restore Database — SIM-KEGIATAN PMI

## 1. Backup Melalui Antarmuka Web (Super Admin)
1. Masuk sebagai **Super Admin**.
2. Buka menu **Pengaturan & Audit** (`/pengaturan`), pilih tab **Backup & Restore Database**.
3. Klik **Buat Backup Sekarang**. File SQL tersimpan di `/storage/backups/backup_simgiat_YYYYMMDD_HHMMSS.sql` dan dapat diunduh langsung.

## 2. Backup Melalui CLI (`mysqldump`)
Untuk MAMP MySQL 8.0 di macOS:
```bash
/Applications/MAMP/Library/bin/mysql80/bin/mysqldump \
  -u root -p --socket=/Applications/MAMP/tmp/mysql/mysql.sock \
  sim_kegiatan_pmi > storage/backups/manual_backup_$(date +%Y%m%d_%H%M%S).sql
```

## 3. Restore Database
### Melalui Antarmuka Web
Buka `/pengaturan` &rarr; tab **Backup & Restore Database**, unggah file `.sql`, dan konfirmasi restore.

### Melalui CLI
```bash
/Applications/MAMP/Library/bin/mysql80/bin/mysql \
  -u root -p --socket=/Applications/MAMP/tmp/mysql/mysql.sock \
  sim_kegiatan_pmi < storage/backups/nama_file_backup.sql
```

## 4. Backup File Unggahan Pribadi & Publik
Selain database SQL, lakukan pencadangan berkala terhadap direktori:
- `/storage/private/` (foto peserta, surat tugas PDF, file materi)
- `/uploads/` (logo/banner kegiatan, background template ID Card & sertifikat)
- `.env` (konfigurasi aplikasi)
