-- Initial Seed Data for SIM-KEGIATAN PMI Provinsi Jawa Tengah
SET NAMES utf8mb4;

-- 1. PMI Provinsi Jawa Tengah & 35 PMI Kabupaten/Kota
INSERT INTO `pmi_kabupaten` (`kode`, `nama`, `tipe`, `alamat`, `email`) VALUES
('33.00', 'PMI Provinsi Jawa Tengah', 'provinsi', 'Jl. Arteri Soekarno Hatta KM 1, Semarang', 'jateng@pmi.or.id'),
('33.01', 'PMI Kabupaten Cilacap', 'kabupaten', 'Kabupaten Cilacap', 'cilacap@pmi-jateng.or.id'),
('33.02', 'PMI Kabupaten Banyumas', 'kabupaten', 'Kabupaten Banyumas', 'banyumas@pmi-jateng.or.id'),
('33.03', 'PMI Kabupaten Purbalingga', 'kabupaten', 'Kabupaten Purbalingga', 'purbalingga@pmi-jateng.or.id'),
('33.04', 'PMI Kabupaten Banjarnegara', 'kabupaten', 'Kabupaten Banjarnegara', 'banjarnegara@pmi-jateng.or.id'),
('33.05', 'PMI Kabupaten Kebumen', 'kabupaten', 'Kabupaten Kebumen', 'kebumen@pmi-jateng.or.id'),
('33.06', 'PMI Kabupaten Purworejo', 'kabupaten', 'Kabupaten Purworejo', 'purworejo@pmi-jateng.or.id'),
('33.07', 'PMI Kabupaten Wonosobo', 'kabupaten', 'Kabupaten Wonosobo', 'wonosobo@pmi-jateng.or.id'),
('33.08', 'PMI Kabupaten Magelang', 'kabupaten', 'Kabupaten Magelang', 'kabmagelang@pmi-jateng.or.id'),
('33.09', 'PMI Kabupaten Boyolali', 'kabupaten', 'Kabupaten Boyolali', 'boyolali@pmi-jateng.or.id'),
('33.10', 'PMI Kabupaten Klaten', 'kabupaten', 'Kabupaten Klaten', 'klaten@pmi-jateng.or.id'),
('33.11', 'PMI Kabupaten Sukoharjo', 'kabupaten', 'Kabupaten Sukoharjo', 'sukoharjo@pmi-jateng.or.id'),
('33.12', 'PMI Kabupaten Wonogiri', 'kabupaten', 'Kabupaten Wonogiri', 'wonogiri@pmi-jateng.or.id'),
('33.13', 'PMI Kabupaten Karanganyar', 'kabupaten', 'Kabupaten Karanganyar', 'karanganyar@pmi-jateng.or.id'),
('33.14', 'PMI Kabupaten Sragen', 'kabupaten', 'Kabupaten Sragen', 'sragen@pmi-jateng.or.id'),
('33.15', 'PMI Kabupaten Grobogan', 'kabupaten', 'Kabupaten Grobogan', 'grobogan@pmi-jateng.or.id'),
('33.16', 'PMI Kabupaten Blora', 'kabupaten', 'Kabupaten Blora', 'blora@pmi-jateng.or.id'),
('33.17', 'PMI Kabupaten Rembang', 'kabupaten', 'Kabupaten Rembang', 'rembang@pmi-jateng.or.id'),
('33.18', 'PMI Kabupaten Pati', 'kabupaten', 'Kabupaten Pati', 'pati@pmi-jateng.or.id'),
('33.19', 'PMI Kabupaten Kudus', 'kabupaten', 'Kabupaten Kudus', 'kudus@pmi-jateng.or.id'),
('33.20', 'PMI Kabupaten Jepara', 'kabupaten', 'Kabupaten Jepara', 'jepara@pmi-jateng.or.id'),
('33.21', 'PMI Kabupaten Demak', 'kabupaten', 'Kabupaten Demak', 'demak@pmi-jateng.or.id'),
('33.22', 'PMI Kabupaten Semarang', 'kabupaten', 'Kabupaten Semarang', 'kabsemarang@pmi-jateng.or.id'),
('33.23', 'PMI Kabupaten Temanggung', 'kabupaten', 'Kabupaten Temanggung', 'temanggung@pmi-jateng.or.id'),
('33.24', 'PMI Kabupaten Kendal', 'kabupaten', 'Kabupaten Kendal', 'kendal@pmi-jateng.or.id'),
('33.25', 'PMI Kabupaten Batang', 'kabupaten', 'Kabupaten Batang', 'batang@pmi-jateng.or.id'),
('33.26', 'PMI Kabupaten Pekalongan', 'kabupaten', 'Kabupaten Pekalongan', 'kabpekalongan@pmi-jateng.or.id'),
('33.27', 'PMI Kabupaten Pemalang', 'kabupaten', 'Kabupaten Pemalang', 'pemalang@pmi-jateng.or.id'),
('33.28', 'PMI Kabupaten Tegal', 'kabupaten', 'Kabupaten Tegal', 'kabtegal@pmi-jateng.or.id'),
('33.29', 'PMI Kabupaten Brebes', 'kabupaten', 'Kabupaten Brebes', 'brebes@pmi-jateng.or.id'),
('33.71', 'PMI Kota Magelang', 'kota', 'Kota Magelang', 'kotamagelang@pmi-jateng.or.id'),
('33.72', 'PMI Kota Surakarta', 'kota', 'Kota Surakarta', 'surakarta@pmi-jateng.or.id'),
('33.73', 'PMI Kota Salatiga', 'kota', 'Kota Salatiga', 'salatiga@pmi-jateng.or.id'),
('33.74', 'PMI Kota Semarang', 'kota', 'Kota Semarang', 'kotasemarang@pmi-jateng.or.id'),
('33.75', 'PMI Kota Pekalongan', 'kota', 'Kota Pekalongan', 'kotapekalongan@pmi-jateng.or.id'),
('33.76', 'PMI Kota Tegal', 'kota', 'Kota Tegal', 'kotategal@pmi-jateng.or.id')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`), `tipe` = VALUES(`tipe`);

-- 2. 12 Roles
INSERT INTO `roles` (`slug`, `nama`, `deskripsi`, `is_system`) VALUES
('super_admin', 'Super Admin', 'Akses penuh seluruh sistem, pengaturan, pengguna, dan penggabungan data ganda', 1),
('admin_provinsi', 'Admin PMI Provinsi', 'Pengelola kegiatan tingkat Provinsi Jawa Tengah dan seluruh data peserta', 1),
('admin_kegiatan', 'Admin Kegiatan', 'Pengelola operasional penuh untuk kegiatan yang ditugaskan', 1),
('admin_kabkota', 'Admin PMI Kabupaten/Kota', 'Pendaftaran kolektif, import Excel, dan pantau peserta instansi sendiri', 1),
('panitia_registrasi', 'Panitia Registrasi', 'Verifikasi dokumen dan registrasi ulang / check-in peserta', 1),
('panitia_presensi', 'Panitia Presensi', 'Pengelolaan agenda dan presensi QR/manual peserta', 1),
('panitia_akomodasi', 'Panitia Akomodasi', 'Pengelolaan hotel, kamar, penempatan, check-in/out kamar', 1),
('panitia_perlengkapan', 'Panitia Perlengkapan', 'Pengelolaan stok barang, paket meeting, dan distribusi', 1),
('panitia_idcard', 'Panitia ID Card', 'Desain template dan pencetakan ID Card peserta', 1),
('panitia_materi', 'Panitia Materi', 'Unggah materi, pengaturan hak akses, dan pengumuman', 1),
('pimpinan', 'Pimpinan', 'Dashboard monitoring eksekutif dan laporan (read-only)', 1),
('peserta', 'Peserta', 'Portal peserta: profil, QR Code, agenda, kamar, materi, sertifikat', 1)
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`), `deskripsi` = VALUES(`deskripsi`);

