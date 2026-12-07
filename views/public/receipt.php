<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card shadow-sm border-0">
      <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-check-circle me-2"></i>Bukti Pendaftaran Peserta</span>
        <span class="badge bg-white text-success"><?= e($p['no_registrasi']) ?></span>
      </div>
      <div class="card-body p-4">
        <div class="row align-items-center g-3">
          <div class="col-md-8">
            <h5 class="fw-bold mb-1"><?= e($p['snapshot_nama']) ?></h5>
            <div class="text-muted small mb-3"><?= e($p['nama_kegiatan']) ?></div>
            <table class="table table-sm small mb-0">
              <tr><th width="160">Nomor Registrasi</th><td><strong class="text-pmi"><?= e($p['no_registrasi']) ?></strong></td></tr>
              <tr><th>NIK Induk</th><td><strong><?= e(mask_nik($p['nik'])) ?></strong></td></tr>
              <tr><th>Asal PMI</th><td><?= e($p['pmi_nama'] ?? '-') ?></td></tr>
              <tr><th>Kategori</th><td><?= e($p['kategori_nama']) ?></td></tr>
              <tr><th>Status Pendaftaran</th><td><span class="badge <?= status_badge_class($p['status_pendaftaran']) ?>"><?= e($p['status_pendaftaran']) ?></span></td></tr>
              <tr><th>Verifikasi Dokumen</th><td><span class="badge <?= status_badge_class($p['status_verifikasi_dokumen']) ?>"><?= e($p['status_verifikasi_dokumen']) ?></span></td></tr>
            </table>
          </div>
          <div class="col-md-4 text-center">
            <img src="<?= e($qrDataUri) ?>" alt="QR Code Peserta" class="img-fluid border rounded p-2 bg-white" style="max-width:170px;">
            <div class="small text-muted mt-1">QR Code Individual Kegiatan</div>
          </div>
        </div>

        <div class="alert alert-info small mt-4 mb-3">
          <i class="bi bi-person-badge me-1"></i> <strong>Info Portal Peserta:</strong> Anda dapat masuk ke <a href="<?= e(url('/login')) ?>">halaman Login</a> menggunakan <strong>NIK</strong> atau <strong>No. Registrasi (<?= e($p['no_registrasi']) ?>)</strong> dengan password awal tanggal lahir <code>YYYYMMDD</code> (mis. <code>20000514</code>) atau 6 digit terakhir NIK. <a href="<?= e(url('/lupa-password-peserta?no_registrasi=' . urlencode($p['no_registrasi']))) ?>" class="fw-semibold">Atur ulang password di sini</a> bila lupa.
        </div>

        <div class="d-flex flex-wrap gap-2">
          <a href="<?= e(url('/peserta/' . (int) $p['id'] . '/bukti-pdf')) ?>" target="_blank" class="btn btn-pmi btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i>Unduh Bukti Pendaftaran (PDF)
          </a>
          <a href="<?= e(url('/event/' . $p['slug'])) ?>" class="btn btn-outline-secondary btn-sm">Kembali ke Halaman Kegiatan</a>
        </div>
      </div>
    </div>
  </div>
</div>
