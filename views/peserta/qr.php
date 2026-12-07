<div class="card portal-card-clean p-4 text-center">
  <?php if (!$p): ?>
    <div class="text-muted">Data peserta belum tersedia.</div>
  <?php else: ?>
    <span class="badge bg-pmi-soft text-pmi rounded-pill mx-auto mb-2 px-3 py-1 fw-bold"><?= e($p['kategori_nama'] ?? 'Peserta') ?></span>
    <h5 class="fw-bold mb-1"><?= e($p['snapshot_nama']) ?></h5>
    <div class="small text-muted mb-3"><?= e($p['nama_kegiatan']) ?></div>
    <img src="<?= e($qrUri) ?>" class="mx-auto border rounded-4 p-2 bg-white shadow-xs" style="width:230px;height:230px;aspect-ratio:1;" alt="QR Peserta">
    <div class="fw-bold fs-5 text-pmi mt-3"><?= e($p['no_registrasi']) ?></div>
    <div class="small text-muted mb-3">NIK: <?= e(mask_nik($p['nik'])) ?> &bull; <?= e($p['pmi_nama'] ?? '-') ?></div>
    <div class="d-grid d-sm-flex justify-content-center gap-2">
      <a href="<?= e(url('/peserta/' . (int) $p['id'] . '/bukti-pdf')) ?>" target="_blank" class="btn btn-pmi rounded-pill px-4">
        <i class="bi bi-file-earmark-pdf me-1"></i>Unduh Bukti Pendaftaran PDF
      </a>
      <a href="<?= e(url('/portal/presensi?peserta_id=' . (int) $p['id'])) ?>" class="btn btn-outline-pmi rounded-pill px-4">
        <i class="bi bi-qr-code-scan me-1"></i>Scan QR Agenda
      </a>
    </div>
  <?php endif; ?>
</div>