-- 3. Granular Permissions
INSERT INTO `permissions` (`slug`, `modul`, `aksi`, `nama`) VALUES
('dashboard.view', 'dashboard', 'view', 'Lihat Dashboard'),
('kegiatan.view', 'kegiatan', 'view', 'Lihat Kegiatan'),
('kegiatan.create', 'kegiatan', 'create', 'Buat Kegiatan'),
('kegiatan.edit', 'kegiatan', 'edit', 'Ubah Kegiatan'),
('kegiatan.delete', 'kegiatan', 'delete', 'Hapus Kegiatan'),
('master.view', 'master', 'view', 'Lihat Master Data'),
('master.create', 'master', 'create', 'Tambah Master Data'),
('master.edit', 'master', 'edit', 'Ubah Master Data'),
('master.delete', 'master', 'delete', 'Hapus Master Data'),
('orang.view', 'orang', 'view', 'Lihat Database Induk Peserta'),
('orang.create', 'orang', 'create', 'Tambah Database Induk Peserta'),
('orang.edit', 'orang', 'edit', 'Ubah Identitas Induk Peserta'),
('orang.merge', 'orang', 'merge', 'Gabungkan Data Ganda Peserta'),
('orang.view_full_phone', 'orang', 'view_full_phone', 'Lihat Nomor HP Lengkap'),
('peserta.view', 'peserta', 'view', 'Lihat Daftar Peserta'),
('peserta.create', 'peserta', 'create', 'Tambah Peserta'),
('peserta.edit', 'peserta', 'edit', 'Ubah Data Peserta'),
('peserta.delete', 'peserta', 'delete', 'Hapus Peserta'),
('peserta.approve', 'peserta', 'approve', 'Setujui Kepesertaan'),
('pendaftaran.kolektif', 'pendaftaran', 'create', 'Pendaftaran Kolektif Kab/Kota'),
('dokumen.view', 'dokumen', 'view', 'Lihat Dokumen Peserta'),
('dokumen.verify', 'dokumen', 'verify', 'Verifikasi Dokumen Peserta'),
('registrasi.view', 'registrasi', 'view', 'Lihat Registrasi Ulang'),
('registrasi.create', 'registrasi', 'create', 'Proses Check-In Peserta'),
('registrasi.approve', 'registrasi', 'approve', 'Override / Batalkan Check-In'),
('agenda.view', 'agenda', 'view', 'Lihat Agenda'),
('agenda.create', 'agenda', 'create', 'Tambah Agenda'),
('agenda.edit', 'agenda', 'edit', 'Ubah Agenda'),
('agenda.delete', 'agenda', 'delete', 'Hapus Agenda'),
('presensi.view', 'presensi', 'view', 'Lihat Presensi'),
('presensi.create', 'presensi', 'create', 'Catat Presensi QR/Manual'),
('presensi.edit', 'presensi', 'edit', 'Koreksi Presensi'),
('akomodasi.view', 'akomodasi', 'view', 'Lihat Akomodasi & Kamar'),
('akomodasi.create', 'akomodasi', 'create', 'Tambah Hotel/Kamar'),
('akomodasi.edit', 'akomodasi', 'edit', 'Penempatan & Check-In/Out Kamar'),
('akomodasi.delete', 'akomodasi', 'delete', 'Hapus Kamar'),
('akomodasi.export', 'akomodasi', 'export', 'Export Rooming List'),
('perlengkapan.view', 'perlengkapan', 'view', 'Lihat Perlengkapan & Stok'),
('perlengkapan.create', 'perlengkapan', 'create', 'Tambah Barang/Paket/Stok'),
('perlengkapan.edit', 'perlengkapan', 'edit', 'Distribusi Perlengkapan'),
('perlengkapan.approve', 'perlengkapan', 'approve', 'Otorisasi Distribusi Ulang'),
('idcard.view', 'idcard', 'view', 'Lihat Template ID Card'),
('idcard.create', 'idcard', 'create', 'Buat Template ID Card'),
('idcard.edit', 'idcard', 'edit', 'Ubah Template ID Card'),
('idcard.print', 'idcard', 'print', 'Cetak & Cetak Ulang ID Card'),
('materi.view', 'materi', 'view', 'Lihat Materi Kegiatan'),
('materi.create', 'materi', 'create', 'Upload Materi Kegiatan'),
('materi.edit', 'materi', 'edit', 'Ubah Materi & Hak Akses'),
('materi.delete', 'materi', 'delete', 'Hapus Materi'),
('pengumuman.view', 'pengumuman', 'view', 'Lihat Pengumuman'),
('pengumuman.create', 'pengumuman', 'create', 'Buat Pengumuman'),
('pengumuman.edit', 'pengumuman', 'edit', 'Ubah Pengumuman'),
('pengumuman.delete', 'pengumuman', 'delete', 'Hapus Pengumuman'),
('sertifikat.view', 'sertifikat', 'view', 'Lihat Sertifikat'),
('sertifikat.create', 'sertifikat', 'create', 'Generate Sertifikat'),
('sertifikat.print', 'sertifikat', 'print', 'Cetak / Unduh Sertifikat'),
('laporan.view', 'laporan', 'view', 'Lihat Laporan'),
('laporan.export', 'laporan', 'export', 'Export Laporan Excel/PDF'),
('laporan.print', 'laporan', 'print', 'Cetak Laporan'),
('pengguna.view', 'pengguna', 'view', 'Lihat Pengguna & Role'),
('pengguna.create', 'pengguna', 'create', 'Tambah Pengguna'),
('pengguna.edit', 'pengguna', 'edit', 'Ubah Pengguna & Role'),
('pengguna.delete', 'pengguna', 'delete', 'Hapus Pengguna'),
('pengaturan.view', 'pengaturan', 'view', 'Lihat Pengaturan & Audit Log'),
('pengaturan.edit', 'pengaturan', 'edit', 'Ubah Pengaturan & Backup/Restore'),
('portal.peserta', 'portal', 'view', 'Akses Portal Peserta')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);

