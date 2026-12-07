<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>403 Akses Ditolak - <?= e(\App\Core\App::appName()) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
  <div class="card shadow-sm border-0 p-4 text-center" style="max-width:480px;">
    <h1 class="display-4 fw-bold text-danger">403</h1>
    <h5 class="mb-2">Akses Ditolak</h5>
    <p class="text-muted mb-4"><?= e($errorMessage ?? 'Anda tidak memiliki hak akses untuk halaman ini.') ?></p>
    <div class="d-flex justify-content-center gap-2">
      <a href="javascript:history.back()" class="btn btn-outline-secondary">Kembali</a>
      <a href="<?= e(url('/')) ?>" class="btn btn-danger">Beranda</a>
    </div>
  </div>
</body>
</html>
