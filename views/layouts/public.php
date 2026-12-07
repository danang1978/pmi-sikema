<?php
$flashSuccess = flash('success');
$flashError = flash('error');
$flashInfo = flash('info');
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navCurrent = function (string $target) use ($currentPath): string {
    return $currentPath === url($target) ? 'aria-current="page"' : '';
};
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle ?? \App\Core\App::appName()) ?></title>
  <link rel="icon" href="<?= e(\App\Core\App::faviconUrl()) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('/assets/css/pmi-theme.css')) ?>?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/css/pmi-theme.css') ?: 1 ?>" rel="stylesheet">
  <?= $extraHead ?? '' ?>
</head>
<body class="d-flex flex-column min-vh-100">
<header class="sticky-top" style="z-index:1030;">
  <nav class="navbar navbar-expand-lg navbar-dark public-navbar" aria-label="Navigasi Publik">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= e(url('/')) ?>">
        <img src="<?= e(\App\Core\App::logoUrl()) ?>" alt="PMI" width="38" height="38" class="bg-white rounded-3 p-1 shadow-sm" style="object-fit:contain;">
        <span class="lh-sm">
          <span class="d-block" style="font-size:1rem;"><?= e(\App\Core\App::appName()) ?></span>
          <small class="d-block fw-normal opacity-75" style="font-size:0.7rem;"><?= e(\App\Core\App::orgName()) ?></small>
        </span>
      </a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#pubNav" aria-label="Toggle navigasi">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div id="pubNav" class="collapse navbar-collapse">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
          <li class="nav-item"><a class="nav-link text-white" href="<?= e(url('/')) ?>" <?= $navCurrent('/') ?>>Daftar Kegiatan</a></li>
          <li class="nav-item"><a class="nav-link text-white" href="<?= e(url('/cek-pendaftaran')) ?>" <?= $navCurrent('/cek-pendaftaran') ?>>Cek Bukti Pendaftaran</a></li>
          <li class="nav-item"><a class="nav-link text-white" href="<?= e(url('/verifikasi-sertifikat')) ?>" <?= $navCurrent('/verifikasi-sertifikat') ?>>Verifikasi Sertifikat</a></li>
          <?php if (\App\Core\Auth::check()): ?>
            <?php if (\App\Core\Rbac::hasRole('peserta') && count($currentUser['roles'] ?? []) === 1): ?>
              <li class="nav-item ms-lg-2"><a class="btn btn-light btn-sm text-pmi fw-bold px-3" href="<?= e(url('/portal')) ?>"><i class="bi bi-person-badge me-1"></i>Portal Peserta</a></li>
            <?php else: ?>
              <li class="nav-item ms-lg-2"><a class="btn btn-light btn-sm text-pmi fw-bold px-3" href="<?= e(url('/dashboard')) ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard Panel</a></li>
            <?php endif; ?>
          <?php else: ?>
            <li class="nav-item ms-lg-2"><a class="btn btn-light btn-sm text-pmi fw-bold px-3" href="<?= e(url('/login')) ?>"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk / Login</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>
</header>

<main class="container my-4 flex-1">
  <?php if ($flashSuccess): ?>
    <div class="alert alert-success border-0 shadow-sm alert-dismissible fade show"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>
  <?php if ($flashError): ?>
    <div class="alert alert-danger border-0 shadow-sm alert-dismissible fade show"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>
  <?php if ($flashInfo): ?>
    <div class="alert alert-info border-0 shadow-sm alert-dismissible fade show"><?= e($flashInfo) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>
  <?= $content ?>
</main>

<footer class="bg-white border-top py-4 mt-auto small text-muted">
  <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex align-items-center gap-2">
      <img src="<?= e(\App\Core\App::logoUrl()) ?>" alt="PMI" width="24" height="24" style="object-fit:contain;">
      <span class="fw-semibold text-dark"><?= e(\App\Core\App::orgName()) ?></span>
    </div>
    <span>Sistem Informasi Manajemen Kegiatan Terintegrasi &copy; <?= date('Y') ?></span>
  </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= e(url('/assets/js/app.js')) ?>?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/js/app.js') ?: 1 ?>"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