-- 4. Role Permissions Assignments
-- Super Admin gets everything
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p WHERE r.slug = 'super_admin';

-- Admin PMI Provinsi gets everything except super-critical system user delete or keeps full operational + merge
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p
WHERE r.slug = 'admin_provinsi' AND p.slug NOT IN ('pengaturan.edit');

-- Admin Kegiatan
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN (
  'dashboard.view','kegiatan.view','kegiatan.edit','master.view',
  'orang.view','orang.create','orang.edit','orang.view_full_phone',
  'peserta.view','peserta.create','peserta.edit','peserta.delete','peserta.approve',
  'dokumen.view','dokumen.verify','registrasi.view','registrasi.create','registrasi.approve',
  'agenda.view','agenda.create','agenda.edit','agenda.delete',
  'presensi.view','presensi.create','presensi.edit',
  'akomodasi.view','akomodasi.create','akomodasi.edit','akomodasi.delete','akomodasi.export',
  'perlengkapan.view','perlengkapan.create','perlengkapan.edit','perlengkapan.approve',
  'idcard.view','idcard.create','idcard.edit','idcard.print',
  'materi.view','materi.create','materi.edit','materi.delete',
  'pengumuman.view','pengumuman.create','pengumuman.edit','pengumuman.delete',
  'sertifikat.view','sertifikat.create','sertifikat.print',
  'laporan.view','laporan.export','laporan.print'
) WHERE r.slug = 'admin_kegiatan';

