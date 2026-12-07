<?php if (empty($agendaList)): ?>
  <div class="empty-state py-4"><i class="bi bi-calendar-week"></i><?= e($agendaEmptyText ?? 'Belum ada jadwal agenda yang dipublikasikan.') ?></div>
<?php else: ?>
  <div class="d-grid gap-2">
    <?php foreach ($agendaList as $ag): ?>
      <?php
        $thumbRel = !empty($ag['foto_path'])
            ? $ag['foto_path']
            : (!empty($ag['kegiatan_foto_lokasi']) ? $ag['kegiatan_foto_lokasi'] : ($ag['kegiatan_banner'] ?? ''));
        $sesiLabel = $ag['kode_sesi'] ?: ($ag['jenis_nama'] ?? '');
        $tempat = trim((string) ($ag['ruang'] ?: ($ag['lokasi'] ?? '')));
      ?>
      <div class="agenda-compact-card">
        <div class="d-flex align-items-start gap-3">
          <?php if ($thumbRel !== ''): ?>
            <img src="<?= e(url('/' . ltrim($thumbRel, '/'))) ?>" alt="<?= e($ag['nama_agenda']) ?>" class="agenda-compact-thumb">
          <?php else: ?>
            <div class="agenda-compact-thumb d-flex flex-column align-items-center justify-content-center text-pmi bg-pmi-soft">
              <i class="bi bi-calendar2-check fs-5"></i>
              <span style="font-size:0.65rem;font-weight:700;">#<?= (int) ($ag['urutan'] ?? 1) ?></span>
            </div>
          <?php endif; ?>

          <div class="min-w-0 flex-grow-1">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
              <div class="text-pmi fw-semibold" style="font-size:0.78rem;">
                <i class="bi bi-calendar3 me-1"></i><?= format_tanggal($ag['tanggal']) ?>
                <span class="mx-1">|</span>
                <i class="bi bi-clock me-1"></i><?= e(substr((string) $ag['jam_mulai'], 0, 5)) ?> - <?= e(substr((string) $ag['jam_selesai'], 0, 5)) ?>
              </div>
              <?php if ($sesiLabel !== ''): ?>
                <span class="badge bg-light text-dark border" style="font-size:0.68rem;">#<?= (int) ($ag['urutan'] ?? 1) ?> <?= e($sesiLabel) ?></span>
              <?php endif; ?>
            </div>

            <?php if (!empty($ag['kegiatan_slug']) && !empty($showAgendaEventLink)): ?>
              <a href="<?= e(url('/event/' . $ag['kegiatan_slug'])) ?>" class="fw-bold text-dark text-decoration-none d-block" style="font-size:0.95rem;line-height:1.25;">
                <?= e($ag['nama_agenda']) ?>
              </a>
              <div class="text-muted" style="font-size:0.74rem;"><?= e($ag['nama_kegiatan'] ?? '') ?></div>
            <?php else: ?>
              <div class="fw-bold text-dark" style="font-size:0.95rem;line-height:1.25;"><?= e($ag['nama_agenda']) ?></div>
            <?php endif; ?>

            <?php if ($tempat !== ''): ?>
              <div class="small text-dark mt-1" style="font-size:0.8rem;">
                <i class="bi bi-geo-alt-fill text-pmi me-1"></i><?= e($tempat) ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($ag['narasumber_list'])): ?>
              <div class="small text-secondary mt-1" style="font-size:0.77rem;">
                <i class="bi bi-mic-fill text-pmi me-1"></i><?= e($ag['narasumber_list']) ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($ag['deskripsi'])): ?>
              <div class="text-muted fst-italic mt-1" style="font-size:0.78rem;line-height:1.35;">
                <?= nl2br(e($ag['deskripsi'])) ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
