-- Migration 010: Optional venue/room thumbnail photo per agenda item
SET NAMES utf8mb4;

ALTER TABLE `agenda`
  ADD COLUMN `foto_path` VARCHAR(255) NULL AFTER `ruang`;