-- Admin PMI Kabupaten/Kota (terbatas ke instansinya)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN (
  'dashboard.view','kegiatan.view','orang.view','orang.create','orang.edit','orang.view_full_phone',
  'peserta.view','peserta.create','peserta.edit','pendaftaran.kolektif','dokumen.view',
  'laporan.view','laporan.export','laporan.print'
) WHERE r.slug = 'admin_kabkota';

-- Panitia Registrasi
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN (
  'dashboard.view','kegiatan.view','orang.view','orang.create','orang.view_full_phone',
  'peserta.view','peserta.approve','dokumen.view','dokumen.verify',
  'registrasi.view','registrasi.create','registrasi.approve','laporan.view'
) WHERE r.slug = 'panitia_registrasi';

-- Panitia Presensi
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN (
  'dashboard.view','kegiatan.view','peserta.view','agenda.view','agenda.create','agenda.edit',
  'presensi.view','presensi.create','presensi.edit','laporan.view','laporan.export','laporan.print'
) WHERE r.slug = 'panitia_presensi';

-- Panitia Akomodasi
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN (
  'dashboard.view','kegiatan.view','peserta.view','akomodasi.view','akomodasi.create',
  'akomodasi.edit','akomodasi.delete','akomodasi.export','laporan.view','laporan.export','laporan.print'
) WHERE r.slug = 'panitia_akomodasi';

