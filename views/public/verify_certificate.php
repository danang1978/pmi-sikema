<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-header bg-pmi text-white fw-bold"><i class="bi bi-patch-check me-2"></i>Validasi Keaslian Sertifikat PMI</div>
      <div class="card-body p-4">
        <form method="GET" action="<?= e(url('/verifikasi-sertifikat')) ?>" class="d-flex gap-2 mb-4">
          <input type="text" name="token" class="form-control" value="<?= e($q) ?>" placeholder="Masukkan Nomor Sertifikat atau Token QR" required>
          <button type="submit" class="btn btn-pmi">Verifikasi</button>
        </form>

        <?php if ($q !== '' && !$cert): ?>
          <div class="alert alert-danger"><i class="bi bi-x-circle me-1"></i>Sertifikat tidak ditemukan atau tidak valid.</div>
        <?php elseif ($cert): ?>
          <div class="alert alert-success">
            <h6 class="fw-bold mb-2"><i class="bi bi-check-circle-fill me-1"></i>SERTIFIKAT SAH & TERDAFTAR</h6>
            <table class="table table-sm small mb-0 bg-white rounded">
              <tr><th width="160">Nomor Sertifikat</th><td><code><?= e($cert['nomor_sertifikat']) ?></code></td></tr>
              <tr><th>Nama Penerima</th><td><strong><?= e($cert['snapshot_nama']) ?></strong> (No. Reg: <?= e($cert['no_registrasi'] ?? '-') ?>)</td></tr>
              <tr><th>Asal PMI</th><td><?= e($cert['pmi_nama'] ?? '-') ?></td></tr>
              <tr><th>Peran / Kategori</th><td><?= e($cert['kategori_nama']) ?></td></tr>
              <tr><th>Kegiatan</th><td><?= e($cert['nama_kegiatan']) ?></td></tr>
              <tr><th>Pelaksanaan</th><td><?= format_tanggal($cert['tanggal_mulai']) ?> s.d. <?= format_tanggal($cert['tanggal_selesai']) ?></td></tr>
              <tr><th>Tanggal Terbit</th><td><?= format_tanggal($cert['tanggal_terbit']) ?></td></tr>
              <tr><th>Status</th><td><span class="badge <?= status_badge_class($cert['status']) ?>"><?= strtoupper(e($cert['status'])) ?></span></td></tr>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
