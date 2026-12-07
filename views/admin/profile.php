<div class="row justify-content-center">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Profil & Keamanan Akun</div>
      <div class="card-body">
        <table class="table table-sm mb-4">
          <tr><th width="160">Nama Lengkap</th><td><?= e($currentUser['nama_lengkap']) ?></td></tr>
          <tr><th>Username</th><td><code><?= e($currentUser['username']) ?></code></td></tr>
          <tr><th>Email</th><td><?= e($currentUser['email']) ?></td></tr>
          <tr><th>Instansi PMI</th><td><?= e($currentUser['pmi_nama'] ?? '-') ?></td></tr>
          <tr><th>Role</th><td><?= e(implode(', ', $currentUser['role_names'] ?? [])) ?></td></tr>
        </table>
        <h6 class="fw-bold mb-3">Ubah Password</h6>
        <form method="POST" action="<?= e(url('/profil-saya')) ?>">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Password Saat Ini</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password Baru (min. 8 karakter)</label>
            <input type="password" name="new_password" class="form-control" minlength="8" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Konfirmasi Password Baru</label>
            <input type="password" name="new_password_confirmation" class="form-control" minlength="8" required>
          </div>
          <button type="submit" class="btn btn-pmi"><i class="bi bi-save me-1"></i>Simpan Password Baru</button>
        </form>
      </div>
    </div>
  </div>
</div>
