<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-header bg-pmi text-white fw-bold">Cek Status & Bukti Pendaftaran</div>
      <div class="card-body p-4">
        <form method="GET" action="<?= e(url('/cek-pendaftaran')) ?>" class="d-flex gap-2 mb-4">
          <input type="text" name="no_registrasi" class="form-control" value="<?= e($noReg) ?>" placeholder="Masukkan Nomor Registrasi (Contoh: RAKORWIL-0001)" required>
          <button type="submit" class="btn btn-pmi">Cari</button>
        </form>

        <?php if ($noReg !== '' && !$p): ?>
          <div class="alert alert-warning">Nomor registrasi <strong><?= e($noReg) ?></strong> tidak ditemukan.</div>
        <?php elseif ($p): ?>
          <div class="border rounded p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="flex-grow-1">
              <h6 class="fw-bold mb-1"><?= e($p['snapshot_nama']) ?> (<code><?= e($p['no_registrasi']) ?></code>)</h6>
              <div class="small text-muted"><?= e($p['nama_kegiatan']) ?> | <?= e($p['pmi_nama'] ?? '-') ?></div>
              <div class="small mt-1">
                NIK: <strong><?= e(mask_nik($p['nik'])) ?></strong>
                &bull; Jabatan: <strong><?= e($p['snapshot_jabatan'] ?: '-') ?></strong>
                &bull; Kategori: <strong><?= e($p['kategori_nama'] ?? '-') ?></strong>
              </div>
              <div class="mt-2">
                <span class="badge <?= status_badge_class($p['status_pendaftaran']) ?>">Daftar: <?= e($p['status_pendaftaran']) ?></span>
                <span class="badge <?= status_badge_class($p['status_verifikasi_dokumen']) ?>">Dokumen: <?= e($p['status_verifikasi_dokumen']) ?></span>
              </div>
              <?php if (!empty($lastVerif['catatan'])): ?>
                <div class="alert alert-light border small mt-2 mb-0 py-2">
                  <strong>Catatan Pemeriksa:</strong> <?= nl2br(e($lastVerif['catatan'])) ?>
                </div>
              <?php endif; ?>

              <?php if (in_array($p['status_verifikasi_dokumen'], ['perlu_perbaikan', 'belum_lengkap', 'ditolak'], true)): ?>
                <div class="alert alert-warning small mt-2 mb-0 py-2">
                  <div class="fw-bold mb-1"><i class="bi bi-tools me-1"></i>Dokumen/Data Memerlukan Perbaikan</div>
                  <div>Masuk ke <strong>Portal Peserta</strong> menggunakan username <strong>NIK / No. Registrasi</strong> dan password awal tanggal lahir <code>YYYYMMDD</code> (mis. <code>20000514</code>) atau 6 digit terakhir NIK. Jika lupa password, gunakan fitur atur ulang password peserta.</div>
                  <div class="d-flex flex-wrap gap-2 mt-2">
                    <a href="<?= e(url(\App\Core\Auth::check() ? '/portal' : '/login')) ?>" class="btn btn-sm btn-pmi">
                      <i class="bi bi-box-arrow-in-right me-1"></i>Buka Portal Peserta
                    </a>
                    <?php if (!\App\Core\Auth::check()): ?>
                      <a href="<?= e(url('/lupa-password-peserta?no_registrasi=' . urlencode($p['no_registrasi']))) ?>" class="btn btn-sm btn-outline-dark">
                        <i class="bi bi-key me-1"></i>Atur Ulang Password Peserta
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endif; ?>

              <div class="d-flex flex-wrap gap-2 mt-3">
                <a href="<?= e(url('/peserta/' . (int) $p['id'] . '/bukti-pdf')) ?>" target="_blank" class="btn btn-sm btn-outline-danger">Unduh Bukti PDF</a>
                <a href="<?= e(url(\App\Core\Auth::check() ? '/portal' : '/login')) ?>" class="btn btn-sm btn-outline-primary">Buka Portal Peserta</a>
              </div>
            </div>
            <img src="<?= e($qrDataUri) ?>" width="120" height="120" class="border rounded p-1">
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
