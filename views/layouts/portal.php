<?php
$flashSuccess = flash('success');
$flashError = flash('error');
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$portalBase = url('/portal');
$isPortalHome = ($currentPath === $portalBase || $currentPath === $portalBase . '/');
$isPresensi = str_contains($currentPath, '/portal/presensi');
$isQr = str_contains($currentPath, '/portal/qr');
$isAgenda = str_contains($currentPath, '/portal/agenda');
$isMateri = str_contains($currentPath, '/portal/materi');
$isSertif = str_contains($currentPath, '/portal/sertifikat');
$userName = (string) ($currentUser['nama_lengkap'] ?? 'Peserta');
$initials = mb_strtoupper(mb_substr(trim($userName), 0, 2));
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#C8102E">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle ?? 'Portal Peserta') ?> — <?= e(\App\Core\App::appName()) ?></title>
  <link rel="icon" href="<?= e(\App\Core\App::faviconUrl()) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('/assets/css/pmi-theme.css')) ?>?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/css/pmi-theme.css') ?: 1 ?>" rel="stylesheet">
  <?= $extraHead ?? '' ?>
</head>
<body class="portal-mobile-body">
<header class="portal-topbar sticky-top">
  <div class="container portal-container d-flex align-items-center justify-content-between gap-2">
    <a class="d-flex align-items-center gap-2 text-decoration-none text-white" href="<?= e(url('/portal')) ?>">
      <img src="<?= e(\App\Core\App::logoUrl()) ?>" alt="PMI" width="36" height="36" class="bg-white rounded-3 p-1 shadow-sm" style="object-fit:contain; aspect-ratio:1;">
      <div class="lh-sm">
        <div class="fw-bold" style="font-size:0.95rem;">Portal Peserta</div>
        <div class="opacity-75" style="font-size:0.7rem;"><?= e(\App\Core\App::appName()) ?></div>
      </div>
    </a>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= e(url('/portal/presensi')) ?>" class="btn btn-sm btn-light text-pmi fw-bold rounded-pill px-3 d-none d-md-inline-flex align-items-center gap-1">
        <i class="bi bi-qr-code-scan" aria-hidden="true"></i><span>Scan Presensi</span>
      </a>
      <button type="button" class="btn btn-sm btn-light bg-opacity-25 text-white border-0 rounded-pill px-2 py-1 d-inline-flex align-items-center gap-2"
              data-bs-toggle="offcanvas" data-bs-target="#portalAccountDrawer" aria-controls="portalAccountDrawer" aria-label="Menu Akun Peserta"
              style="background: rgba(255,255,255,0.16) !important;">
        <span class="portal-avatar-chip"><?= e($initials) ?></span>
        <span class="small fw-semibold d-none d-sm-inline text-truncate" style="max-width:140px;"><?= e($userName) ?></span>
        <i class="bi bi-list fs-5" aria-hidden="true"></i>
      </button>
    </div>
  </div>
</header>

<div class="portal-desktop-tabs d-none d-md-block border-bottom bg-white sticky-top" style="top:56px; z-index:1015;">
  <nav class="container portal-container py-2 d-flex align-items-center gap-2" aria-label="Navigasi Portal Desktop">
    <a href="<?= e(url('/portal')) ?>" class="btn btn-sm rounded-pill <?= $isPortalHome ? 'btn-pmi' : 'btn-outline-secondary border-0' ?>" <?= $isPortalHome ? 'aria-current="page"' : '' ?>><i class="bi bi-house-door me-1" aria-hidden="true"></i>Beranda</a>
    <a href="<?= e(url('/portal/presensi')) ?>" class="btn btn-sm rounded-pill <?= $isPresensi ? 'btn-pmi' : 'btn-outline-secondary border-0' ?>" <?= $isPresensi ? 'aria-current="page"' : '' ?>><i class="bi bi-qr-code-scan me-1" aria-hidden="true"></i>Presensi Mandiri</a>
    <a href="<?= e(url('/portal/qr')) ?>" class="btn btn-sm rounded-pill <?= $isQr ? 'btn-pmi' : 'btn-outline-secondary border-0' ?>" <?= $isQr ? 'aria-current="page"' : '' ?>><i class="bi bi-qr-code me-1" aria-hidden="true"></i>QR Saya</a>
    <a href="<?= e(url('/portal/agenda')) ?>" class="btn btn-sm rounded-pill <?= $isAgenda ? 'btn-pmi' : 'btn-outline-secondary border-0' ?>" <?= $isAgenda ? 'aria-current="page"' : '' ?>><i class="bi bi-calendar3 me-1" aria-hidden="true"></i>Agenda</a>
    <a href="<?= e(url('/portal/materi')) ?>" class="btn btn-sm rounded-pill <?= $isMateri ? 'btn-pmi' : 'btn-outline-secondary border-0' ?>" <?= $isMateri ? 'aria-current="page"' : '' ?>><i class="bi bi-folder2-open me-1" aria-hidden="true"></i>Materi</a>
    <a href="<?= e(url('/portal/sertifikat')) ?>" class="btn btn-sm rounded-pill <?= $isSertif ? 'btn-pmi' : 'btn-outline-secondary border-0' ?>" <?= $isSertif ? 'aria-current="page"' : '' ?>><i class="bi bi-award me-1" aria-hidden="true"></i>Sertifikat</a>
  </nav>
