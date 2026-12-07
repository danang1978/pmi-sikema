<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1"><?= e($pageTitle) ?></h4>
    <div class="small text-muted">
      <?php if ($activeKegiatan): ?>
        <span class="badge bg-pmi-soft text-pmi me-1"><?= e($activeKegiatan['kode_kegiatan']) ?></span>
        <strong><?= e($activeKegiatan['nama_kegiatan']) ?></strong> &bull; <?= format_tanggal($activeKegiatan['tanggal_mulai']) ?> s.d. <?= format_tanggal($activeKegiatan['tanggal_selesai']) ?>
      <?php else: ?>
        Silakan buat atau pilih kegiatan untuk melihat statistik operasional.
      <?php endif; ?>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <?php if ($isReadOnly): ?>
      <span class="badge bg-info text-dark fs-6"><i class="bi bi-eye me-1"></i>Mode Pantau Pimpinan (Read-Only)</span>
    <?php else: ?>
      <?php if (\App\Core\Rbac::can('registrasi.create')): ?>
        <a href="<?= e(url('/registrasi-ulang')) ?>" class="btn btn-pmi btn-sm"><i class="bi bi-qr-code-scan me-1"></i>Scan Check-In</a>
      <?php endif; ?>
      <?php if (\App\Core\Rbac::can('laporan.view')): ?>
        <a href="<?= e(url('/laporan')) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-bar-chart me-1"></i>Pusat Laporan</a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted fw-semibold">Total Kegiatan</div>
          <div class="fs-3 fw-bold mt-1"><?= (int) $stats['total_kegiatan'] ?></div>
        </div>
        <div class="stat-icon bg-pmi-soft text-pmi"><i class="bi bi-calendar-event"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted fw-semibold">Database Induk</div>
          <div class="fs-3 fw-bold mt-1"><?= (int) $stats['total_orang'] ?></div>
        </div>
        <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-people-fill"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted fw-semibold">Peserta Kegiatan</div>
          <div class="fs-3 fw-bold mt-1"><?= (int) $stats['total_peserta'] ?></div>
        </div>
        <div class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-person-badge"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted fw-semibold">Terverifikasi</div>
          <div class="fs-3 fw-bold text-success mt-1"><?= (int) $stats['terverifikasi'] ?></div>
          <div class="text-muted" style="font-size:0.74rem;">Belum lengkap: <?= (int) $stats['belum_lengkap'] ?></div>
        </div>
        <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-file-check"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted fw-semibold">Check-In Hadir</div>
          <div class="fs-3 fw-bold text-primary mt-1"><?= (int) $stats['hadir_checkin'] ?></div>
          <div class="text-muted" style="font-size:0.74rem;">Belum: <?= (int) $stats['belum_hadir'] ?></div>
        </div>
        <div class="stat-icon bg-info-subtle text-info"><i class="bi bi-qr-code-scan"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted fw-semibold">Kamar Terisi</div>
          <div class="fs-4 fw-bold mt-1"><?= (int) $stats['kamar_terisi'] ?><span class="fs-6 text-muted fw-normal">/<?= (int) $stats['kamar_kapasitas'] ?></span></div>
          <div class="text-muted" style="font-size:0.74rem;">Unduh materi: <?= (int) $stats['materi_unduh'] ?></div>
        </div>
        <div class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-building"></i></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-graph-up text-pmi me-2"></i>Tren Pendaftaran Peserta</span>
        <span class="badge bg-pmi-soft text-pmi">Souvenir Terdistribusi: <?= (int) $stats['souvenir_distribusi'] ?></span>
      </div>
      <div class="card-body">
        <canvas id="chartTimeline" height="110"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-pie-chart text-pmi me-2"></i>Peserta per Kategori</div>
      <div class="card-body d-flex align-items-center justify-content-center">
        <canvas id="chartKategori" height="190"></canvas>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">Top PMI Kabupaten/Kota Pengirim Peserta</div>
      <div class="card-body p-0">
        <?php if (empty($perKabKota)): ?>
          <div class="empty-state"><i class="bi bi-inbox"></i>Belum ada data peserta pada kegiatan ini.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 align-middle">
              <thead><tr><th class="ps-3">PMI Kabupaten/Kota</th><th class="text-end pe-3">Jumlah</th></tr></thead>
              <tbody>
                <?php foreach ($perKabKota as $r): ?>
                  <tr>
                    <td class="ps-3"><?= e($r['nama'] ?? 'Belum ditentukan') ?></td>
                    <td class="text-end pe-3 fw-bold"><?= (int) $r['total'] ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">Statistik Ukuran Kaos &amp; Presensi Agenda</div>
      <div class="card-body">
        <h6 class="small fw-bold text-uppercase text-muted">Rekap Ukuran Kaos</h6>
        <div class="d-flex flex-wrap gap-2 mb-3">
          <?php if (empty($perKaos)): ?>
            <span class="text-muted small">Belum ada data ukuran kaos.</span>
          <?php else: ?>
            <?php foreach ($perKaos as $k): ?>
              <span class="badge bg-light text-dark border px-3 py-2"><?= e($k['ukuran']) ?>: <strong class="text-pmi"><?= (int) $k['total'] ?></strong></span>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <h6 class="small fw-bold text-uppercase text-muted">Presensi Agenda</h6>
        <?php if (empty($presensiAgenda)): ?>
          <span class="text-muted small">Belum ada agenda kegiatan.</span>
        <?php else: ?>
          <ul class="list-group list-group-flush small">
            <?php foreach ($presensiAgenda as $ag): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                <span><?= e($ag['nama_agenda']) ?> <small class="text-muted">(<?= format_tanggal($ag['tanggal']) ?>)</small></span>
                <span class="badge bg-success"><?= (int) $ag['jumlah_hadir'] ?> Hadir</span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
  const tlData = ' . json_encode($timelineDaftar) . ';
  const katData = ' . json_encode($perKategori) . ';
  const cTl = document.getElementById("chartTimeline");
  if (cTl) {
    const ctx = cTl.getContext("2d");
    const grad = ctx.createLinearGradient(0, 0, 0, 220);
    grad.addColorStop(0, "rgba(200, 16, 46, 0.28)");
    grad.addColorStop(1, "rgba(200, 16, 46, 0.01)");
    new Chart(ctx, {
      type: "line",
      data: {
        labels: tlData.map(x => x.tgl),
        datasets: [{
          label: "Pendaftar",
          data: tlData.map(x => Number(x.total)),
          borderColor: "#C8102E",
          borderWidth: 2.5,
          backgroundColor: grad,
          pointBackgroundColor: "#C8102E",
          pointRadius: 3.5,
          fill: true,
          tension: 0.35
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: "#F1F5F9" } }
        }
      }
    });
  }
  const cKat = document.getElementById("chartKategori");
  if (cKat && katData.length) {
    new Chart(cKat, {
      type: "doughnut",
      data: {
        labels: katData.map(x => x.nama),
        datasets: [{
          data: katData.map(x => Number(x.total)),
          backgroundColor: katData.map(x => x.warna_badge || "#C8102E"),
          borderWidth: 2,
          borderColor: "#ffffff"
        }]
      },
      options: { responsive: true, cutout: "66%", plugins: { legend: { position: "bottom" } } }
    });
  }
});
</script>';
?>
