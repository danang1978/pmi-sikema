<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h5 class="fw-bold mb-0">Agenda &amp; Riwayat Presensi Saya</h5>
    <?php if (!empty($p)): ?>
      <div class="small text-muted"><?= e($p['nama_kegiatan']) ?></div>
    <?php endif; ?>
  </div>
  <?php if (!empty($p)): ?>
    <a href="<?= e(url('/portal/presensi?peserta_id=' . (int) $p['id'])) ?>" class="btn btn-pmi btn-sm rounded-pill px-3">
      <i class="bi bi-qr-code-scan me-1"></i>Scan Presensi Mandiri
    </a>
  <?php endif; ?>
</div>

<?php if (empty($agendas)): ?>
  <div class="card portal-card-clean p-4 text-center text-muted">Belum ada jadwal agenda.</div>
<?php else: foreach ($agendas as $ag): ?>
  <?php $hasFoto = !empty($ag['foto_path']); ?>
  <div class="agenda-compact-card mb-2">
    <div class="card-body p-3">
      <div class="d-flex flex-column flex-sm-row gap-3 align-items-start">
        <?php if ($hasFoto): ?>
          <img src="<?= e(url($ag['foto_path'])) ?>" alt="<?= e($ag['nama_agenda']) ?>" class="agenda-compact-thumb" loading="lazy">
        <?php else: ?>
          <div class="agenda-compact-thumb agenda-compact-placeholder"><i class="bi bi-calendar2-week"></i></div>
        <?php endif; ?>
        <div class="flex-grow-1 w-100">
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
              <div class="agenda-compact-time mb-1">
                <i class="bi bi-calendar3"></i> <?= format_tanggal($ag['tanggal']) ?>
                <span class="mx-1">|</span>
                <i class="bi bi-clock"></i> <?= e(substr((string) $ag['jam_mulai'], 0, 5)) ?> - <?= e(substr((string) $ag['jam_selesai'], 0, 5)) ?> WIB
              </div>
              <div class="fw-bold text-dark"><?= e($ag['nama_agenda']) ?></div>
              <div class="small text-muted mt-1"><i class="bi bi-geo-alt-fill text-pmi me-1"></i><?= e($ag['ruang'] ?: $ag['lokasi'] ?: '-') ?></div>
              <?php if (!empty($ag['narasumber_list'])): ?>
                <div class="small text-secondary mt-1"><i class="bi bi-mic-fill text-pmi me-1"></i>Narasumber: <?= e($ag['narasumber_list']) ?></div>
              <?php endif; ?>
            </div>
            <div class="text-end">
              <span class="badge <?= status_badge_class($ag['status_presensi'] ?? 'belum') ?> rounded-pill px-3 py-1">
                <?= e($ag['status_presensi'] ? ucfirst($ag['status_presensi']) : 'Belum Presensi') ?>
              </span>
              <?php if (!empty($ag['waktu_presensi'])): ?>
                <div class="text-muted mt-1" style="font-size:0.7rem;"><?= format_tanggal($ag['waktu_presensi'], true) ?></div>
              <?php endif; ?>
            </div>
          </div>
          <?php if (!empty($ag['deskripsi'])): ?>
            <div class="agenda-compact-notes mt-2"><?= nl2br(e($ag['deskripsi'])) ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; endif; ?>
