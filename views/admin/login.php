<div class="card auth-card border-0">
  <div class="hero-pmi rounded-0 text-center py-4 px-3">
    <img src="<?= e(\App\Core\App::logoUrl()) ?>" alt="PMI" width="60" height="60" class="bg-white rounded-3 p-1 mb-2 shadow-sm" style="object-fit:contain;">
    <h5 class="mb-0 fw-bold text-white"><?= e(\App\Core\App::appName()) ?></h5>
    <small class="opacity-90"><?= e(\App\Core\App::orgName()) ?></small>
  </div>
  <div class="card-body p-4 p-md-5 bg-white">
    <h6 class="fw-bold mb-1">Masuk ke Akun Anda</h6>
    <p class="small text-muted mb-4">Admin, Panitia, Pimpinan, atau Peserta Portal.</p>
    <form method="POST" action="<?= e(url('/login')) ?>">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label for="loginInput" class="form-label small fw-semibold">Username, Email, NIK, atau No. Registrasi</label>
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="bi bi-person text-muted"></i></span>
          <input id="loginInput" type="text" name="login" class="form-control" value="<?= e(old('login')) ?>" placeholder="Masukkan username, NIK, No. Reg, atau email" required autofocus>
        </div>
      </div>
      <div class="mb-4">
        <label for="passwordInput" class="form-label small fw-semibold">Password</label>
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
          <input id="passwordInput" type="password" name="password" class="form-control" placeholder="Masukkan password" required>
          <button type="button" class="btn btn-outline-secondary" onclick="const p=document.getElementById('passwordInput');p.type=p.type==='password'?'text':'password';" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
        </div>
      </div>
      <button type="submit" class="btn btn-pmi w-100 fw-bold py-2">
        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sistem
      </button>
    </form>
    <div class="alert alert-light border small mt-3 mb-0 py-2">
      <div class="fw-semibold text-dark"><i class="bi bi-person-badge text-pmi me-1"></i>Login Peserta Portal:</div>
      <div class="text-muted">Gunakan <strong>NIK</strong> atau <strong>No. Registrasi</strong>. Password awal: tanggal lahir format <code>YYYYMMDD</code> (contoh: <code>20000514</code>) atau 6 digit terakhir NIK jika tanggal lahir kosong.</div>
      <a href="<?= e(url('/lupa-password-peserta')) ?>" class="d-inline-block mt-1 fw-semibold text-pmi text-decoration-none">
        <i class="bi bi-key me-1"></i>Peserta lupa / belum tahu password? Atur ulang di sini
      </a>
    </div>
    <hr class="my-3">
    <div class="text-center small">
      <a href="<?= e(url('/')) ?>" class="text-decoration-none text-pmi fw-semibold">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Portal Kegiatan Publik
      </a>
    </div>
  </div>
</div>
