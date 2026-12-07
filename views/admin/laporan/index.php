<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
  <h4 class="fw-bold mb-0">Pusat Laporan Terintegrasi (24 Laporan)</h4>
  <div class="d-flex gap-2">
    <?php
      $qsBase = http_build_query(array_merge($filters, ['report' => $activeReport]));
    ?>
    <?php if (\App\Core\Rbac::can('laporan.export')): ?>
      <a href="<?= e(url('/laporan?' . $qsBase . '&export=excel')) ?>" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Export Excel</a>
      <a href="<?= e(url('/laporan?' . $qsBase . '&export=pdf')) ?>" target="_blank" class="btn btn-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>Export PDF</a>
    <?php endif; ?>
    <?php if (\App\Core\Rbac::can('laporan.print')): ?>
      <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
    <?php endif; ?>
  </div>
</div>

<div class="card mb-3 no-print">
  <div class="card-body">
    <form method="GET" action="<?= e(url('/laporan')) ?>" class="row g-2 align-items-end">
      <div class="col-12 <?= $isKabScoped ? 'col-md-6' : 'col-md-4' ?>">
        <label class="form-label small fw-semibold mb-1">Pilih Jenis Laporan</label>
        <select name="report" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php foreach ($reports as $rk => $rl): ?>
            <option value="<?= e($rk) ?>" <?= $activeReport === (string) $rk ? 'selected' : '' ?>><?= e($rl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if (!$isKabScoped): ?>
      <div class="col-12 col-md-4">
        <label class="form-label small fw-semibold mb-1">Filter PMI Kab/Kota</label>
        <select name="pmi_kabupaten_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">-- Semua PMI --</option>
          <?php foreach ($pmiList as $pmi): ?><option value="<?= (int) $pmi['id'] ?>" <?= (string) $filters['pmi_kabupaten_id'] === (string) $pmi['id'] ? 'selected' : '' ?>><?= e($pmi['nama']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-12 <?= $isKabScoped ? 'col-md-6' : 'col-md-4' ?>">
        <label class="form-label small fw-semibold mb-1">Kategori</label>
        <select name="kategori_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">-- Semua --</option>
          <?php foreach ($kategoriList as $kat): ?><option value="<?= (int) $kat['id'] ?>" <?= (string) $filters['kategori_id'] === (string) $kat['id'] ? 'selected' : '' ?>><?= e($kat['nama']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
        <input type="date" name="tanggal_dari" class="form-control form-control-sm" value="<?= e($filters['tanggal_dari']) ?>">
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
        <input type="date" name="tanggal_sampai" class="form-control form-control-sm" value="<?= e($filters['tanggal_sampai']) ?>">
      </div>
      <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-pmi btn-sm px-3"><i class="bi bi-funnel me-1"></i>Terapkan Filter</button>
        <a href="<?= e(url('/laporan?report=' . urlencode($activeReport))) ?>" class="btn btn-outline-secondary btn-sm px-3">Reset Filter</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><?= e($reports[$activeReport]) ?></span>
    <span class="badge bg-secondary" id="lapTotalBadge">Server-Side</span>
  </div>
  <div class="card-body table-responsive">
    <div class="d-none d-print-block mb-3 border-bottom pb-2">
      <h5 class="fw-bold text-pmi mb-0">PALANG MERAH INDONESIA PROVINSI JAWA TENGAH</h5>
      <div class="small"><?= e($activeKegiatan['nama_kegiatan'] ?? '') ?> — <?= e($reports[$activeReport]) ?></div>
    </div>
    <table id="tblLaporan" class="table table-bordered table-hover table-sm align-middle w-100">
      <thead>
        <tr>
          <th width="40">No</th>
          <?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<?php
$lapDtUrl = url('/api/laporan/datatables?' . http_build_query([
    'report' => $activeReport,
    'kegiatan_id' => $filters['kegiatan_id'],
    'tanggal_dari' => $filters['tanggal_dari'],
    'tanggal_sampai' => $filters['tanggal_sampai'],
    'pmi_kabupaten_id' => $filters['pmi_kabupaten_id'],
    'kategori_id' => $filters['kategori_id'],
    'status' => $filters['status'],
]));
$colCount = count($headers) + 1;
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
  const cols = [];
  for (let i = 0; i < ' . $colCount . '; i++) {
    cols.push({ data: i, orderable: false, render: v => SimPmi.esc(v ?? "") });
  }
  const dt = SimPmi.serverTable("#tblLaporan", {
    url: ' . json_encode($lapDtUrl) . ',
    ordering: false,
    columns: cols
  });
  if (dt) {
    dt.on("xhr.dt", function(e, settings, json) {
      const b = document.getElementById("lapTotalBadge");
      if (b && json) b.textContent = Number(json.recordsFiltered || 0) + " baris";
    });
  }
});
</script>';
?>
