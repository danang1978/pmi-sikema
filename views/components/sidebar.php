<?php
use App\Core\Rbac;

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isActive = function (string $prefix) use ($currentPath): string {
    return str_starts_with($currentPath, url($prefix)) ? 'active' : '';
};
$ariaCurrent = function (string $prefix) use ($currentPath): string {
    return str_starts_with($currentPath, url($prefix)) ? 'aria-current="page"' : '';
};
?>
<aside id="appSidebar" class="app-sidebar" aria-label="Menu Utama">
  <div class="sidebar-brand">
    <img src="<?= e(\App\Core\App::logoUrl()) ?>" alt="Logo PMI" style="object-fit:contain;">
    <div class="lh-sm min-w-0">
      <div class="fw-bold text-truncate" style="font-size:0.96rem;"><?= e(\App\Core\App::appName()) ?></div>
      <small class="opacity-75 d-block text-truncate" style="font-size:0.72rem;"><?= e(\App\Core\App::orgName()) ?></small>
    </div>
  </div>
  <nav class="sidebar-nav">
    <?php if (Rbac::can('dashboard.view')): ?>
      <a href="<?= e(url('/dashboard')) ?>" class="sidebar-link <?= $isActive('/dashboard') ?>" <?= $ariaCurrent('/dashboard') ?>>
        <i class="bi bi-speedometer2" aria-hidden="true"></i> <span>Dashboard</span>
      </a>
    <?php endif; ?>

    <?php if (Rbac::can('kegiatan.view')): ?>
      <div class="sidebar-section">Manajemen Kegiatan</div>
      <a href="<?= e(url('/kegiatan')) ?>" class="sidebar-link <?= $isActive('/kegiatan') ?>" <?= $ariaCurrent('/kegiatan') ?>>
        <i class="bi bi-calendar-event" aria-hidden="true"></i> <span>Daftar Kegiatan</span>
      </a>
    <?php endif; ?>

    <?php if (Rbac::canAny(['orang.view', 'peserta.view', 'pendaftaran.kolektif', 'dokumen.view'])): ?>
      <div class="sidebar-section">Peserta & Pendaftaran</div>
      <?php if (Rbac::can('orang.view')): ?>
        <a href="<?= e(url('/orang')) ?>" class="sidebar-link <?= $isActive('/orang') ?>" <?= $ariaCurrent('/orang') ?>>
          <i class="bi bi-people-fill" aria-hidden="true"></i> <span>Database Induk (NIK)</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('peserta.view')): ?>
        <a href="<?= e(url('/peserta')) ?>" class="sidebar-link <?= $isActive('/peserta') ?>" <?= $ariaCurrent('/peserta') ?>>
          <i class="bi bi-person-badge" aria-hidden="true"></i> <span>Peserta Kegiatan</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('pendaftaran.kolektif')): ?>
        <a href="<?= e(url('/pendaftaran-kolektif')) ?>" class="sidebar-link <?= $isActive('/pendaftaran-kolektif') ?>" <?= $ariaCurrent('/pendaftaran-kolektif') ?>>
          <i class="bi bi-building-add" aria-hidden="true"></i> <span>Pendaftaran Kolektif</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('dokumen.view')): ?>
        <a href="<?= e(url('/dokumen-verifikasi')) ?>" class="sidebar-link <?= $isActive('/dokumen-verifikasi') ?>" <?= $ariaCurrent('/dokumen-verifikasi') ?>>
          <i class="bi bi-file-earmark-check" aria-hidden="true"></i> <span>Verifikasi Dokumen</span>
        </a>
      <?php endif; ?>
    <?php endif; ?>

    <?php if (Rbac::canAny(['registrasi.view', 'agenda.view', 'presensi.view'])): ?>
      <div class="sidebar-section">Operasional Kegiatan</div>
      <?php if (Rbac::can('registrasi.view')): ?>
        <a href="<?= e(url('/registrasi-ulang')) ?>" class="sidebar-link <?= $isActive('/registrasi-ulang') ?>" <?= $ariaCurrent('/registrasi-ulang') ?>>
          <i class="bi bi-qr-code-scan" aria-hidden="true"></i> <span>Registrasi Ulang / Check-In</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('agenda.view')): ?>
        <a href="<?= e(url('/agenda')) ?>" class="sidebar-link <?= $isActive('/agenda') ?>" <?= $ariaCurrent('/agenda') ?>>
          <i class="bi bi-clock-history" aria-hidden="true"></i> <span>Agenda Kegiatan</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('presensi.view')): ?>
        <a href="<?= e(url('/presensi')) ?>" class="sidebar-link <?= $isActive('/presensi') ?>" <?= $ariaCurrent('/presensi') ?>>
          <i class="bi bi-check2-square" aria-hidden="true"></i> <span>Presensi Agenda</span>
        </a>
      <?php endif; ?>
    <?php endif; ?>

    <?php if (Rbac::canAny(['akomodasi.view', 'perlengkapan.view', 'idcard.view', 'materi.view', 'pengumuman.view', 'sertifikat.view'])): ?>
      <div class="sidebar-section">Layanan & Fasilitas</div>
      <?php if (Rbac::can('akomodasi.view')): ?>
        <a href="<?= e(url('/akomodasi')) ?>" class="sidebar-link <?= $isActive('/akomodasi') ?>" <?= $ariaCurrent('/akomodasi') ?>>
          <i class="bi bi-building" aria-hidden="true"></i> <span>Akomodasi & Kamar</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('perlengkapan.view')): ?>
        <a href="<?= e(url('/perlengkapan')) ?>" class="sidebar-link <?= $isActive('/perlengkapan') ?>" <?= $ariaCurrent('/perlengkapan') ?>>
          <i class="bi bi-box-seam" aria-hidden="true"></i> <span>Paket & Perlengkapan</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('idcard.view')): ?>
        <a href="<?= e(url('/idcard')) ?>" class="sidebar-link <?= $isActive('/idcard') ?>" <?= $ariaCurrent('/idcard') ?>>
          <i class="bi bi-person-vcard" aria-hidden="true"></i> <span>Desain & Cetak ID Card</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('materi.view')): ?>
        <a href="<?= e(url('/materi')) ?>" class="sidebar-link <?= $isActive('/materi') ?>" <?= $ariaCurrent('/materi') ?>>
          <i class="bi bi-folder2-open" aria-hidden="true"></i> <span>Materi Kegiatan</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('pengumuman.view')): ?>
        <a href="<?= e(url('/pengumuman')) ?>" class="sidebar-link <?= $isActive('/pengumuman') ?>" <?= $ariaCurrent('/pengumuman') ?>>
          <i class="bi bi-megaphone" aria-hidden="true"></i> <span>Pengumuman</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('sertifikat.view')): ?>
        <a href="<?= e(url('/sertifikat')) ?>" class="sidebar-link <?= $isActive('/sertifikat') ?>" <?= $ariaCurrent('/sertifikat') ?>>
          <i class="bi bi-award" aria-hidden="true"></i> <span>Sertifikat</span>
        </a>
      <?php endif; ?>
    <?php endif; ?>

    <?php if (Rbac::can('laporan.view')): ?>
      <div class="sidebar-section">Laporan & Analitik</div>
      <a href="<?= e(url('/laporan')) ?>" class="sidebar-link <?= $isActive('/laporan') ?>" <?= $ariaCurrent('/laporan') ?>>
        <i class="bi bi-bar-chart-line" aria-hidden="true"></i> <span>Pusat Laporan (24)</span>
      </a>
    <?php endif; ?>

    <?php if (Rbac::canAny(['master.view', 'pengguna.view', 'pengaturan.view'])): ?>
      <div class="sidebar-section">Administrasi Sistem</div>
      <?php if (Rbac::can('master.view')): ?>
        <a href="<?= e(url('/master')) ?>" class="sidebar-link <?= $isActive('/master') ?>" <?= $ariaCurrent('/master') ?>>
          <i class="bi bi-database" aria-hidden="true"></i> <span>Master Data</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('pengguna.view')): ?>
        <a href="<?= e(url('/pengguna')) ?>" class="sidebar-link <?= $isActive('/pengguna') ?>" <?= $ariaCurrent('/pengguna') ?>>
          <i class="bi bi-shield-lock" aria-hidden="true"></i> <span>Pengguna & RBAC</span>
        </a>
      <?php endif; ?>
      <?php if (Rbac::can('pengaturan.view')): ?>
        <a href="<?= e(url('/pengaturan')) ?>" class="sidebar-link <?= $isActive('/pengaturan') ?>" <?= $ariaCurrent('/pengaturan') ?>>
          <i class="bi bi-gear" aria-hidden="true"></i> <span>Pengaturan & Audit</span>
        </a>
      <?php endif; ?>
    <?php endif; ?>
  </nav>
</aside>
<div id="sidebarBackdrop" class="sidebar-backdrop"></div>