-- Panitia Perlengkapan
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN (
  'dashboard.view','kegiatan.view','peserta.view','perlengkapan.view','perlengkapan.create',
  'perlengkapan.edit','perlengkapan.approve','laporan.view','laporan.export','laporan.print'
) WHERE r.slug = 'panitia_perlengkapan';

-- Panitia ID Card
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN (
  'dashboard.view','kegiatan.view','peserta.view','idcard.view','idcard.create','idcard.edit','idcard.print'
) WHERE r.slug = 'panitia_idcard';

-- Panitia Materi
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN (
  'dashboard.view','kegiatan.view','peserta.view','materi.view','materi.create','materi.edit','materi.delete',
  'pengumuman.view','pengumuman.create','pengumuman.edit','laporan.view'
) WHERE r.slug = 'panitia_materi';

-- Pimpinan (Read-only dashboard & reports)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN (
  'dashboard.view','kegiatan.view','orang.view','peserta.view','agenda.view','presensi.view',
  'akomodasi.view','perlengkapan.view','materi.view','laporan.view','laporan.export','laporan.print'
) WHERE r.slug = 'pimpinan';

-- Peserta (Portal peserta)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN (
  'portal.peserta','materi.view','pengumuman.view','sertifikat.view','sertifikat.print'
) WHERE r.slug = 'peserta';

-- 5. Master Data Referensi
INSERT INTO `master_jenis_peserta` (`kode`, `nama`) VALUES
('PENGURUS', 'Pengurus PMI'),
('PEGAWAI', 'Pegawai / Staf PMI'),
('KSR', 'Relawan KSR'),
('TSR', 'Relawan TSR'),
('PMR', 'Anggota PMR'),
('UNDANGAN', 'Tamu Undangan / Mitra')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);

INSERT INTO `master_jabatan` (`kode`, `nama`) VALUES
('KETUA', 'Ketua Pengurus'),
('WAKIL_KETUA', 'Wakil Ketua'),
('SEKRETARIS', 'Sekretaris'),
('BENDAHARA', 'Bendahara'),
('KEPALA_MARKAS', 'Kepala Markas'),
('KABID', 'Kepala Bidang / Divisi'),
('STAF', 'Staf Markas'),
('KOMANDAN_KSR', 'Komandan KSR'),
('ANGGOTA_KSR', 'Anggota KSR'),
('RELAWAN_TSR', 'Relawan TSR'),
('PEMBINA_PMR', 'Pembina PMR'),
('ANGGOTA_PMR', 'Anggota PMR')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);

INSERT INTO `master_kategori_peserta` (`kode`, `nama`, `warna_badge`) VALUES
('PESERTA', 'Peserta', '#C8102E'),
('PANITIA', 'Panitia', '#0D6EFD'),
('NARASUMBER', 'Narasumber', '#6F42C1'),
('VIP', 'VIP', '#D97706'),
('PENINJAU', 'Peninjau', '#4B5563')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);

