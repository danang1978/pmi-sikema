-- Migration 005: Venue Photo, Map Coordinates, Committee Contact Details, and Public Materials Mode
SET NAMES utf8mb4;

ALTER TABLE `kegiatan`
  ADD COLUMN `foto_lokasi_path` VARCHAR(255) NULL AFTER `banner_path`,
  ADD COLUMN `latitude` DECIMAL(10,7) NULL AFTER `alamat`,
  ADD COLUMN `longitude` DECIMAL(10,7) NULL AFTER `latitude`,
  ADD COLUMN `map_url` VARCHAR(500) NULL AFTER `longitude`,
  ADD COLUMN `kontak_panitia_wa` VARCHAR(40) NULL AFTER `kontak_panitia`,
  ADD COLUMN `kontak_panitia_email` VARCHAR(150) NULL AFTER `kontak_panitia_wa`;

ALTER TABLE `materi_kegiatan`
  MODIFY COLUMN `mode_akses` ENUM('publik','semua_peserta','kategori_tertentu','peserta_tertentu') NOT NULL DEFAULT 'semua_peserta';
