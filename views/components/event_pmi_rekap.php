<?php
$statsTotals = $pmiStats['totals'] ?? ['total_pmi' => 0, 'total_semua' => 0, 'total_peserta' => 0, 'total_panitia' => 0, 'total_lainnya' => 0];
$statsByPmi = $pmiStats['by_pmi'] ?? [];
$statsTitle = $pmiStatsTitle ?? 'Rekap PMI & Pendaftar';
?>
<div class="card mb-4">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span><i class="bi bi-building-check text-pmi me-2"></i><?= e($statsTitle) ?></span>
    <span class="badge bg-pmi-soft text-pmi"><?= (int) $statsTotals['total_pmi'] ?> PMI Terdaftar</span>
  </div>
  <div class="card-body">
    <div class="row g-2 mb-3">
      <div class="col-6 col-md-3">
        <div class="border rounded-3 p-2 text-center bg-light">
          <div class="small text-muted">PMI Sudah Daftar</div>
          <div class="fs-5 fw-bold text-pmi"><?= (int) $statsTotals['total_pmi'] ?></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="border rounded-3 p-2 text-center bg-light">
          <div class="small text-muted">Total Peserta</div>
          <div class="fs-5 fw-bold text-dark"><?= (int) $statsTotals['total_peserta'] ?></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="border rounded-3 p-2 text-center bg-light">
          <div class="small text-muted">Total Panitia</div>
          <div class="fs-5 fw-bold text-primary"><?= (int) $statsTotals['total_panitia'] ?></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="border rounded-3 p-2 text-center bg-light">
          <div class="small text-muted">Total Keseluruhan</div>
          <div class="fs-5 fw-bold text-success"><?= (int) $statsTotals['total_semua'] ?></div>
        </div>
      </div>
    </div>

    <?php if (empty($statsByPmi)): ?>
      <div class="small text-muted text-center py-2">Belum ada kontingen PMI yang mendaftar pada kegiatan ini.</div>
    <?php else: ?>
      <div class="table-responsive" style="max-height:280px;overflow:auto;">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th width="36">No</th>
              <th>PMI Kabupaten / Kota / Provinsi</th>
              <th class="text-center" width="90">Peserta</th>
              <th class="text-center" width="90">Panitia</th>
              <?php if ((int) $statsTotals['total_lainnya'] > 0): ?>
                <th class="text-center" width="90">Lainnya</th>
              <?php endif; ?>
              <th class="text-center" width="80">Total</th>
            </tr>
          </thead>
          <tbody class="small">
            <?php foreach ($statsByPmi as $i => $pm): ?>
              <tr>
                <td class="text-muted"><?= $i + 1 ?></td>
                <td class="fw-semibold"><?= e($pm['nama']) ?></td>
                <td class="text-center"><span class="badge bg-light text-dark border"><?= (int) $pm['total_peserta'] ?></span></td>
                <td class="text-center"><span class="badge bg-primary-subtle text-primary border"><?= (int) $pm['total_panitia'] ?></span></td>
                <?php if ((int) $statsTotals['total_lainnya'] > 0): ?>
                  <td class="text-center"><span class="badge bg-light text-secondary border"><?= (int) $pm['total_lainnya'] ?></span></td>
                <?php endif; ?>
                <td class="text-center"><span class="badge bg-pmi"><?= (int) $pm['total'] ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
