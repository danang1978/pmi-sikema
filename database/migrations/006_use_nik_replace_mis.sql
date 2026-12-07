-- Migration 006: Replace Nomor MIS with NIK as the unique identifier in Master Identitas Orang
SET NAMES utf8mb4;

-- Ensure any existing orang row has a non-null unique nik before altering constraint
UPDATE `orang` SET `nik` = `no_mis` WHERE `nik` IS NULL OR TRIM(`nik`) = '';

ALTER TABLE `orang`
  DROP INDEX `uk_orang_no_mis`,
  DROP COLUMN `no_mis`,
  MODIFY COLUMN `nik` VARCHAR(32) NOT NULL,
  ADD UNIQUE KEY `uk_orang_nik` (`nik`);

ALTER TABLE `orang_merge_log`
  DROP INDEX `uk_merge_old_mis`,
  CHANGE COLUMN `old_no_mis` `old_nik` VARCHAR(32) NOT NULL,
  ADD UNIQUE KEY `uk_merge_old_nik` (`old_nik`);

DELETE FROM `pengaturan` WHERE `setting_key` IN ('mis_prefix', 'mis_separator', 'mis_digits', 'mis_include_year');