INSERT INTO `master_ukuran_kaos` (`kode`, `nama`, `urutan`) VALUES
('S', 'S (Small)', 1),
('M', 'M (Medium)', 2),
('L', 'L (Large)', 3),
('XL', 'XL (Extra Large)', 4),
('XXL', 'XXL (2XL)', 5),
('XXXL', 'XXXL (3XL)', 6),
('4XL', '4XL', 7)
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);

INSERT INTO `master_kategori_barang` (`kode`, `nama`) VALUES
('ATRIBUT', 'Atribut & Pakaian'),
('SEMINAR_KIT', 'Seminar Kit & ATK'),
('SOUVENIR', 'Souvenir & Tumbler'),
('KONSUMSI', 'Konsumsi & Kupon'),
('DOKUMEN', 'Buku Panduan & Materi Cetak')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);

INSERT INTO `master_satuan_barang` (`kode`, `nama`) VALUES
('PCS', 'Pcs'),
('BUAH', 'Buah'),
('PAKET', 'Paket'),
('STEL', 'Stel'),
('EKS', 'Eksemplar')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);

INSERT INTO `master_jenis_kamar` (`kode`, `nama`, `kapasitas_default`) VALUES
('TWIN', 'Twin Share (2 Tempat Tidur)', 2),
('SINGLE', 'Single / VIP (1 Tempat Tidur)', 1),
('TRIPLE', 'Triple (3 Tempat Tidur)', 3),
('ASRAMA', 'Barak / Asrama', 6)
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);

INSERT INTO `master_jenis_agenda` (`kode`, `nama`) VALUES
('REGISTRASI', 'Registrasi Ulang'),
('PEMBUKAAN', 'Pembukaan'),
('MATERI', 'Materi / Paparan'),
('PLENO', 'Sidang Pleno'),
('KOMISI', 'Sidang Komisi'),
('PRAKTIK', 'Simulasi / Latihan Lapangan'),
('RAPAT', 'Rapat Koordinasi'),
('PENUTUPAN', 'Penutupan')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);

INSERT INTO `materi_kategori` (`kode`, `nama`) VALUES
('KEBIJAKAN', 'Kebijakan & Pedoman Organisasi'),
('TEKNIS', 'Materi Teknis & Pelatihan'),
('PAPARAN', 'Bahan Paparan Narasumber'),
('PANDUAN', 'Buku Panduan & Tata Tertib'),
('DOKUMENTASI', 'Referensi & Dokumentasi')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);

-- 6. Pengaturan Sistem Default
INSERT INTO `pengaturan` (`setting_key`, `setting_value`, `setting_group`, `deskripsi`) VALUES
('app_nama', 'SIM-KEGIATAN PMI', 'umum', 'Nama aplikasi'),
('app_instansi', 'Palang Merah Indonesia Provinsi Jawa Tengah', 'umum', 'Nama organisasi penyelenggara'),
('app_alamat', 'Jl. Arteri Soekarno Hatta KM 1, Tlogosari Kulon, Semarang', 'umum', 'Alamat markas PMI Provinsi Jawa Tengah'),
('app_telepon', '(024) 76747755', 'umum', 'Telepon resmi'),
('app_email', 'jateng@pmi.or.id', 'umum', 'Email resmi'),
('mis_prefix', 'MIS', 'mis', 'Awalan Nomor MIS'),
('mis_separator', '-', 'mis', 'Pemisah Nomor MIS'),
('mis_digits', '6', 'mis', 'Jumlah digit urutan Nomor MIS'),
('mis_include_year', '0', 'mis', 'Sertakan tahun pada Nomor MIS (1=Ya, 0=Tidak)'),
('upload_max_photo_mb', '2', 'upload', 'Batas ukuran foto peserta (MB)'),
('upload_max_pdf_mb', '5', 'upload', 'Batas ukuran surat tugas PDF (MB)'),
('upload_max_materi_mb', '50', 'upload', 'Batas ukuran file materi (MB)')
ON DUPLICATE KEY UPDATE `deskripsi` = VALUES(`deskripsi`);
