<h5 class="fw-bold mb-3">Sertifikat Elektronik Saya</h5>
<?php if (empty($certs)): ?>
  <div class="card portal-card-clean p-4 text-center text-muted">Belum ada sertifikat yang diterbitkan.</div>
<?php else: foreach ($certs as $c): ?>
  <div class="card portal-card-clean mb-2">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <div class="fw-bold"><?= e($c['nama_kegiatan']) ?></div>
        <div class="small text-muted">Nomor: <code><?= e($c['nomor_sertifikat']) ?></code> &bull; Terbit: <?= format_tanggal($c['tanggal_terbit']) ?></div>
      </div>
      <a href="<?= e(url('/sertifikat/' . (int) $c['id'] . '/pdf')) ?>" target="_blank" class="btn btn-sm btn-pmi rounded-pill px-3"><i class="bi bi-download me-1"></i>Unduh PDF</a>
    </div>
  </div>
<?php endforeach; endif; ?>
