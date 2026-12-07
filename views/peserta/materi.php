<h5 class="fw-bold mb-3">Materi Kegiatan</h5>
<?php if (empty($materis)): ?>
  <div class="card portal-card-clean p-4 text-center text-muted">Belum ada materi yang dibagikan untuk Anda.</div>
<?php else: foreach ($materis as $m): ?>
  <div class="card portal-card-clean mb-2">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <div class="fw-bold"><?= e($m['judul']) ?> <span class="badge bg-light text-dark border rounded-pill">v<?= (int) $m['versi'] ?></span></div>
        <div class="small text-muted"><?= e($m['nama_kegiatan']) ?> &bull; <?= e($m['kategori_nama'] ?? '-') ?></div>
      </div>
      <div class="d-flex gap-2">
        <?php if ((int) $m['boleh_dilihat'] === 1 && !empty($m['file_uuid'])): ?>
          <a href="<?= e(url('/file/materi/' . $m['file_uuid'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">Lihat</a>
        <?php endif; ?>
        <?php if ((int) $m['boleh_diunduh'] === 1 && !empty($m['file_uuid'])): ?>
          <a href="<?= e(url('/file/materi/' . $m['file_uuid'] . '?download=1')) ?>" class="btn btn-sm btn-pmi rounded-pill px-3">Unduh</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; endif; ?>
