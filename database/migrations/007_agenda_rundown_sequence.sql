-- Migration 007: Structured Agenda Sequence (Registrasi Ulang -> Pembukaan -> Materi-1..N -> Penutupan)
SET NAMES utf8mb4;

ALTER TABLE `agenda`
  ADD COLUMN `urutan` INT NOT NULL DEFAULT 1 AFTER `jenis_agenda_id`,
  ADD COLUMN `kode_sesi` VARCHAR(40) NULL AFTER `urutan`,
  ADD KEY `idx_agenda_keg_urutan` (`kegiatan_id`, `tanggal`, `urutan`, `jam_mulai`);

INSERT INTO `master_jenis_agenda` (`kode`, `nama`, `is_active`) VALUES
('REGISTRASI', 'Registrasi Ulang', 1),
('PEMBUKAAN', 'Pembukaan', 1),
('MATERI', 'Materi / Paparan', 1),
('PLENO', 'Sidang Pleno', 1),
('KOMISI', 'Sidang Komisi', 1),
('PRAKTIK', 'Simulasi / Latihan Lapangan', 1),
('RAPAT', 'Rapat Koordinasi', 1),
('PENUTUPAN', 'Penutupan', 1)
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`), `is_active` = 1;
