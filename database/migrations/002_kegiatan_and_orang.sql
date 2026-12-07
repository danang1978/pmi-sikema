-- Migration 002: Multi-Event Kegiatan, Master Identitas Orang (MIS), Kepesertaan, Pendaftaran, Verifikasi Dokumen
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `kegiatan` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_kegiatan` VARCHAR(40) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `nama_kegiatan` VARCHAR(220) NOT NULL,
  `jenis_kegiatan` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT NULL,
  `penyelenggara` VARCHAR(180) NOT NULL DEFAULT 'PMI Provinsi Jawa Tengah',
  `logo_path` VARCHAR(255) NULL,
  `banner_path` VARCHAR(255) NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `lokasi` VARCHAR(200) NOT NULL,
  `alamat` TEXT NULL,
  `kuota_peserta` INT NOT NULL DEFAULT 0,
  `pendaftaran_mulai` DATETIME NULL,
  `pendaftaran_selesai` DATETIME NULL,
  `status` ENUM('draft','persiapan','pendaftaran_dibuka','pendaftaran_ditutup','berlangsung','selesai','diarsipkan') NOT NULL DEFAULT 'draft',
  `kontak_panitia` VARCHAR(255) NULL,
  `tata_tertib` TEXT NULL,
  `info_hotel` TEXT NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kegiatan_kode` (`kode_kegiatan`),
  UNIQUE KEY `uk_kegiatan_slug` (`slug`),
  KEY `idx_kegiatan_status_tgl` (`status`, `tanggal_mulai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kegiatan_pengaturan` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `izin_daftar_mandiri` TINYINT(1) NOT NULL DEFAULT 1,
  `izin_daftar_kolektif` TINYINT(1) NOT NULL DEFAULT 1,
  `batas_ubah_data` DATETIME NULL,
  `foto_wajib` TINYINT(1) NOT NULL DEFAULT 1,
  `surat_tugas_wajib` TINYINT(1) NOT NULL DEFAULT 1,
  `wajib_verifikasi_sebelum_setujui` TINYINT(1) NOT NULL DEFAULT 1,
  `wajib_nik` TINYINT(1) NOT NULL DEFAULT 0,
  `wajib_tgl_lahir` TINYINT(1) NOT NULL DEFAULT 0,
  `wajib_alamat` TINYINT(1) NOT NULL DEFAULT 0,
  `aktifkan_akomodasi` TINYINT(1) NOT NULL DEFAULT 1,
  `aktifkan_paket_meeting` TINYINT(1) NOT NULL DEFAULT 1,
  `aktifkan_idcard` TINYINT(1) NOT NULL DEFAULT 1,
  `aktifkan_materi` TINYINT(1) NOT NULL DEFAULT 1,
  `aktifkan_sertifikat` TINYINT(1) NOT NULL DEFAULT 1,
  `aturan_gender_kamar` ENUM('pisah','bebas') NOT NULL DEFAULT 'pisah',
  `akses_peserta_portal` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_keg_pengaturan` (`kegiatan_id`),
  CONSTRAINT `fk_keg_pengaturan` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kegiatan_panitia` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `peran_panitia` VARCHAR(80) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_keg_panitia` (`kegiatan_id`, `user_id`),
  CONSTRAINT `fk_kp_kegiatan` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kegiatan_pengumuman` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `judul` VARCHAR(200) NOT NULL,
  `isi` TEXT NOT NULL,
  `target_audiens` ENUM('semua','publik','peserta') NOT NULL DEFAULT 'semua',
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `published_at` DATETIME NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pengumuman_keg_pub` (`kegiatan_id`, `is_published`, `published_at`),
  CONSTRAINT `fk_pengumuman_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- MASTER IDENTITAS ORANG (DATABASE INDUK PESERTA)
CREATE TABLE IF NOT EXISTS `orang` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_mis` VARCHAR(32) NOT NULL,
  `nik` VARCHAR(32) NULL,
  `nama_lengkap` VARCHAR(160) NOT NULL,
  `pmi_kabupaten_id` INT UNSIGNED NULL,
  `jenis_kelamin` ENUM('L','P') NOT NULL,
  `tempat_lahir` VARCHAR(100) NULL,
  `tanggal_lahir` DATE NULL,
  `jabatan_id` INT UNSIGNED NULL,
  `jabatan_teks` VARCHAR(120) NULL,
  `no_hp` VARCHAR(30) NULL,
  `email` VARCHAR(150) NULL,
  `alamat` TEXT NULL,
  `foto_file_id` BIGINT UNSIGNED NULL,
  `status_data` ENUM('aktif','nonaktif','merged') NOT NULL DEFAULT 'aktif',
  `merged_into_id` BIGINT UNSIGNED NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_orang_no_mis` (`no_mis`),
  KEY `idx_orang_nama` (`nama_lengkap`),
  KEY `idx_orang_no_hp` (`no_hp`),
  KEY `idx_orang_pmi_status` (`pmi_kabupaten_id`, `status_data`),
  KEY `idx_orang_merged` (`merged_into_id`),
  CONSTRAINT `fk_orang_pmi_kab` FOREIGN KEY (`pmi_kabupaten_id`) REFERENCES `pmi_kabupaten` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orang_jabatan` FOREIGN KEY (`jabatan_id`) REFERENCES `master_jabatan` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orang_foto` FOREIGN KEY (`foto_file_id`) REFERENCES `file_storage` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orang_merged_into` FOREIGN KEY (`merged_into_id`) REFERENCES `orang` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orang_riwayat_perubahan` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `orang_id` BIGINT UNSIGNED NOT NULL,
  `field_name` VARCHAR(60) NOT NULL,
  `old_value` TEXT NULL,
  `new_value` TEXT NULL,
  `reason` VARCHAR(255) NULL,
  `changed_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_orang_riwayat` (`orang_id`, `created_at`),
  CONSTRAINT `fk_orp_orang` FOREIGN KEY (`orang_id`) REFERENCES `orang` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orang_merge_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `primary_orang_id` BIGINT UNSIGNED NOT NULL,
  `merged_orang_id` BIGINT UNSIGNED NOT NULL,
  `old_no_mis` VARCHAR(32) NOT NULL,
  `merged_snapshot` JSON NOT NULL,
  `reason` TEXT NULL,
  `merged_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_merge_old_mis` (`old_no_mis`),
  KEY `idx_merge_primary` (`primary_orang_id`),
  CONSTRAINT `fk_oml_primary` FOREIGN KEY (`primary_orang_id`) REFERENCES `orang` (`id`),
  CONSTRAINT `fk_oml_merged` FOREIGN KEY (`merged_orang_id`) REFERENCES `orang` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PENDAFTARAN KOLEKTIF & TRANSAKSI
CREATE TABLE IF NOT EXISTS `pendaftaran_kolektif` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `pmi_kabupaten_id` INT UNSIGNED NOT NULL,
  `kode_kolektif` VARCHAR(40) NOT NULL,
  `nama_kontingen` VARCHAR(160) NULL,
  `penanggung_jawab` VARCHAR(150) NULL,
  `no_hp_pj` VARCHAR(30) NULL,
  `status` ENUM('draft','diajukan','diproses','selesai') NOT NULL DEFAULT 'diajukan',
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kode_kolektif` (`kode_kolektif`),
  KEY `idx_pk_keg_kab` (`kegiatan_id`, `pmi_kabupaten_id`),
  CONSTRAINT `fk_pk_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pk_kab` FOREIGN KEY (`pmi_kabupaten_id`) REFERENCES `pmi_kabupaten` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DATA KEPESERTAAN KEGIATAN + SNAPSHOT IDENTITAS
CREATE TABLE IF NOT EXISTS `peserta` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `orang_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `no_registrasi` VARCHAR(40) NOT NULL,
  `qr_token` VARCHAR(64) NOT NULL,
  -- Snapshot identitas saat mendaftar kegiatan ini
  `snapshot_nama` VARCHAR(160) NOT NULL,
  `snapshot_pmi_kabupaten_id` INT UNSIGNED NULL,
  `snapshot_jenis_kelamin` ENUM('L','P') NOT NULL,
  `snapshot_jabatan` VARCHAR(120) NULL,
  `snapshot_no_hp` VARCHAR(30) NULL,
  `snapshot_email` VARCHAR(150) NULL,
  `snapshot_foto_file_id` BIGINT UNSIGNED NULL,
  -- Atribut khusus kegiatan
  `jenis_peserta_id` INT UNSIGNED NULL,
  `kategori_peserta_id` INT UNSIGNED NOT NULL,
  `jabatan_kegiatan` VARCHAR(120) NULL,
  `ukuran_kaos_id` INT UNSIGNED NULL,
  `butuh_kamar` TINYINT(1) NOT NULL DEFAULT 0,
  `tanggal_datang` DATE NULL,
  `tanggal_pulang` DATE NULL,
  `catatan` TEXT NULL,
  `jalur_pendaftaran` ENUM('mandiri','kolektif','manual') NOT NULL DEFAULT 'mandiri',
  `pendaftaran_kolektif_id` BIGINT UNSIGNED NULL,
  `status_pendaftaran` ENUM('menunggu','terverifikasi','perlu_perbaikan','disetujui','ditolak','batal') NOT NULL DEFAULT 'menunggu',
  `status_verifikasi_dokumen` ENUM('belum_lengkap','menunggu_verifikasi','terverifikasi','perlu_perbaikan','ditolak') NOT NULL DEFAULT 'belum_lengkap',
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_peserta_keg_noreg` (`kegiatan_id`, `no_registrasi`),
  UNIQUE KEY `uk_peserta_qr_token` (`qr_token`),
  UNIQUE KEY `uk_peserta_keg_orang` (`kegiatan_id`, `orang_id`),
  KEY `idx_peserta_keg_kab_status` (`kegiatan_id`, `snapshot_pmi_kabupaten_id`, `status_pendaftaran`),
  KEY `idx_peserta_user` (`user_id`),
  CONSTRAINT `fk_peserta_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_peserta_orang` FOREIGN KEY (`orang_id`) REFERENCES `orang` (`id`),
  CONSTRAINT `fk_peserta_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_peserta_kab` FOREIGN KEY (`snapshot_pmi_kabupaten_id`) REFERENCES `pmi_kabupaten` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_peserta_jenis` FOREIGN KEY (`jenis_peserta_id`) REFERENCES `master_jenis_peserta` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_peserta_kategori` FOREIGN KEY (`kategori_peserta_id`) REFERENCES `master_kategori_peserta` (`id`),
  CONSTRAINT `fk_peserta_kaos` FOREIGN KEY (`ukuran_kaos_id`) REFERENCES `master_ukuran_kaos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_peserta_kolektif` FOREIGN KEY (`pendaftaran_kolektif_id`) REFERENCES `pendaftaran_kolektif` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pendaftaran` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `pendaftaran_kolektif_id` BIGINT UNSIGNED NULL,
  `kode_pendaftaran` VARCHAR(40) NOT NULL,
  `jalur` ENUM('mandiri','kolektif','manual') NOT NULL,
  `tanggal_daftar` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` VARCHAR(45) NULL,
  `created_by` BIGINT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pendaftaran_kode` (`kode_pendaftaran`),
  KEY `idx_pendaftaran_keg_jalur` (`kegiatan_id`, `jalur`),
  CONSTRAINT `fk_pend_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pend_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pend_kolektif` FOREIGN KEY (`pendaftaran_kolektif_id`) REFERENCES `pendaftaran_kolektif` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pendaftaran_import_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `pmi_kabupaten_id` INT UNSIGNED NULL,
  `pendaftaran_kolektif_id` BIGINT UNSIGNED NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `total_rows` INT NOT NULL DEFAULT 0,
  `success_rows` INT NOT NULL DEFAULT 0,
  `failed_rows` INT NOT NULL DEFAULT 0,
  `error_details` JSON NULL,
  `imported_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_import_keg_kab` (`kegiatan_id`, `pmi_kabupaten_id`),
  CONSTRAINT `fk_imp_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `peserta_dokumen` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `jenis_dokumen` ENUM('foto','surat_tugas','lainnya') NOT NULL,
  `file_id` BIGINT UNSIGNED NOT NULL,
  `status_verifikasi` ENUM('menunggu_verifikasi','terverifikasi','perlu_perbaikan','ditolak') NOT NULL DEFAULT 'menunggu_verifikasi',
  `catatan_koreksi` TEXT NULL,
  `verified_by` BIGINT UNSIGNED NULL,
  `verified_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pd_keg_peserta_jenis` (`kegiatan_id`, `peserta_id`, `jenis_dokumen`),
  CONSTRAINT `fk_pd_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pd_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pd_file` FOREIGN KEY (`file_id`) REFERENCES `file_storage` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `verifikasi_dokumen` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `peserta_dokumen_id` BIGINT UNSIGNED NULL,
  `status_sebelum` VARCHAR(40) NULL,
  `status_sesudah` VARCHAR(40) NOT NULL,
  `catatan` TEXT NULL,
  `petugas_id` BIGINT UNSIGNED NULL,
  `nama_petugas` VARCHAR(150) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vd_keg_peserta` (`kegiatan_id`, `peserta_id`, `created_at`),
  CONSTRAINT `fk_vd_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vd_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
