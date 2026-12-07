<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Pengumuman Kegiatan</h4>
</div>

<?php if (!$kegiatanId): ?>
  <div class="alert alert-warning">Pilih kegiatan aktif terlebih dahulu.</div>
<?php else: ?>
<div class="row g-3">
  <?php if (\App\Core\Rbac::can('pengumuman.create')): ?>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Buat Pengumuman Baru</div>
      <div class="card-body">
        <form method="POST" action="<?= e(url('/pengumuman/store')) ?>">
          <?= csrf_field() ?>
          <div class="mb-2"><label class="form-label small fw-semibold">Judul *</label><input type="text" name="judul" class="form-control form-control-sm" required></div>
          <div class="mb-2"><label class="form-label small fw-semibold">Target Audiens</label><select name="target_audiens" class="form-select form-select-sm"><option value="semua">Publik & Peserta</option><option value="publik">Publik Saja</option><option value="peserta">Peserta Portal Saja</option></select></div>
          <div class="mb-2"><label class="form-label small fw-semibold">Isi Pengumuman *</label><textarea name="isi" class="form-control form-control-sm" rows="4" required></textarea></div>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="is_pinned" value="1"><label class="form-check-label small">Sematkan (Penting)</label></div>
          <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_published" value="1" checked><label class="form-check-label small">Terbitkan Sekarang</label></div>
          <button type="submit" class="btn btn-pmi btn-sm w-100">Terbitkan Pengumuman</button>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Daftar Pengumuman</div>
      <div class="card-body">
        <?php if (empty($list)): ?><div class="empty-state"><i class="bi bi-megaphone"></i>Belum ada pengumuman.</div>
        <?php else: foreach ($list as $pg): ?>
          <div class="border rounded p-3 mb-2">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h6 class="fw-bold mb-1"><?= $pg['is_pinned'] ? '<span class="badge bg-danger me-1">Penting</span>' : '' ?><?= e($pg['judul']) ?></h6>
                <small class="text-muted">Target: <?= e($pg['target_audiens']) ?> | <?= e($pg['created_at']) ?> oleh <?= e($pg['author'] ?? 'Admin') ?></small>
              </div>
              <?php if (\App\Core\Rbac::can('pengumuman.delete')): ?>
                <form method="POST" action="<?= e(url('/pengumuman/' . (int) $pg['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button></form>
              <?php endif; ?>
            </div>
            <p class="small mb-0 mt-2"><?= nl2br(e($pg['isi'])) ?></p>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
