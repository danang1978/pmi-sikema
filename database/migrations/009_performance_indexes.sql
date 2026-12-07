-- Migration 009: Performance indexes for server-side DataTables at large scale
SET NAMES utf8mb4;

ALTER TABLE `orang`
  ADD INDEX `idx_orang_status_id` (`status_data`, `id`);

ALTER TABLE `peserta`
  ADD INDEX `idx_peserta_keg_id` (`kegiatan_id`, `id`),
  ADD INDEX `idx_peserta_keg_verif_id` (`kegiatan_id`, `status_verifikasi_dokumen`, `id`),
  ADD INDEX `idx_peserta_keg_nama` (`kegiatan_id`, `snapshot_nama`);

ALTER TABLE `presensi`
  ADD INDEX `idx_presensi_agenda_waktu` (`agenda_id`, `waktu_presensi`),
  ADD INDEX `idx_presensi_peserta_agenda` (`peserta_id`, `agenda_id`);

ALTER TABLE `registrasi_ulang`
  ADD INDEX `idx_ru_peserta_status` (`peserta_id`, `status_checkin`, `waktu_checkin`);

ALTER TABLE `peserta_dokumen`
  ADD INDEX `idx_pd_peserta_jenis_id` (`peserta_id`, `jenis_dokumen`, `id`);

ALTER TABLE `distribusi_barang`
  ADD INDEX `idx_dist_keg_waktu` (`kegiatan_id`, `waktu_distribusi`);

ALTER TABLE `sertifikat`
  ADD INDEX `idx_sertifikat_keg_id` (`kegiatan_id`, `id`);
