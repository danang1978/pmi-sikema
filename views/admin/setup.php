<div class="card auth-card border-0">
  <div class="hero-pmi rounded-0 text-center py-4 px-3">
    <img src="<?= e(\App\Core\App::logoUrl()) ?>" alt="PMI" width="56" height="56" class="bg-white rounded-3 p-1 mb-2 shadow-sm" style="object-fit:contain;">
    <h5 class="mb-0 fw-bold text-white">Inisialisasi Super Admin</h5>
    <small class="opacity-90"><?= e(\App\Core\App::appName()) ?> &mdash; <?= e(\App\Core\App::orgName()) ?></small>
  </div>
  <div class="card-body p-4 bg-white">
    <div class="alert alert-info border-0 small">
      <i class="bi bi-shield-check me-1"></i> Halaman ini hanya tersedia saat instalasi awal dan akan terkunci otomatis setelah akun Super Admin dibuat.
    </div>
    <form method="POST" action="<?= e(url('/setup')) ?>">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Nama Lengkap *</label>
        <input type="text" name="nama_lengkap" class="form-control" value="<?= e(old('nama_lengkap')) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Username *</label>
        <input type="text" name="username" class="form-control" value="<?= e(old('username')) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Email *</label>
        <input type="email" name="email" class="form-control" value="<?= e(old('email')) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
        <input type="text" name="no_hp" class="form-control" value="<?= e(old('no_hp')) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Password (min. 8 karakter) *</label>
        <input type="password" name="password" class="form-control" minlength="8" required>
      </div>
      <div class="mb-4">
        <label class="form-label small fw-semibold">Konfirmasi Password *</label>
        <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
      </div>
      <button type="submit" class="btn btn-pmi w-100 fw-bold py-2">
        <i class="bi bi-check-circle me-1"></i> Buat Akun Super Admin
      </button>
    </form>
  </div>
</div>
