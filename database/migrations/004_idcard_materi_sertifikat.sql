-- Migration 004: ID Card, Materi Kegiatan, Sertifikat
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `template_idcard` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `kategori_peserta_id` INT UNSIGNED NULL,
  `nama_template` VARCHAR(150) NOT NULL,
  `orientasi` ENUM('portrait','landscape') NOT NULL DEFAULT 'portrait',
  `lebar_mm` DECIMAL(6,2) NOT NULL DEFAULT 85.60,
  `tinggi_mm` DECIMAL(6,2) NOT NULL DEFAULT 125.00,
  `background_depan` VARCHAR(255) NULL,
  `background_belakang` VARCHAR(255) NULL,
  `warna_aksen` VARCHAR(20) NOT NULL DEFAULT '#C8102E',
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tid_keg_kat` (`kegiatan_id`, `kategori_peserta_id`),
  CONSTRAINT `fk_tid_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tid_kat` FOREIGN KEY (`kategori_peserta_id`) REFERENCES `master_kategori_peserta` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `template_idcard_element` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `template_idcard_id` BIGINT UNSIGNED NOT NULL,
  `sisi` ENUM('depan','belakang') NOT NULL DEFAULT 'depan',
  `field_key` VARCHAR(50) NOT NULL,
  `label` VARCHAR(80) NOT NULL,
  `pos_x` DECIMAL(7,2) NOT NULL DEFAULT 10.00,
  `pos_y` DECIMAL(7,2) NOT NULL DEFAULT 10.00,
  `width` DECIMAL(7,2) NOT NULL DEFAULT 100.00,
  `height` DECIMAL(7,2) NOT NULL DEFAULT 24.00,
  `font_family` VARCHAR(60) NOT NULL DEFAULT 'Helvetica',
  `font_size` INT NOT NULL DEFAULT 12,
  `font_weight` VARCHAR(20) NOT NULL DEFAULT 'normal',
  `text_align` ENUM('left','center','right') NOT NULL DEFAULT 'center',
  `color` VARCHAR(20) NOT NULL DEFAULT '#111827',
  `z_index` INT NOT NULL DEFAULT 1,
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_tie_template` (`template_idcard_id`),
  CONSTRAINT `fk_tie_tpl` FOREIGN KEY (`template_idcard_id`) REFERENCES `template_idcard` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `idcard_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `template_idcard_id` BIGINT UNSIGNED NULL,
  `jenis_cetak` ENUM('individual','massal','cetak_ulang') NOT NULL DEFAULT 'individual',
  `alasan_cetak_ulang` VARCHAR(255) NULL,
  `dicetak_oleh` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_idcard_log_keg_peserta` (`kegiatan_id`, `peserta_id`, `created_at`),
  CONSTRAINT `fk_icl_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_icl_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- MATERI KEGIATAN
CREATE TABLE IF NOT EXISTS `materi_kategori` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(30) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_materi_kat_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `materi_kegiatan` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `materi_kategori_id` INT UNSIGNED NULL,
  `agenda_id` BIGINT UNSIGNED NULL,
  `narasumber_id` INT UNSIGNED NULL,
  `judul` VARCHAR(220) NOT NULL,
  `deskripsi` TEXT NULL,
  `status_publikasi` ENUM('draft','terbit','arsip') NOT NULL DEFAULT 'terbit',
  `boleh_dilihat` TINYINT(1) NOT NULL DEFAULT 1,
  `boleh_diunduh` TINYINT(1) NOT NULL DEFAULT 1,
  `mode_akses` ENUM('semua_peserta','kategori_tertentu','peserta_tertentu') NOT NULL DEFAULT 'semua_peserta',
  `uploaded_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_materi_keg_pub` (`kegiatan_id`, `status_publikasi`),
  CONSTRAINT `fk_mat_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mat_kat` FOREIGN KEY (`materi_kategori_id`) REFERENCES `materi_kategori` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_mat_agenda` FOREIGN KEY (`agenda_id`) REFERENCES `agenda` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_mat_narasumber` FOREIGN KEY (`narasumber_id`) REFERENCES `master_narasumber` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `materi_file` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `materi_id` BIGINT UNSIGNED NOT NULL,
  `file_id` BIGINT UNSIGNED NOT NULL,
  `versi` INT NOT NULL DEFAULT 1,
  `is_current` TINYINT(1) NOT NULL DEFAULT 1,
  `uploaded_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mf_materi_versi` (`materi_id`, `versi`),
  CONSTRAINT `fk_mf_materi` FOREIGN KEY (`materi_id`) REFERENCES `materi_kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mf_file` FOREIGN KEY (`file_id`) REFERENCES `file_storage` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `materi_akses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `materi_id` BIGINT UNSIGNED NOT NULL,
  `tipe_akses` ENUM('kategori_peserta','peserta') NOT NULL,
  `target_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ma_materi` (`materi_id`, `tipe_akses`, `target_id`),
  CONSTRAINT `fk_ma_materi` FOREIGN KEY (`materi_id`) REFERENCES `materi_kegiatan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `materi_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `materi_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `peserta_id` BIGINT UNSIGNED NULL,
  `action_type` ENUM('view','download') NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ml_materi_action` (`materi_id`, `action_type`, `created_at`),
  CONSTRAINT `fk_ml_materi` FOREIGN KEY (`materi_id`) REFERENCES `materi_kegiatan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SERTIFIKAT
CREATE TABLE IF NOT EXISTS `template_sertifikat` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `nama_template` VARCHAR(150) NOT NULL,
  `format_nomor` VARCHAR(100) NOT NULL DEFAULT 'PMI-JTG/{KODE}/{TAHUN}/{SEQ}',
  `background_path` VARCHAR(255) NULL,
  `orientasi` ENUM('landscape','portrait') NOT NULL DEFAULT 'landscape',
  `teks_pembuka` VARCHAR(255) NOT NULL DEFAULT 'Diberikan kepada:',
  `teks_peran` VARCHAR(255) NOT NULL DEFAULT 'Atas partisipasinya sebagai {KATEGORI} dalam kegiatan:',
  `penandatangan_nama` VARCHAR(150) NOT NULL DEFAULT 'Ketua Pengurus PMI Provinsi Jawa Tengah',
  `penandatangan_jabatan` VARCHAR(150) NOT NULL DEFAULT 'Ketua PMI Provinsi Jawa Tengah',
  `is_default` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ts_keg` (`kegiatan_id`),
  CONSTRAINT `fk_ts_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sertifikat` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `template_sertifikat_id` BIGINT UNSIGNED NULL,
  `nomor_sertifikat` VARCHAR(120) NOT NULL,
  `verify_token` VARCHAR(64) NOT NULL,
  `tanggal_terbit` DATE NOT NULL,
  `status` ENUM('aktif','dicabut') NOT NULL DEFAULT 'aktif',
  `issued_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_sert_nomor` (`nomor_sertifikat`),
  UNIQUE KEY `uk_sert_token` (`verify_token`),
  UNIQUE KEY `uk_sert_keg_peserta` (`kegiatan_id`, `peserta_id`),
  CONSTRAINT `fk_sert_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sert_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sert_tpl` FOREIGN KEY (`template_sertifikat_id`) REFERENCES `template_sertifikat` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
