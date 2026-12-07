-- Migration 003: Registrasi Ulang, Agenda & Presensi, Akomodasi & Kamar, Perlengkapan & Distribusi
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `registrasi_ulang` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `status_checkin` ENUM('belum_hadir','sudah_hadir','dibatalkan') NOT NULL DEFAULT 'belum_hadir',
  `metode` ENUM('qr','manual','override') NOT NULL DEFAULT 'qr',
  `waktu_checkin` DATETIME NULL,
  `petugas_id` BIGINT UNSIGNED NULL,
  `alasan_override` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_reg_ulang_keg_peserta` (`kegiatan_id`, `peserta_id`),
  KEY `idx_reg_ulang_status` (`kegiatan_id`, `status_checkin`),
  CONSTRAINT `fk_ru_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ru_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `registrasi_ulang_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `registrasi_ulang_id` BIGINT UNSIGNED NOT NULL,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `aksi` VARCHAR(40) NOT NULL,
  `status_lama` VARCHAR(30) NULL,
  `status_baru` VARCHAR(30) NOT NULL,
  `alasan` TEXT NULL,
  `petugas_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rul_reg` (`registrasi_ulang_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `agenda` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `jenis_agenda_id` INT UNSIGNED NULL,
  `nama_agenda` VARCHAR(200) NOT NULL,
  `deskripsi` TEXT NULL,
  `tanggal` DATE NOT NULL,
  `jam_mulai` TIME NOT NULL,
  `jam_selesai` TIME NOT NULL,
  `lokasi` VARCHAR(180) NULL,
  `ruang` VARCHAR(100) NULL,
  `moderator` VARCHAR(150) NULL,
  `penanggung_jawab` VARCHAR(150) NULL,
  `qr_token` VARCHAR(64) NOT NULL,
  `batas_presensi_mulai` DATETIME NULL,
  `batas_presensi_selesai` DATETIME NULL,
  `status` ENUM('terjadwal','berlangsung','selesai','batal') NOT NULL DEFAULT 'terjadwal',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_agenda_qr` (`qr_token`),
  KEY `idx_agenda_keg_tgl` (`kegiatan_id`, `tanggal`, `jam_mulai`),
  CONSTRAINT `fk_agenda_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_agenda_jenis` FOREIGN KEY (`jenis_agenda_id`) REFERENCES `master_jenis_agenda` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `agenda_narasumber` (
  `agenda_id` BIGINT UNSIGNED NOT NULL,
  `narasumber_id` INT UNSIGNED NOT NULL,
  `peran` ENUM('narasumber','moderator','fasilitator') NOT NULL DEFAULT 'narasumber',
  PRIMARY KEY (`agenda_id`, `narasumber_id`, `peran`),
  CONSTRAINT `fk_an_agenda` FOREIGN KEY (`agenda_id`) REFERENCES `agenda` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_an_narasumber` FOREIGN KEY (`narasumber_id`) REFERENCES `master_narasumber` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TABEL TUNGGAL TRANSAKSI PRESENSI (QR & MANUAL)
CREATE TABLE IF NOT EXISTS `presensi` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `agenda_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `status_presensi` ENUM('hadir','tidak_hadir','terlambat','izin','sakit') NOT NULL DEFAULT 'hadir',
  `metode` ENUM('qr','manual') NOT NULL DEFAULT 'qr',
  `waktu_presensi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `petugas_id` BIGINT UNSIGNED NULL,
  `keterangan` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_presensi_utama` (`kegiatan_id`, `agenda_id`, `peserta_id`),
  KEY `idx_presensi_keg_status` (`kegiatan_id`, `status_presensi`),
  CONSTRAINT `fk_presensi_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_presensi_agenda` FOREIGN KEY (`agenda_id`) REFERENCES `agenda` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_presensi_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `presensi_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `presensi_id` BIGINT UNSIGNED NOT NULL,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `agenda_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `metode` ENUM('qr','manual') NOT NULL,
  `status_lama` VARCHAR(30) NULL,
  `status_baru` VARCHAR(30) NOT NULL,
  `alasan` TEXT NOT NULL,
  `petugas_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_presensi_log_p` (`presensi_id`, `created_at`),
  CONSTRAINT `fk_pl_presensi` FOREIGN KEY (`presensi_id`) REFERENCES `presensi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AKOMODASI & MANAJEMEN KAMAR
