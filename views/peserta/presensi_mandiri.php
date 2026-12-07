<?php
$pid = $p ? (int) $p['id'] : 0;
$hadirCount = 0;
foreach ($agendas as $aRow) {
    if (in_array($aRow['status_presensi'] ?? '', ['hadir', 'terlambat'], true)) {
        $hadirCount++;
    }
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h5 class="fw-bold mb-0" style="text-wrap:balance;">Presensi Mandiri Peserta</h5>
    <div class="small text-muted">Scan QR Code sesi agenda yang ditampilkan panitia di ruangan.</div>
  </div>
  <?php if ($p): ?>
    <span class="badge bg-pmi-soft text-pmi rounded-pill px-3 py-2 fw-bold">
      <?= $hadirCount ?>/<?= count($agendas) ?> Sesi Hadir
    </span>
  <?php endif; ?>
</div>

<?php if (!$p): ?>
  <div class="card portal-card-clean p-4 text-center text-muted">
    <i class="bi bi-calendar-x fs-1 text-secondary mb-2"></i>
    <div>Anda belum terdaftar aktif pada kegiatan apa pun.</div>
  </div>
<?php else: ?>
  <?php if (count($participations) > 1): ?>
    <form method="GET" action="<?= e(url('/portal/presensi')) ?>" class="mb-3">
      <select name="peserta_id" class="form-select rounded-3" onchange="this.form.submit()">
        <?php foreach ($participations as $pt): ?>
          <option value="<?= (int) $pt['id'] ?>" <?= (int) $pt['id'] === $pid ? 'selected' : '' ?>>
            <?= e($pt['nama_kegiatan']) ?> (<?= e($pt['no_registrasi']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  <?php endif; ?>

  <?php if (($p['status_checkin'] ?? 'belum_hadir') !== 'sudah_hadir'): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-4 mb-3 small">
      <div class="d-flex gap-2 align-items-start">
        <i class="bi bi-info-circle-fill fs-5 mt-1"></i>
        <div>
          <strong>Belum Check-In Kedatangan:</strong> Pastikan Anda sudah melakukan <em>Registrasi Ulang / Check-In</em> di meja panitia terlebih dahulu agar presensi mandiri sesi dapat diterima.
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="card portal-card-clean mb-3">
    <div class="card-body p-3">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="fw-bold text-dark"><i class="bi bi-camera-video text-pmi me-2"></i>Pemindai Kamera HP</div>
        <div class="d-flex gap-2">
          <button type="button" id="btnStartSelfScan" class="btn btn-pmi btn-sm rounded-pill px-3">
            <i class="bi bi-play-fill me-1"></i>Buka Kamera
          </button>
          <button type="button" id="btnStopSelfScan" class="btn btn-outline-secondary btn-sm rounded-pill px-3 d-none">
            <i class="bi bi-stop-fill me-1"></i>Stop
          </button>
        </div>
      </div>

      <div id="selfScannerBox" class="portal-scanner-frame mb-3 d-none">
        <video id="selfScanVideo" playsinline muted></video>
        <div class="portal-scanner-reticle"></div>
      </div>

      <div id="selfScanPlaceholder" class="border border-dashed rounded-4 p-4 text-center bg-light mb-3">
        <i class="bi bi-qr-code-scan text-pmi d-block mb-2" style="font-size:2.4rem;"></i>
        <div class="fw-semibold text-dark small mb-1">Arahkan kamera ke QR Poster / Layar Sesi Agenda</div>
        <div class="text-muted" style="font-size:0.78rem;">Tekan tombol <strong>Buka Kamera</strong> di atas, lalu izinkan akses kamera browser.</div>
      </div>

      <div id="selfScanFeedback" class="d-none mb-3"></div>

      <form id="formManualSelfToken" method="POST" action="<?= e(url('/portal/presensi/scan')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="peserta_id" value="<?= $pid ?>">
        <label for="inpSelfQrToken" class="form-label small fw-semibold text-muted mb-1">Atau masukkan Token QR Agenda secara manual:</label>
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-key text-pmi"></i></span>
          <input type="text" id="inpSelfQrToken" name="qr_token" class="form-control" placeholder="Tempel / ketik token QR sesi agenda" autocomplete="off" required>
          <button type="submit" class="btn btn-pmi fw-semibold px-3">Catat Hadir</button>
        </div>
      </form>
    </div>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="fw-bold mb-0">Daftar Sesi Agenda (<?= e($p['nama_kegiatan']) ?>)</h6>
    <a href="<?= e(url('/portal/agenda?peserta_id=' . $pid)) ?>" class="small text-pmi text-decoration-none fw-semibold">Detail Agenda</a>
  </div>

  <?php if (empty($agendas)): ?>
    <div class="card portal-card-clean p-4 text-center text-muted small">Belum ada sesi agenda pada kegiatan ini.</div>
  <?php else: foreach ($agendas as $ag): ?>
    <?php $isHadir = in_array($ag['status_presensi'] ?? '', ['hadir', 'terlambat'], true); ?>
    <div class="agenda-compact-card mb-2">
      <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center gap-2">
        <div class="min-w-0">
          <div class="agenda-compact-time mb-1" style="font-size:0.74rem;">
            <i class="bi bi-calendar3"></i> <?= format_tanggal($ag['tanggal']) ?>
            <span class="mx-1">|</span>
            <i class="bi bi-clock"></i> <?= e(substr((string) $ag['jam_mulai'], 0, 5)) ?> - <?= e(substr((string) $ag['jam_selesai'], 0, 5)) ?>
          </div>
          <div class="fw-bold text-dark" style="font-size:0.92rem;"><?= e($ag['nama_agenda']) ?></div>
          <div class="small text-muted"><i class="bi bi-geo-alt-fill text-pmi me-1"></i><?= e($ag['ruang'] ?: $ag['lokasi'] ?: '-') ?></div>
        </div>
        <div class="text-end flex-shrink-0">
          <?php if ($isHadir): ?>
            <span class="badge bg-success rounded-pill px-3 py-2"><i class="bi bi-check-circle me-1"></i><?= e(ucfirst($ag['status_presensi'])) ?></span>
            <?php if (!empty($ag['waktu_presensi'])): ?>
              <div class="text-muted mt-1" style="font-size:0.68rem;"><?= e(substr((string) $ag['waktu_presensi'], 11, 5)) ?> WIB</div>
            <?php endif; ?>
          <?php else: ?>
            <span class="badge <?= status_badge_class($ag['status_presensi'] ?? 'belum') ?> rounded-pill px-2 py-1">
              <?= e($ag['status_presensi'] ?: 'Belum') ?>
            </span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; endif; ?>
<?php endif; ?>

<?php
$scanEndpoint = url('/portal/presensi/scan');
$extraScripts = '<script src="https://unpkg.com/@zxing/library@0.21.3/umd/index.min.js"></script>
<script src="' . e(url('/assets/js/qr-scanner.js')) . '"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
  const btnStart = document.getElementById("btnStartSelfScan");
  const btnStop = document.getElementById("btnStopSelfScan");
  const box = document.getElementById("selfScannerBox");
  const placeholder = document.getElementById("selfScanPlaceholder");
  const fb = document.getElementById("selfScanFeedback");
  const tokenInp = document.getElementById("inpSelfQrToken");
  const form = document.getElementById("formManualSelfToken");
  let isSubmitting = false;

  function showResult(ok, title, message, agenda) {
    if (!fb) return;
    fb.classList.remove("d-none");
    const cls = ok ? "alert-success" : "alert-danger";
    const icon = ok ? "bi-check-circle-fill" : "bi-x-circle-fill";
    const info = agenda ? `<div class="small mt-1 fw-semibold">${SimPmi.esc(agenda.nama_agenda)} &bull; ${SimPmi.esc(agenda.waktu)} WIB (${SimPmi.esc(agenda.ruang)})</div>` : "";
    fb.innerHTML = `<div class="alert ${cls} border-0 rounded-4 shadow-sm mb-0"><div class="d-flex gap-2 align-items-start"><i class="bi ${icon} fs-5 mt-1"></i><div><div class="fw-bold">${SimPmi.esc(title)}</div><div class="small">${SimPmi.esc(message)}</div>${info}</div></div></div>`;
  }

  async function submitSelfToken(token) {
    if (!token || isSubmitting) return;
    isSubmitting = true;
    const fd = new FormData();
    fd.append("qr_token", token);
    fd.append("peserta_id", ' . json_encode((string) $pid) . ');
    try {
      const res = await SimPmi.apiFetch(' . json_encode($scanEndpoint) . ', { method: "POST", body: fd });
      SimQrScanner.stop();
      box?.classList.add("d-none");
      placeholder?.classList.remove("d-none");
      btnStop?.classList.add("d-none");
      btnStart?.classList.remove("d-none");
      showResult(true, "Presensi Berhasil!", res.message, res.agenda);
      Swal.fire({ icon: "success", title: "Kehadiran Tercatat", text: res.message, confirmButtonColor: "#C8102E" }).then(() => {
        window.location.reload();
      });
    } catch (err) {
      showResult(false, "Presensi Gagal", err.message, null);
      Swal.fire({ icon: "error", title: "Presensi Gagal", text: err.message, confirmButtonColor: "#C8102E" });
    } finally {
      isSubmitting = false;
    }
  }

  btnStart?.addEventListener("click", () => {
    box?.classList.remove("d-none");
    placeholder?.classList.add("d-none");
    btnStart.classList.add("d-none");
    btnStop?.classList.remove("d-none");
    SimQrScanner.start("selfScanVideo", (decoded) => {
      if (tokenInp) tokenInp.value = decoded;
      submitSelfToken(decoded);
    });
  });

  btnStop?.addEventListener("click", () => {
    SimQrScanner.stop();
    box?.classList.add("d-none");
    placeholder?.classList.remove("d-none");
    btnStop.classList.add("d-none");
    btnStart?.classList.remove("d-none");
  });

  form?.addEventListener("submit", (e) => {
    e.preventDefault();
    const val = (tokenInp?.value || "").trim();
    submitSelfToken(val);
  });
});
</script>';
?>
