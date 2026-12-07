<?php
$flashSuccess = flash('success');
$flashError = flash('error');
$flashInfo = flash('info');
$namaUser = (string) ($currentUser['nama_lengkap'] ?? 'Pengguna');
$initials = strtoupper(mb_substr(trim($namaUser), 0, 2));
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle ?? \App\Core\App::appName()) ?> — <?= e(\App\Core\App::appName()) ?></title>
  <link rel="icon" href="<?= e(\App\Core\App::faviconUrl()) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <link href="<?= e(url('/assets/css/pmi-theme.css')) ?>?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/css/pmi-theme.css') ?: 1 ?>" rel="stylesheet">
  <?= $extraHead ?? '' ?>
</head>
<body>
<div id="globalLoading" class="loading-overlay">
  <div class="spinner-border text-danger" role="status"><span class="visually-hidden">Memuat...</span></div>
</div>

<div class="app-wrapper">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>

  <div class="app-main">
    <header class="app-topbar">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <button id="sidebarToggle" class="btn btn-sm btn-outline-secondary d-lg-none" type="button" aria-label="Buka Menu">
          <i class="bi bi-list fs-5" aria-hidden="true"></i>
        </button>

        <?php if (!empty($allKegiatan)): ?>
          <form method="GET" action="" class="d-flex align-items-center gap-2 bg-light px-2 py-1 rounded border">
            <i class="bi bi-calendar2-check text-pmi d-none d-sm-inline" aria-hidden="true"></i>
            <label for="kegiatanSwitcher" class="small fw-semibold text-muted d-none d-md-inline mb-0">Kegiatan Aktif:</label>
            <select id="kegiatanSwitcher" name="kegiatan_id" class="form-select form-select-sm border-0 bg-transparent fw-semibold py-0" style="max-width:290px;box-shadow:none;" onchange="this.form.submit()">
              <?php foreach ($allKegiatan as $keg): ?>
                <option value="<?= (int) $keg['id'] ?>" <?= ($activeKegiatan && (int) $activeKegiatan['id'] === (int) $keg['id']) ? 'selected' : '' ?>>
                  <?= e($keg['kode_kegiatan']) ?> — <?= e($keg['nama_kegiatan']) ?> (<?= e(str_replace('_', ' ', $keg['status'])) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <?php if ($activeKegiatan): ?>
              <span class="badge <?= status_badge_class($activeKegiatan['status']) ?> d-none d-xl-inline"><?= e(str_replace('_', ' ', strtoupper($activeKegiatan['status']))) ?></span>
            <?php endif; ?>
          </form>
        <?php else: ?>
          <span class="badge bg-pmi-soft text-pmi">Belum ada kegiatan aktif</span>
        <?php endif; ?>
      </div>

      <div class="d-flex align-items-center gap-2">
        <a href="<?= e(url('/')) ?>" target="_blank" class="btn btn-sm btn-outline-secondary d-none d-md-inline-flex align-items-center gap-1">
          <i class="bi bi-globe" aria-hidden="true"></i> Portal Publik
        </a>
        <div class="dropdown">
          <button class="btn btn-sm btn-white border dropdown-toggle d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown">
            <span class="avatar-initials"><?= e($initials) ?></span>
            <span class="d-none d-sm-inline fw-semibold"><?= e($namaUser) ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
            <li class="px-3 py-2 border-bottom">
              <div class="fw-bold small"><?= e($namaUser) ?></div>
              <div class="text-muted" style="font-size:0.75rem;"><?= e(implode(', ', $currentUser['role_names'] ?? [])) ?></div>
              <?php if (!empty($currentUser['pmi_nama'])): ?>
                <div class="text-pmi fw-semibold" style="font-size:0.75rem;"><?= e($currentUser['pmi_nama']) ?></div>
              <?php endif; ?>
            </li>
            <li><a class="dropdown-item small py-2" href="<?= e(url('/profil-saya')) ?>"><i class="bi bi-key me-2"></i>Profil & Ubah Password</a></li>
            <li><hr class="dropdown-divider my-1"></li>
            <li>
              <form method="POST" action="<?= e(url('/logout')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="dropdown-item small py-2 text-danger fw-semibold"><i class="bi bi-box-arrow-right me-2"></i>Keluar Sistem</button>
              </form>
            </li>
          </ul>
        </div>
      </div>
    </header>

    <main class="app-content">
      <?php if (!empty($breadcrumbs)): ?>
        <nav aria-label="breadcrumb" class="mb-3">
          <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= e(url('/dashboard')) ?>" class="text-decoration-none">Dashboard</a></li>
            <?php foreach ($breadcrumbs as $bc): ?>
              <?php if (!empty($bc['url'])): ?>
                <li class="breadcrumb-item"><a href="<?= e(url($bc['url'])) ?>" class="text-decoration-none"><?= e($bc['label']) ?></a></li>
              <?php else: ?>
                <li class="breadcrumb-item active fw-semibold" aria-current="page"><?= e($bc['label']) ?></li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ol>
        </nav>
      <?php endif; ?>

      <?php if ($flashSuccess): ?>
        <div class="alert alert-success border-0 shadow-sm alert-dismissible fade show"><i class="bi bi-check-circle-fill me-2"></i><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
      <?php endif; ?>
      <?php if ($flashError): ?>
        <div class="alert alert-danger border-0 shadow-sm alert-dismissible fade show"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
      <?php endif; ?>
      <?php if ($flashInfo): ?>
        <div class="alert alert-info border-0 shadow-sm alert-dismissible fade show"><i class="bi bi-info-circle-fill me-2"></i><?= e($flashInfo) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
      <?php endif; ?>

      <?= $content ?>
    </main>

    <footer class="px-4 py-2 border-top bg-white small text-muted d-flex flex-wrap justify-content-between gap-2 no-print">
      <span>&copy; <?= date('Y') ?> <?= e(\App\Core\App::orgName()) ?></span>
      <span><?= e(\App\Core\App::appName()) ?> v1.0</span>
    </footer>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="<?= e(url('/assets/js/app.js')) ?>?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/js/app.js') ?: 1 ?>"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