CREATE TABLE IF NOT EXISTS `hotel` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_hotel` VARCHAR(160) NOT NULL,
  `alamat` TEXT NULL,
  `kota` VARCHAR(100) NULL,
  `telepon` VARCHAR(40) NULL,
  `pic_hotel` VARCHAR(120) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hotel_nama` (`nama_hotel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kamar` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `hotel_id` INT UNSIGNED NOT NULL,
  `jenis_kamar_id` INT UNSIGNED NULL,
  `gedung` VARCHAR(60) NULL,
  `lantai` VARCHAR(20) NULL,
  `nomor_kamar` VARCHAR(30) NOT NULL,
  `kapasitas` INT NOT NULL DEFAULT 2,
  `jenis_tempat_tidur` VARCHAR(60) NULL,
  `peruntukan_gender` ENUM('campur','L','P','vip') NOT NULL DEFAULT 'campur',
  `status` ENUM('tersedia','penuh','perbaikan','reserved') NOT NULL DEFAULT 'tersedia',
  `catatan` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kamar_keg_hotel_no` (`kegiatan_id`, `hotel_id`, `nomor_kamar`),
  KEY `idx_kamar_keg_status` (`kegiatan_id`, `status`),
  CONSTRAINT `fk_kamar_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kamar_hotel` FOREIGN KEY (`hotel_id`) REFERENCES `hotel` (`id`),
  CONSTRAINT `fk_kamar_jenis` FOREIGN KEY (`jenis_kamar_id`) REFERENCES `master_jenis_kamar` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kamar_penghuni` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `kamar_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `tanggal_checkin` DATE NOT NULL,
  `tanggal_checkout` DATE NOT NULL,
  `waktu_checkin_aktual` DATETIME NULL,
  `waktu_checkout_aktual` DATETIME NULL,
  `status_huni` ENUM('terjadwal','checkin','checkout','pindah','batal') NOT NULL DEFAULT 'terjadwal',
  `catatan` VARCHAR(255) NULL,
  `petugas_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kp_keg_kamar_status` (`kegiatan_id`, `kamar_id`, `status_huni`),
  KEY `idx_kp_keg_peserta` (`kegiatan_id`, `peserta_id`),
  CONSTRAINT `fk_kph_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kph_kamar` FOREIGN KEY (`kamar_id`) REFERENCES `kamar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kph_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kamar_riwayat` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `kamar_lama_id` BIGINT UNSIGNED NULL,
  `kamar_baru_id` BIGINT UNSIGNED NULL,
  `aksi` ENUM('penempatan','pemindahan','checkin','checkout','pembatalan') NOT NULL,
  `keterangan` TEXT NULL,
  `petugas_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kr_keg_peserta` (`kegiatan_id`, `peserta_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PAKET MEETING & PERLENGKAPAN
CREATE TABLE IF NOT EXISTS `barang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_barang` VARCHAR(40) NOT NULL,
  `nama_barang` VARCHAR(150) NOT NULL,
  `kategori_barang_id` INT UNSIGNED NULL,
  `satuan_barang_id` INT UNSIGNED NULL,
  `foto_path` VARCHAR(255) NULL,
  `has_size` TINYINT(1) NOT NULL DEFAULT 0,
  `is_souvenir` TINYINT(1) NOT NULL DEFAULT 0,
  `keterangan` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_barang_kode` (`kode_barang`),
  CONSTRAINT `fk_barang_kat` FOREIGN KEY (`kategori_barang_id`) REFERENCES `master_kategori_barang` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_barang_sat` FOREIGN KEY (`satuan_barang_id`) REFERENCES `master_satuan_barang` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `paket_meeting` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `kategori_peserta_id` INT UNSIGNED NOT NULL,
  `nama_paket` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pm_keg_kat` (`kegiatan_id`, `kategori_peserta_id`),
  CONSTRAINT `fk_pm_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pm_kat` FOREIGN KEY (`kategori_peserta_id`) REFERENCES `master_kategori_peserta` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `paket_detail` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `paket_id` BIGINT UNSIGNED NOT NULL,
  `barang_id` INT UNSIGNED NOT NULL,
  `jumlah` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_paket_detail` (`paket_id`, `barang_id`),
  CONSTRAINT `fk_pdet_paket` FOREIGN KEY (`paket_id`) REFERENCES `paket_meeting` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pdet_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hak_penerimaan` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `barang_id` INT UNSIGNED NOT NULL,
  `qty_hak` INT NOT NULL DEFAULT 1,
  `qty_diterima` INT NOT NULL DEFAULT 0,
  `status` ENUM('belum','sebagian','selesai') NOT NULL DEFAULT 'belum',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_hak_keg_peserta_barang` (`kegiatan_id`, `peserta_id`, `barang_id`),
  CONSTRAINT `fk_hak_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hak_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hak_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stok_barang` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `barang_id` INT UNSIGNED NOT NULL,
  `stok_awal` INT NOT NULL DEFAULT 0,
  `stok_tersedia` INT NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_stok_keg_barang` (`kegiatan_id`, `barang_id`),
  CONSTRAINT `fk_stok_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_stok_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stok_mutasi` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `barang_id` INT UNSIGNED NOT NULL,
  `tipe` ENUM('masuk','keluar','penyesuaian') NOT NULL,
  `jumlah` INT NOT NULL,
  `stok_sesudah` INT NOT NULL,
  `referensi` VARCHAR(120) NULL,
  `keterangan` TEXT NULL,
  `petugas_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sm_keg_barang` (`kegiatan_id`, `barang_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `distribusi_barang` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` BIGINT UNSIGNED NOT NULL,
  `peserta_id` BIGINT UNSIGNED NOT NULL,
  `kode_distribusi` VARCHAR(40) NOT NULL,
  `metode` ENUM('qr','manual') NOT NULL DEFAULT 'qr',
  `waktu_distribusi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `petugas_id` BIGINT UNSIGNED NOT NULL,
  `tanda_tangan_data` MEDIUMTEXT NULL,
  `catatan` TEXT NULL,
  `is_override` TINYINT(1) NOT NULL DEFAULT 0,
  `alasan_override` TEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_distribusi_kode` (`kode_distribusi`),
  KEY `idx_distribusi_keg_peserta` (`kegiatan_id`, `peserta_id`),
  CONSTRAINT `fk_dist_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dist_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `distribusi_detail` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `distribusi_id` BIGINT UNSIGNED NOT NULL,
  `barang_id` INT UNSIGNED NOT NULL,
  `jumlah` INT NOT NULL DEFAULT 1,
  `ukuran_kaos` VARCHAR(20) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_dd_dist_barang` (`distribusi_id`, `barang_id`),
  CONSTRAINT `fk_dd_dist` FOREIGN KEY (`distribusi_id`) REFERENCES `distribusi_barang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dd_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
