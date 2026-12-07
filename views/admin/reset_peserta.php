<div class="card auth-card border-0">
  <div class="hero-pmi rounded-0 text-center py-4 px-3">
    <img src="<?= e(\App\Core\App::logoUrl()) ?>" alt="PMI" width="56" height="56" class="bg-white rounded-3 p-1 mb-2 shadow-sm" style="object-fit:contain;">
    <h5 class="mb-0 fw-bold text-white">Atur Ulang Password Peserta</h5>
    <small class="opacity-90">Verifikasi Identitas Pendaftaran untuk Masuk Portal Peserta</small>
  </div>
  <div class="card-body p-4 bg-white">
    <div class="alert alert-info border-0 small">
      <i class="bi bi-info-circle me-1"></i> Masukkan <strong>NIK</strong>, <strong>Nomor Registrasi</strong>, dan <strong>Nomor HP</strong> yang Anda gunakan saat mendaftar untuk membuat password baru.
    </div>
    <form method="POST" action="<?= e(url('/lupa-password-peserta')) ?>">
      <?= csrf_field() ?>
      <div class="mb-2">
        <label class="form-label small fw-semibold">NIK Peserta *</label>
        <input type="text" name="nik" class="form-control form-control-sm" value="<?= e(old('nik', $prefillNik ?? '')) ?>" placeholder="16 digit NIK" required>
      </div>
      <div class="mb-2">
        <label class="form-label small fw-semibold">Nomor Registrasi *</label>
        <input type="text" name="no_registrasi" class="form-control form-control-sm" value="<?= e(old('no_registrasi', $prefillNoReg ?? '')) ?>" placeholder="Contoh: RAKORWIL32-0001" required>
      </div>
      <div class="mb-2">
        <label class="form-label small fw-semibold">Nomor HP / WhatsApp Terdaftar *</label>
        <input type="text" name="no_hp" class="form-control form-control-sm" value="<?= e(old('no_hp')) ?>" placeholder="Contoh: 081234567890" required>
      </div>
      <div class="row g-2 mb-3">
        <div class="col-6">
          <label class="form-label small fw-semibold">Password Baru (min. 6) *</label>
          <input type="password" name="password" class="form-control form-control-sm" minlength="6" required>
        </div>
        <div class="col-6">
          <label class="form-label small fw-semibold">Ulangi Password *</label>
          <input type="password" name="password_confirmation" class="form-control form-control-sm" minlength="6" required>
        </div>
      </div>
      <?php $captchaNs = 'reset_peserta'; require dirname(__DIR__) . '/components/captcha_field.php'; ?>
      <button type="submit" class="btn btn-pmi w-100 fw-bold py-2">
        <i class="bi bi-key me-1"></i> Simpan Password Baru &amp; Masuk Portal
      </button>
    </form>
    <hr class="my-3">
    <div class="d-flex justify-content-between small">
      <a href="<?= e(url('/login')) ?>" class="text-decoration-none text-pmi fw-semibold"><i class="bi bi-arrow-left me-1"></i>Kembali ke Login</a>
      <a href="<?= e(url('/cek-pendaftaran')) ?>" class="text-decoration-none text-muted">Cek No. Registrasi</a>
    </div>
  </div>
</div>
