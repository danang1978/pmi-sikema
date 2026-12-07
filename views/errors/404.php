<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>404 Tidak Ditemukan - <?= e(\App\Core\App::appName()) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
  <div class="card shadow-sm border-0 p-4 text-center" style="max-width:480px;">
    <h1 class="display-4 fw-bold text-danger">404</h1>
    <h5 class="mb-2">Halaman Tidak Ditemukan</h5>
    <p class="text-muted mb-4">Halaman atau resource yang Anda tuju tidak tersedia.</p>
    <a href="<?= e(url('/')) ?>" class="btn btn-danger">Kembali ke Beranda</a>
  </div>
</body>
</html>