</div>

<main class="container portal-container py-3">
  <?php if ($flashSuccess): ?>
    <div class="alert alert-success border-0 shadow-sm rounded-4 alert-dismissible fade show"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
  <?php endif; ?>
  <?php if ($flashError): ?>
    <div class="alert alert-danger border-0 shadow-sm rounded-4 alert-dismissible fade show"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
  <?php endif; ?>
  <?= $content ?>
</main>

<nav class="portal-bottom-dock d-md-none" aria-label="Navigasi Portal Mobile">
  <a href="<?= e(url('/portal')) ?>" class="portal-bnav-item <?= $isPortalHome ? 'is-active' : '' ?>" <?= $isPortalHome ? 'aria-current="page"' : '' ?>>
    <i class="bi <?= $isPortalHome ? 'bi-house-door-fill' : 'bi-house-door' ?>" aria-hidden="true"></i>
    <span>Beranda</span>
  </a>
  <a href="<?= e(url('/portal/agenda')) ?>" class="portal-bnav-item <?= $isAgenda ? 'is-active' : '' ?>" <?= $isAgenda ? 'aria-current="page"' : '' ?>>
    <i class="bi <?= $isAgenda ? 'bi-calendar-event-fill' : 'bi-calendar-event' ?>" aria-hidden="true"></i>
    <span>Agenda</span>
  </a>
  <a href="<?= e(url('/portal/presensi')) ?>" class="portal-bnav-scan <?= $isPresensi ? 'is-active' : '' ?>" <?= $isPresensi ? 'aria-current="page"' : '' ?>>
    <span class="portal-bnav-scan-circle"><i class="bi bi-qr-code-scan" aria-hidden="true"></i></span>
    <span>Scan QR</span>
  </a>
  <a href="<?= e(url('/portal/qr')) ?>" class="portal-bnav-item <?= $isQr ? 'is-active' : '' ?>" <?= $isQr ? 'aria-current="page"' : '' ?>>
    <i class="bi <?= $isQr ? 'bi-person-badge-fill' : 'bi-person-badge' ?>" aria-hidden="true"></i>
    <span>ID Pass</span>
  </a>
  <button type="button" class="portal-bnav-item border-0 bg-transparent <?= ($isMateri || $isSertif) ? 'is-active' : '' ?>"
          data-bs-toggle="offcanvas" data-bs-target="#portalAccountDrawer" aria-controls="portalAccountDrawer">
    <i class="bi bi-grid-fill" aria-hidden="true"></i>
    <span>Layanan</span>
  </button>
</nav>

<div class="offcanvas offcanvas-bottom rounded-top-4" tabindex="-1" id="portalAccountDrawer" aria-labelledby="portalAccountDrawerLabel" style="height:auto; max-height:85dvh;">
  <div class="offcanvas-header border-bottom py-3">
    <div>
      <h6 class="offcanvas-title fw-bold mb-0" id="portalAccountDrawerLabel"><?= e($userName) ?></h6>
      <small class="text-muted">Menu Portal Peserta PMI</small>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
  </div>
  <div class="offcanvas-body pb-4">
    <div class="portal-drawer-grid mb-3">
      <a href="<?= e(url('/portal')) ?>" class="portal-drawer-link"><i class="bi bi-house-door text-pmi"></i><span>Beranda</span></a>
      <a href="<?= e(url('/portal/presensi')) ?>" class="portal-drawer-link"><i class="bi bi-qr-code-scan text-pmi"></i><span>Scan Presensi</span></a>
      <a href="<?= e(url('/portal/qr')) ?>" class="portal-drawer-link"><i class="bi bi-qr-code text-pmi"></i><span>QR Saya</span></a>
      <a href="<?= e(url('/portal/agenda')) ?>" class="portal-drawer-link"><i class="bi bi-calendar3 text-pmi"></i><span>Agenda</span></a>
      <a href="<?= e(url('/portal/materi')) ?>" class="portal-drawer-link"><i class="bi bi-folder2-open text-pmi"></i><span>Materi</span></a>
      <a href="<?= e(url('/portal/sertifikat')) ?>" class="portal-drawer-link"><i class="bi bi-award text-pmi"></i><span>Sertifikat</span></a>
    </div>
    <div class="d-grid gap-2">
      <a href="<?= e(url('/profil-saya')) ?>" class="btn btn-outline-secondary rounded-3"><i class="bi bi-key me-2"></i>Ubah Password Akun</a>
      <form method="POST" action="<?= e(url('/logout')) ?>" class="m-0">
        <?= csrf_field() ?>
        <button class="btn btn-outline-danger w-100 rounded-3" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Keluar dari Portal</button>
      </form>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= e(url('/assets/js/app.js')) ?>?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/js/app.js') ?: 1 ?>"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
