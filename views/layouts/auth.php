<?php
$flashSuccess = flash('success');
$flashError = flash('error');
$flashInfo = flash('info');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle ?? 'Login') ?> — <?= e(\App\Core\App::appName()) ?></title>
  <link rel="icon" href="<?= e(\App\Core\App::faviconUrl()) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('/assets/css/pmi-theme.css')) ?>?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/css/pmi-theme.css') ?: 1 ?>" rel="stylesheet">
</head>
<body class="auth-bg d-flex align-items-center justify-content-center min-vh-100 py-4">
  <div class="container" style="max-width:480px;">
    <?php if ($flashSuccess): ?>
      <div class="alert alert-success border-0 shadow-sm"><?= e($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
      <div class="alert alert-danger border-0 shadow-sm"><?= e($flashError) ?></div>
    <?php endif; ?>
    <?php if ($flashInfo): ?>
      <div class="alert alert-info border-0 shadow-sm"><?= e($flashInfo) ?></div>
    <?php endif; ?>
    <?= $content ?>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
